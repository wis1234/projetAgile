<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Jobs\ExtractRecruitmentDocumentJob;
use App\Models\CandidateReview;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentIntakeApplication;
use App\Models\RecruitmentZone;
use App\Models\WhatsAppMessage;
use App\Services\ActivityLogger;
use App\Services\Recruitment\DuplicateDetectionService;
use App\Services\Recruitment\GeoClassificationService;
use App\Services\Recruitment\PhoneNormalizerService;
use App\Services\Recruitment\WhatsAppMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WhatsAppMessageController extends Controller
{
    public function __construct(
        protected PhoneNormalizerService $phoneNormalizer,
        protected DuplicateDetectionService $duplicateService,
        protected GeoClassificationService $geoService,
        protected WhatsAppMediaService $mediaService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('manage-recruitment');

        $query = WhatsAppMessage::query()
            ->with([
                'candidate:id,candidate_code,full_name,whatsapp_phone',
                'document:id,original_filename,extension,file_size,extraction_status,verification_status',
            ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('sender_phone', 'like', "%{$search}%")
                    ->orWhere('sender_name', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%")
                    ->orWhere('media_filename', 'like', "%{$search}%");
            });
        }

        if ($request->filled('processing_status')) {
            $query->where('processing_status', $request->input('processing_status'));
        }

        if ($request->filled('message_type')) {
            $query->where('message_type', $request->input('message_type'));
        }

        if ($request->boolean('unlinked_only')) {
            $query->whereNull('candidate_id');
        }

        $messages = $query->latest('received_at')->latest('id')->paginate(25)->withQueryString();

        $summary = [
            'total' => WhatsAppMessage::query()->count(),
            'unlinked' => WhatsAppMessage::query()->whereNull('candidate_id')->count(),
            'with_media' => WhatsAppMessage::query()->whereNotNull('media_id')->count(),
            'awaiting_token' => WhatsAppMessage::query()->where('media_download_status', 'awaiting_token')->count(),
        ];

        return Inertia::render('RecruitmentManagement/WhatsApp/Index', [
            'messages' => $messages,
            'summary' => $summary,
            'filters' => $request->only(['search', 'processing_status', 'message_type', 'unlinked_only']),
            'candidates' => RecruitmentCandidate::query()->orderBy('full_name')->limit(200)->get(['id', 'candidate_code', 'full_name', 'whatsapp_phone']),
            'zones' => RecruitmentZone::query()->active()->get(['id', 'name', 'color']),
            'webhookUrl' => url('/api/whatsapp/webhook'),
            'whatsappConfigured' => !empty(config('services.whatsapp.access_token'))
                && !empty(config('services.whatsapp.app_secret'))
                && !empty(config('services.whatsapp.verify_token')),
        ]);
    }

    public function linkCandidate(Request $request, WhatsAppMessage $message): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'candidate_id' => 'required|exists:recruitment_candidates,id',
        ]);

        $candidate = RecruitmentCandidate::query()->findOrFail($validated['candidate_id']);

        $message->update([
            'candidate_id' => $candidate->id,
            'application_id' => $candidate->latestApplication?->id,
            'processing_status' => 'processed',
            'processed_at' => now(),
        ]);

        if ($message->document && !$message->document->candidate_id) {
            $message->document->update([
                'candidate_id' => $candidate->id,
                'application_id' => $candidate->latestApplication?->id,
            ]);
        }

        if (!$candidate->original_whatsapp_message && $message->body) {
            $candidate->update(['original_whatsapp_message' => $message->body]);
        }

        return back()->with('success', "Message associé au candidat {$candidate->candidate_code}.");
    }

    public function createCandidateFromMessage(Request $request, WhatsAppMessage $message): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'full_name' => 'nullable|string|max:180',
            'commune_residence' => 'nullable|string|max:120',
            'department' => 'nullable|string|max:100',
            'preferred_zone_id' => 'nullable|exists:recruitment_zones,id',
        ]);

        $detectedCommunes = $this->geoService->detectCommunesInText($message->body);
        $inferredCommune = $validated['commune_residence'] ?? (count($detectedCommunes) === 1 ? $detectedCommunes[0]['name'] : null);
        $inferredDept = $validated['department'] ?? (count($detectedCommunes) === 1 ? $detectedCommunes[0]['department'] : null);
        $geo = $this->geoService->classify($inferredCommune, $inferredDept);

        $userId = $request->user()?->id;

        $candidate = DB::transaction(function () use ($message, $validated, $geo, $userId) {
            $candidate = RecruitmentCandidate::create([
                'candidate_code' => RecruitmentCandidate::generateCandidateCode(),
                'full_name' => $validated['full_name'] ?: ($message->sender_name ?: 'Candidat WhatsApp ' . $message->sender_phone),
                'whatsapp_phone' => $message->sender_phone,
                'normalized_phone' => $this->phoneNormalizer->normalize($message->sender_phone),
                'application_date' => $message->received_at?->toDateString() ?? now()->toDateString(),
                'commune_residence' => $geo['commune_residence'],
                'department' => $geo['department'],
                'commune_id' => $geo['commune_id'],
                'preferred_zone_id' => $validated['preferred_zone_id'] ?? null,
                'geo_verification_needed' => $geo['geo_verification_needed'],
                'geo_verification_note' => $geo['geo_verification_note'],
                'original_whatsapp_message' => $message->body,
                'source' => 'whatsapp',
                'application_status' => RecruitmentCandidate::STATUS_NEW,
                'validation_status' => RecruitmentCandidate::VALIDATION_NEEDS_VERIFICATION,
                'created_by' => $userId,
            ]);

            $application = RecruitmentIntakeApplication::firstOrCreate(
                ['external_reference' => $message->wa_message_id],
                [
                    'reference_code' => RecruitmentIntakeApplication::generateReferenceCode(),
                    'candidate_id' => $candidate->id,
                    'source' => 'whatsapp',
                    'applied_at' => $message->received_at ?? now(),
                    'status' => RecruitmentCandidate::STATUS_NEW,
                    'validation_status' => RecruitmentCandidate::VALIDATION_NEEDS_VERIFICATION,
                    'original_message' => $message->body,
                    'needs_manual_review' => true,
                    'auto_rejected' => false,
                    'completeness_score' => $candidate->computeCompletenessScore(),
                ]
            );

            $message->update([
                'candidate_id' => $candidate->id,
                'application_id' => $application->id,
                'processing_status' => 'processed',
                'processed_at' => now(),
            ]);

            if ($message->document) {
                $message->document->update([
                    'candidate_id' => $candidate->id,
                    'application_id' => $application->id,
                ]);
            }

            $this->duplicateService->evaluateAndFlag($candidate);

            CandidateReview::create([
                'candidate_id' => $candidate->id,
                'application_id' => $application->id,
                'reviewer_id' => $userId,
                'action' => 'created_from_whatsapp',
                'new_status' => RecruitmentCandidate::STATUS_NEW,
                'validation_decision' => RecruitmentCandidate::VALIDATION_NEEDS_VERIFICATION,
                'comment' => 'Candidat créé depuis le message WhatsApp #' . $message->wa_message_id,
            ]);

            return $candidate;
        });

        try {
            ActivityLogger::log('recruitment_candidate_from_whatsapp', "Candidat {$candidate->candidate_code} créé depuis WhatsApp", $candidate);
        } catch (\Throwable) {}

        return redirect()
            ->route('recruitment-management.candidates.show', $candidate)
            ->with('success', "Candidat {$candidate->candidate_code} créé depuis le message WhatsApp.");
    }

    public function retryMedia(WhatsAppMessage $message): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        if (!$message->media_id) {
            return back()->with('warning', 'Aucun média associé à ce message.');
        }

        $doc = $this->mediaService->downloadAndAttach($message, $message->candidate);
        if (!$doc) {
            return back()->with('warning', 'Téléchargement impossible pour le moment : ' . ($message->fresh()->processing_error ?? 'vérifiez la configuration Meta.'));
        }

        if (config('services.recruitment.extraction_enabled', true)) {
            ExtractRecruitmentDocumentJob::dispatch($doc->id);
        }

        return back()->with('success', 'Pièce jointe WhatsApp téléchargée et mise en file d’extraction.');
    }
}
