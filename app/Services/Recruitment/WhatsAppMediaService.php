<?php

namespace App\Services\Recruitment;

use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentDocument;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WhatsAppMediaService
{
    /**
     * Download a media attachment from Meta WhatsApp Cloud API when access token is configured.
     * Gracefully marks status as `awaiting_token` if the WhatsApp number is not yet connected.
     */
    public function downloadAndAttach(WhatsAppMessage $message, ?RecruitmentCandidate $candidate = null): ?RecruitmentDocument
    {
        if (!$message->media_id) {
            return null;
        }

        $accessToken = (string) config('services.whatsapp.access_token', '');
        if ($accessToken === '') {
            $message->update([
                'media_download_status' => 'awaiting_token',
                'processing_error' => 'WHATSAPP_ACCESS_TOKEN non configuré — pièce jointe en attente de téléchargement.',
            ]);
            return null;
        }

        try {
            $baseUrl = rtrim((string) config('services.whatsapp.base_url', 'https://graph.facebook.com'), '/');
            $version = (string) config('services.whatsapp.graph_version', 'v21.0');

            // Step 1: Retrieve media URL from Meta Graph API
            $metaResponse = Http::withToken($accessToken)
                ->timeout(30)
                ->get("{$baseUrl}/{$version}/{$message->media_id}");

            if (!$metaResponse->successful()) {
                throw new \RuntimeException('Impossible de récupérer les métadonnées média Meta (HTTP ' . $metaResponse->status() . ').');
            }

            $downloadUrl = $metaResponse->json('url');
            $mimeType = $metaResponse->json('mime_type', $message->media_mime_type);
            if (!$downloadUrl) {
                throw new \RuntimeException('URL de téléchargement absente dans la réponse Meta.');
            }

            // Step 2: Download binary payload
            $binaryResponse = Http::withToken($accessToken)
                ->timeout(60)
                ->get($downloadUrl);

            if (!$binaryResponse->successful()) {
                throw new \RuntimeException('Échec du téléchargement média Meta (HTTP ' . $binaryResponse->status() . ').');
            }

            $bytes = $binaryResponse->body();
            $extension = $this->resolveExtension($message->media_filename, $mimeType);
            if (!in_array($extension, RecruitmentDocument::ALLOWED_EXTENSIONS, true)) {
                $message->update([
                    'media_download_status' => 'unsupported_type',
                    'processing_error' => "Type de fichier non supporté : .{$extension}",
                ]);
                return null;
            }

            $diskName = config('services.recruitment.storage_disk', 'local');
            $safeName = Str::uuid()->toString() . '.' . $extension;
            $storagePath = 'recruitment/whatsapp/' . now()->format('Y/m') . '/' . $safeName;
            Storage::disk($diskName)->put($storagePath, $bytes);

            $document = RecruitmentDocument::create([
                'candidate_id' => $candidate?->id,
                'application_id' => $message->application_id,
                'document_type' => $extension === 'pdf' || in_array($extension, ['doc', 'docx'], true)
                    ? RecruitmentDocument::TYPE_CV
                    : RecruitmentDocument::TYPE_OTHER,
                'original_filename' => $message->media_filename ?: "whatsapp_{$message->id}.{$extension}",
                'storage_disk' => $diskName,
                'storage_path' => $storagePath,
                'mime_type' => $mimeType,
                'extension' => $extension,
                'file_size' => strlen($bytes),
                'sha256_hash' => hash('sha256', $bytes),
                'is_original' => true,
                'source' => 'whatsapp',
                'extraction_status' => RecruitmentDocument::EXTRACTION_PENDING,
                'verification_status' => RecruitmentDocument::VERIFICATION_UNVERIFIED,
            ]);

            $message->update([
                'document_id' => $document->id,
                'media_download_status' => 'downloaded',
                'processing_error' => null,
            ]);

            return $document;
        } catch (\Throwable $e) {
            Log::warning('WhatsApp media download failed', [
                'message_id' => $message->id,
                'media_id' => $message->media_id,
                'error' => $e->getMessage(),
            ]);

            $message->update([
                'media_download_status' => 'failed',
                'processing_error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    protected function resolveExtension(?string $filename, ?string $mimeType): string
    {
        if ($filename) {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if ($ext !== '') {
                return $ext === 'jpeg' ? 'jpg' : $ext;
            }
        }

        return match ($mimeType) {
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            default => 'bin',
        };
    }
}
