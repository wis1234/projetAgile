<?php

namespace App\Services\Recruitment;

use App\Jobs\ExtractRecruitmentDocumentJob;
use App\Jobs\ProcessWhatsAppWebhookJob;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentDocument;
use App\Models\RecruitmentIntakeApplication;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookService
{
    public function __construct(
        protected PhoneNormalizerService $phoneNormalizer,
        protected WhatsAppMediaService $mediaService,
        protected DuplicateDetectionService $duplicateService
    ) {}

    /**
     * Securely verify Meta webhook challenge token using constant-time comparison.
     */
    public function verifyChallenge(?string $mode, ?string $token, ?string $challenge): ?string
    {
        $configuredToken = (string) config('services.whatsapp.verify_token', '');
        if ($configuredToken === '' || $mode !== 'subscribe' || !$token || !$challenge) {
            return null;
        }

        if (!hash_equals($configuredToken, (string) $token)) {
            return null;
        }

        return (string) $challenge;
    }

    /**
     * Verify Meta X-Hub-Signature-256 header using HMAC-SHA256.
     */
    public function verifySignature(string $rawBody, ?string $signatureHeader): bool
    {
        $appSecret = (string) config('services.whatsapp.app_secret', '');
        $required = (bool) config('services.whatsapp.webhook_signature_required', true);

        if ($appSecret === '') {
            // Never accept unsigned webhooks in production when signature validation is required
            if ($required) {
                Log::warning('WhatsApp webhook rejected: WHATSAPP_APP_SECRET is not configured.');
                return false;
            }
            return true;
        }

        if (!$signatureHeader || !str_starts_with($signatureHeader, 'sha256=')) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $appSecret);

        return hash_equals($expected, $signatureHeader);
    }

    /**
     * Persist webhook event idempotently and dispatch queue job for fast HTTP 200 ACK.
     */
    public function recordAndDispatch(array $payload, string $rawBody, bool $signatureValid): array
    {
        $externalId = $this->extractPrimaryEventId($payload);
        $eventHash = hash('sha256', $externalId !== null ? "meta_wa:{$externalId}" : $rawBody);

        $existing = WhatsAppWebhookEvent::query()->where('event_hash', $eventHash)->first();
        if ($existing) {
            return [
                'status' => 'duplicate',
                'event' => $existing,
            ];
        }

        $eventType = $this->detectEventType($payload);

        $event = WhatsAppWebhookEvent::create([
            'provider' => 'meta_whatsapp',
            'event_hash' => $eventHash,
            'external_event_id' => $externalId,
            'event_type' => $eventType,
            'signature_valid' => $signatureValid,
            'payload' => $payload,
            'status' => 'queued',
        ]);

        ProcessWhatsAppWebhookJob::dispatch($event->id);

        return [
            'status' => 'queued',
            'event' => $event,
        ];
    }

    /**
     * Process a stored WhatsApp webhook event inside a queued job.
     */
    public function processEvent(WhatsAppWebhookEvent $event): void
    {
        $payload = $event->payload;
        $entries = $payload['entry'] ?? [];

        $processedCount = 0;

        foreach ($entries as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                $contactsByWaId = [];
                foreach ($value['contacts'] ?? [] as $contact) {
                    $waId = $contact['wa_id'] ?? null;
                    if ($waId) {
                        $contactsByWaId[$waId] = $contact['profile']['name'] ?? null;
                    }
                }

                foreach ($value['messages'] ?? [] as $msg) {
                    $this->ingestIncomingMessage($event, $msg, $contactsByWaId, $value['metadata'] ?? []);
                    $processedCount++;
                }
            }
        }

        $event->update([
            'status' => 'processed',
            'processed_at' => now(),
            'error_message' => null,
        ]);

        Log::info('WhatsApp webhook event processed', [
            'event_id' => $event->id,
            'messages_ingested' => $processedCount,
        ]);
    }

    protected function ingestIncomingMessage(WhatsAppWebhookEvent $event, array $msg, array $contactsByWaId, array $metadata): ?WhatsAppMessage
    {
        $waMessageId = (string) ($msg['id'] ?? '');
        if ($waMessageId === '') {
            return null;
        }

        // Strict idempotency on message ID
        $existing = WhatsAppMessage::query()->where('wa_message_id', $waMessageId)->first();
        if ($existing) {
            return $existing;
        }

        $senderPhone = (string) ($msg['from'] ?? '');
        $normalizedPhone = $this->phoneNormalizer->normalize($senderPhone);
        $senderName = $contactsByWaId[$senderPhone] ?? null;
        $messageType = (string) ($msg['type'] ?? 'other');
        $receivedAt = isset($msg['timestamp'])
            ? Carbon::createFromTimestamp((int) $msg['timestamp'])
            : now();

        $body = null;
        $mediaId = null;
        $mediaMimeType = null;
        $mediaFilename = null;
        $mediaSha256 = null;
        $mediaDownloadStatus = null;

        switch ($messageType) {
            case 'text':
                $body = $msg['text']['body'] ?? null;
                break;
            case 'document':
                $body = $msg['document']['caption'] ?? null;
                $mediaId = $msg['document']['id'] ?? null;
                $mediaMimeType = $msg['document']['mime_type'] ?? null;
                $mediaFilename = $msg['document']['filename'] ?? 'document';
                $mediaSha256 = $msg['document']['sha256'] ?? null;
                $mediaDownloadStatus = 'pending';
                break;
            case 'image':
                $body = $msg['image']['caption'] ?? null;
                $mediaId = $msg['image']['id'] ?? null;
                $mediaMimeType = $msg['image']['mime_type'] ?? null;
                $mediaFilename = 'image_' . substr($waMessageId, -8) . '.' . $this->guessImageExtension($mediaMimeType);
                $mediaSha256 = $msg['image']['sha256'] ?? null;
                $mediaDownloadStatus = 'pending';
                break;
            case 'audio':
            case 'video':
                $mediaId = $msg[$messageType]['id'] ?? null;
                $mediaMimeType = $msg[$messageType]['mime_type'] ?? null;
                $mediaDownloadStatus = 'pending';
                break;
            case 'location':
                $loc = $msg['location'] ?? [];
                $body = trim(($loc['name'] ?? '') . ' ' . ($loc['address'] ?? '') . ' (' . ($loc['latitude'] ?? '') . ', ' . ($loc['longitude'] ?? '') . ')');
                break;
            default:
                $body = isset($msg['button']['text']) ? $msg['button']['text'] : null;
                break;
        }

        // Try matching an existing candidate by normalized phone (never auto-creates unverified duplicates silently)
        $phoneForms = $this->phoneNormalizer->equivalentForms($senderPhone);
        $matchedCandidate = !empty($phoneForms)
            ? RecruitmentCandidate::query()
                ->where(function ($q) use ($phoneForms) {
                    $q->whereIn('normalized_phone', $phoneForms)
                        ->orWhereIn('whatsapp_phone', $phoneForms);
                })
                ->first()
            : null;

        $applicationId = null;
        if ($matchedCandidate) {
            $applicationId = RecruitmentIntakeApplication::query()
                ->where('candidate_id', $matchedCandidate->id)
                ->latest('applied_at')
                ->value('id');
        }

        $message = WhatsAppMessage::create([
            'wa_message_id' => $waMessageId,
            'webhook_event_id' => $event->id,
            'candidate_id' => $matchedCandidate?->id,
            'application_id' => $applicationId,
            'direction' => 'inbound',
            'sender_phone' => $senderPhone,
            'normalized_phone' => $normalizedPhone,
            'sender_name' => $senderName,
            'message_type' => $messageType,
            'body' => $body,
            'media_id' => $mediaId,
            'media_mime_type' => $mediaMimeType,
            'media_filename' => $mediaFilename,
            'media_sha256' => $mediaSha256,
            'media_download_status' => $mediaDownloadStatus,
            'processing_status' => $matchedCandidate ? 'processed' : 'pending_link',
            'received_at' => $receivedAt,
            'processed_at' => $matchedCandidate ? now() : null,
            'metadata' => [
                'phone_number_id' => $metadata['phone_number_id'] ?? null,
                'display_phone_number' => $metadata['display_phone_number'] ?? null,
                'raw_type' => $messageType,
            ],
        ]);

        // Attempt media download only for supported documents/images
        if ($mediaId && in_array($messageType, ['document', 'image'], true)) {
            $document = $this->mediaService->downloadAndAttach($message, $matchedCandidate);
            if ($document) {
                $message->update(['document_id' => $document->id]);
                if (config('services.recruitment.extraction_enabled', true)) {
                    ExtractRecruitmentDocumentJob::dispatch($document->id);
                }
            }
        }

        return $message;
    }

    protected function extractPrimaryEventId(array $payload): ?string
    {
        $ids = [];
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                foreach ($value['messages'] ?? [] as $msg) {
                    if (!empty($msg['id'])) {
                        $ids[] = 'msg:' . $msg['id'];
                    }
                }
                foreach ($value['statuses'] ?? [] as $status) {
                    if (!empty($status['id']) && !empty($status['status'])) {
                        $ids[] = 'sts:' . $status['id'] . ':' . $status['status'];
                    }
                }
            }
        }

        return !empty($ids) ? implode('|', array_slice($ids, 0, 5)) : null;
    }

    protected function detectEventType(array $payload): string
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                if (!empty($value['messages'])) {
                    return 'message';
                }
                if (!empty($value['statuses'])) {
                    return 'status';
                }
            }
        }

        return 'unknown';
    }

    protected function guessImageExtension(?string $mime): string
    {
        return match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
    }
}
