<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Jobs\ExtractRecruitmentDocumentJob;
use App\Models\CandidateReview;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentCommune;
use App\Models\RecruitmentDocument;
use App\Models\RecruitmentIntakeApplication;
use App\Models\RecruitmentSetting;
use App\Models\RecruitmentZone;
use App\Services\ActivityLogger;
use App\Services\Recruitment\DuplicateDetectionService;
use App\Services\Recruitment\GeoClassificationService;
use App\Services\Recruitment\PhoneNormalizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentCandidateController extends Controller
{
    public function __construct(
        protected PhoneNormalizerService $phoneNormalizer,
        protected DuplicateDetectionService $duplicateService,
        protected GeoClassificationService $geoService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('manage-recruitment');

        $query = RecruitmentCandidate::query()
            ->with([
                'preferredZone:id,name,color',
                'assignedZone:id,name,color',
                'cvDocument:id,candidate_id,original_filename,extraction_status,verification_status',
            ])
            ->withCount(['documents', 'whatsappMessages']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('candidate_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('whatsapp_phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('commune_residence', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('field_of_study', 'like', "%{$search}%");
            });
        }

        if ($request->filled('zone_id')) {
            $zoneVal = $request->input('zone_id');
            if ($zoneVal === 'unassigned') {
                $query->whereNull('assigned_zone_id');
            } else {
                $query->where('assigned_zone_id', (int) $zoneVal);
            }
        }

        if ($request->filled('department')) {
            $query->where('department', $request->input('department'));
        }

        if ($request->filled('commune')) {
            $query->where('commune_residence', 'like', '%' . $request->input('commune') . '%');
        }

        if ($request->filled('status')) {
            $query->where('application_status', $request->input('status'));
        }

        if ($request->filled('validation_status')) {
            $query->where('validation_status', $request->input('validation_status'));
        }

        if ($request->filled('education_level')) {
            $query->where('education_level', $request->input('education_level'));
        }

        if ($request->filled('source')) {
            $query->where('source', $request->input('source'));
        }

        if ($request->boolean('duplicates_only')) {
            $query->where('is_flagged_duplicate', true);
        }

        if ($request->boolean('geo_flagged_only')) {
            $query->where('geo_verification_needed', true);
        }

        if ($request->filled('has_survey_experience') && $request->input('has_survey_experience') !== 'all') {
            $query->where('has_survey_experience', filter_var($request->input('has_survey_experience'), FILTER_VALIDATE_BOOLEAN));
        }

        $candidates = $query
            ->latest('application_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $departments = RecruitmentCommune::query()
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        return Inertia::render('RecruitmentManagement/Candidates/Index', [
            'candidates' => $candidates,
            'filters' => $request->only([
                'search', 'zone_id', 'department', 'commune', 'status',
                'validation_status', 'education_level', 'source',
                'duplicates_only', 'geo_flagged_only', 'has_survey_experience',
            ]),
            'zones' => RecruitmentZone::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code', 'color', 'is_active']),
            'departments' => $departments,
            'statusLabels' => RecruitmentCandidate::STATUS_LABELS,
            'validationLabels' => RecruitmentCandidate::VALIDATION_LABELS,
            'educationLevels' => RecruitmentCandidate::EDUCATION_LEVELS,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('manage-recruitment');

        return Inertia::render('RecruitmentManagement/Candidates/Create', [
            'zones' => RecruitmentZone::query()->active()->get(['id', 'name', 'code', 'color']),
            'communes' => RecruitmentCommune::query()->active()->get(['id', 'zone_id', 'department', 'name']),
            'educationLevels' => RecruitmentCandidate::EDUCATION_LEVELS,
            'languages' => RecruitmentCandidate::LANGUAGES,
            'statusLabels' => RecruitmentCandidate::STATUS_LABELS,
            'validationLabels' => RecruitmentCandidate::VALIDATION_LABELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $maxKb = (int) RecruitmentSetting::getValue('max_document_size_kb', config('services.recruitment.max_upload_kb', 10240));
        $allowedExt = implode(',', RecruitmentDocument::ALLOWED_EXTENSIONS);

        $validated = $request->validate([
            'full_name' => 'required|string|max:180',
            'whatsapp_phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:180',
            'gender' => 'nullable|string|max:30',
            'application_date' => 'nullable|date',
            'commune_residence' => 'nullable|string|max:120',
            'department' => 'nullable|string|max:100',
            'preferred_zone_id' => 'nullable|exists:recruitment_zones,id',
            'preferred_zone_text' => 'nullable|string|max:150',
            'assigned_zone_id' => 'nullable|exists:recruitment_zones,id',
            'education_level' => 'nullable|string|max:120',
            'field_of_study' => 'nullable|string|max:180',
            'professional_experience' => 'nullable|string|max:5000',
            'experience_years' => 'nullable|integer|min:0|max:60',
            'survey_experience' => 'nullable|string|max:5000',
            'has_survey_experience' => 'boolean',
            'languages_spoken' => 'nullable|array',
            'languages_spoken.*' => 'string|max:60',
            'original_whatsapp_message' => 'nullable|string|max:10000',
            'source' => ['nullable', Rule::in(['manual', 'whatsapp', 'web'])],
            'application_status' => ['nullable', Rule::in(array_keys(RecruitmentCandidate::STATUS_LABELS))],
            'validation_status' => ['nullable', Rule::in(array_keys(RecruitmentCandidate::VALIDATION_LABELS))],
            'internal_comments' => 'nullable|string|max:5000',
            'cv_file' => "nullable|file|mimes:{$allowedExt}|max:{$maxKb}",
            'supporting_files' => 'nullable|array|max:5',
            'supporting_files.*' => "file|mimes:{$allowedExt}|max:{$maxKb}",
        ]);

        $geo = $this->geoService->classify($validated['commune_residence'] ?? null, $validated['department'] ?? null);
        $normalizedPhone = $this->phoneNormalizer->normalize($validated['whatsapp_phone'] ?? null);
        $userId = $request->user()?->id;

        $candidate = DB::transaction(function () use ($validated, $geo, $normalizedPhone, $userId, $request) {
            $candidate = RecruitmentCandidate::create([
                'candidate_code' => RecruitmentCandidate::generateCandidateCode(),
                'full_name' => $validated['full_name'],
                'whatsapp_phone' => $validated['whatsapp_phone'] ?? null,
                'normalized_phone' => $normalizedPhone,
                'email' => $validated['email'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'application_date' => $validated['application_date'] ?? now()->toDateString(),
                'commune_residence' => $geo['commune_residence'],
                'department' => $geo['department'],
                'commune_id' => $geo['commune_id'],
                'preferred_zone_id' => $validated['preferred_zone_id'] ?? null,
                'preferred_zone_text' => $validated['preferred_zone_text'] ?? null,
                'assigned_zone_id' => $validated['assigned_zone_id'] ?? null,
                'geo_verification_needed' => $geo['geo_verification_needed'],
                'geo_verification_note' => $geo['geo_verification_note'],
                'education_level' => $validated['education_level'] ?? null,
                'field_of_study' => $validated['field_of_study'] ?? null,
                'professional_experience' => $validated['professional_experience'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'survey_experience' => $validated['survey_experience'] ?? null,
                'has_survey_experience' => $request->boolean('has_survey_experience') || filled($validated['survey_experience'] ?? null),
                'languages_spoken' => array_values(array_filter($validated['languages_spoken'] ?? [])),
                'original_whatsapp_message' => $validated['original_whatsapp_message'] ?? null,
                'source' => $validated['source'] ?? 'manual',
                'application_status' => $validated['application_status'] ?? RecruitmentCandidate::STATUS_PENDING_REVIEW,
                'validation_status' => $validated['validation_status'] ?? RecruitmentCandidate::VALIDATION_PENDING,
                'internal_comments' => $validated['internal_comments'] ?? null,
                'created_by' => $userId,
            ]);

            $application = RecruitmentIntakeApplication::create([
                'reference_code' => RecruitmentIntakeApplication::generateReferenceCode(),
                'candidate_id' => $candidate->id,
                'source' => $candidate->source,
                'applied_at' => $candidate->application_date ? now()->setDateFrom($candidate->application_date) : now(),
                'status' => $candidate->application_status,
                'validation_status' => $candidate->validation_status,
                'original_message' => $candidate->original_whatsapp_message,
                'needs_manual_review' => true,
                'auto_rejected' => false,
                'completeness_score' => $candidate->computeCompletenessScore(),
            ]);

            $documentsToExtract = [];

            if ($request->hasFile('cv_file')) {
                $documentsToExtract[] = $this->storeUploadedDocument(
                    $request->file('cv_file'),
                    $candidate,
                    $application,
                    RecruitmentDocument::TYPE_CV,
                    $userId
                );
            }

            if ($request->hasFile('supporting_files')) {
                foreach ($request->file('supporting_files') as $file) {
                    $documentsToExtract[] = $this->storeUploadedDocument(
                        $file,
                        $candidate,
                        $application,
                        RecruitmentDocument::TYPE_OTHER,
                        $userId
                    );
                }
            }

            // Recompute completeness including newly stored CV
            $application->update(['completeness_score' => $candidate->computeCompletenessScore()]);

            // Non-destructive duplicate detection
            if (RecruitmentSetting::getValue('flag_potential_duplicates', true)) {
                $this->duplicateService->evaluateAndFlag($candidate);
            }

            CandidateReview::create([
                'candidate_id' => $candidate->id,
                'application_id' => $application->id,
                'reviewer_id' => $userId,
                'action' => 'created',
                'new_status' => $candidate->application_status,
                'validation_decision' => $candidate->validation_status,
                'comment' => 'Candidat enregistré manuellement dans le module.',
            ]);

            if (RecruitmentSetting::getValue('auto_extract_documents', true)) {
                foreach ($documentsToExtract as $doc) {
                    if ($doc->document_type === RecruitmentDocument::TYPE_CV) {
                        $doc->update(['extraction_status' => RecruitmentDocument::EXTRACTION_QUEUED]);
                        ExtractRecruitmentDocumentJob::dispatch($doc->id);
                    }
                }
            }

            return $candidate;
        });

        try {
            ActivityLogger::log('recruitment_candidate_created', "Candidat {$candidate->candidate_code} ({$candidate->full_name}) enregistré", $candidate);
        } catch (\Throwable) {}

        return redirect()
            ->route('recruitment-management.candidates.show', $candidate)
            ->with('success', "Candidat {$candidate->candidate_code} enregistré avec succès.");
    }

    public function show(RecruitmentCandidate $candidate): Response
    {
        Gate::authorize('manage-recruitment');

        $candidate->load([
            'commune:id,name,department,zone_id',
            'preferredZone:id,name,color',
            'assignedZone:id,name,color',
            'duplicateOf:id,candidate_code,full_name,whatsapp_phone,email',
            'documents' => fn ($q) => $q->with('verifier:id,name', 'uploader:id,name')->latest(),
            'applications' => fn ($q) => $q->with('reviewer:id,name')->latest('applied_at'),
            'whatsappMessages' => fn ($q) => $q->orderBy('received_at'),
            'reviews' => fn ($q) => $q->with('reviewer:id,name')->latest(),
            'creator:id,name',
            'verifier:id,name',
        ]);

        $potentialDuplicates = $this->duplicateService->findPotentialDuplicates([
            'whatsapp_phone' => $candidate->whatsapp_phone,
            'normalized_phone' => $candidate->normalized_phone,
            'email' => $candidate->email,
            'full_name' => $candidate->full_name,
        ], $candidate->id)->map(fn ($row) => [
            'id' => $row['candidate']->id,
            'candidate_code' => $row['candidate']->candidate_code,
            'full_name' => $row['candidate']->full_name,
            'whatsapp_phone' => $row['candidate']->whatsapp_phone,
            'email' => $row['candidate']->email,
            'application_status' => $row['candidate']->application_status,
            'reasons' => $row['reasons'],
        ])->values();

        return Inertia::render('RecruitmentManagement/Candidates/Show', [
            'candidate' => $candidate,
            'potentialDuplicates' => $potentialDuplicates,
            'completenessScore' => $candidate->computeCompletenessScore(),
            'zones' => RecruitmentZone::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code', 'color', 'is_active']),
            'communes' => RecruitmentCommune::query()->active()->get(['id', 'zone_id', 'department', 'name']),
            'educationLevels' => RecruitmentCandidate::EDUCATION_LEVELS,
            'languages' => RecruitmentCandidate::LANGUAGES,
            'statusLabels' => RecruitmentCandidate::STATUS_LABELS,
            'validationLabels' => RecruitmentCandidate::VALIDATION_LABELS,
            'documentTypeLabels' => RecruitmentDocument::TYPE_LABELS,
        ]);
    }

    public function update(Request $request, RecruitmentCandidate $candidate): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'full_name' => 'required|string|max:180',
            'whatsapp_phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:180',
            'gender' => 'nullable|string|max:30',
            'application_date' => 'nullable|date',
            'commune_residence' => 'nullable|string|max:120',
            'department' => 'nullable|string|max:100',
            'preferred_zone_id' => 'nullable|exists:recruitment_zones,id',
            'preferred_zone_text' => 'nullable|string|max:150',
            'assigned_zone_id' => 'nullable|exists:recruitment_zones,id',
            'education_level' => 'nullable|string|max:120',
            'field_of_study' => 'nullable|string|max:180',
            'professional_experience' => 'nullable|string|max:5000',
            'experience_years' => 'nullable|integer|min:0|max:60',
            'survey_experience' => 'nullable|string|max:5000',
            'has_survey_experience' => 'boolean',
            'languages_spoken' => 'nullable|array',
            'languages_spoken.*' => 'string|max:60',
            'original_whatsapp_message' => 'nullable|string|max:10000',
            'internal_comments' => 'nullable|string|max:5000',
            'geo_verification_needed' => 'boolean',
        ]);

        $geo = $this->geoService->classify($validated['commune_residence'] ?? null, $validated['department'] ?? null);

        $candidate->update([
            'full_name' => $validated['full_name'],
            'whatsapp_phone' => $validated['whatsapp_phone'] ?? null,
            'normalized_phone' => $this->phoneNormalizer->normalize($validated['whatsapp_phone'] ?? null),
            'email' => $validated['email'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'application_date' => $validated['application_date'] ?? $candidate->application_date,
            'commune_residence' => $geo['commune_residence'],
            'department' => $geo['department'],
            'commune_id' => $geo['commune_id'],
            'preferred_zone_id' => $validated['preferred_zone_id'] ?? null,
            'preferred_zone_text' => $validated['preferred_zone_text'] ?? null,
            'assigned_zone_id' => $validated['assigned_zone_id'] ?? null,
            'geo_verification_needed' => $request->has('geo_verification_needed')
                ? $request->boolean('geo_verification_needed')
                : $geo['geo_verification_needed'],
            'geo_verification_note' => $geo['geo_verification_note'],
            'education_level' => $validated['education_level'] ?? null,
            'field_of_study' => $validated['field_of_study'] ?? null,
            'professional_experience' => $validated['professional_experience'] ?? null,
            'experience_years' => $validated['experience_years'] ?? null,
            'survey_experience' => $validated['survey_experience'] ?? null,
            'has_survey_experience' => $request->boolean('has_survey_experience') || filled($validated['survey_experience'] ?? null),
            'languages_spoken' => array_values(array_filter($validated['languages_spoken'] ?? [])),
            'original_whatsapp_message' => $validated['original_whatsapp_message'] ?? $candidate->original_whatsapp_message,
            'internal_comments' => $validated['internal_comments'] ?? $candidate->internal_comments,
        ]);

        if (RecruitmentSetting::getValue('flag_potential_duplicates', true)) {
            $this->duplicateService->evaluateAndFlag($candidate);
        }

        if ($latestApp = $candidate->latestApplication) {
            $latestApp->update(['completeness_score' => $candidate->computeCompletenessScore()]);
        }

        CandidateReview::create([
            'candidate_id' => $candidate->id,
            'application_id' => $candidate->latestApplication?->id,
            'reviewer_id' => $request->user()?->id,
            'action' => 'profile_updated',
            'comment' => 'Informations du profil mises à jour.',
        ]);

        return back()->with('success', 'Profil du candidat mis à jour.');
    }

    public function assignZone(Request $request, RecruitmentCandidate $candidate): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'assigned_zone_id' => 'nullable|exists:recruitment_zones,id',
            'comment' => 'nullable|string|max:1000',
            'mark_geo_verified' => 'boolean',
        ]);

        $previousZone = $candidate->assignedZone?->name ?? 'Aucune';
        $newZone = $validated['assigned_zone_id']
            ? RecruitmentZone::query()->find($validated['assigned_zone_id'])?->name
            : 'Aucune';

        $updates = ['assigned_zone_id' => $validated['assigned_zone_id'] ?? null];
        if ($request->boolean('mark_geo_verified')) {
            $updates['geo_verification_needed'] = false;
            $updates['geo_verification_note'] = null;
        }
        $candidate->update($updates);

        CandidateReview::create([
            'candidate_id' => $candidate->id,
            'application_id' => $candidate->latestApplication?->id,
            'reviewer_id' => $request->user()?->id,
            'action' => 'zone_assigned',
            'comment' => $validated['comment'] ?? "Zone assignée modifiée : {$previousZone} → {$newZone}",
            'changes' => ['previous_zone' => $previousZone, 'new_zone' => $newZone],
        ]);

        try {
            ActivityLogger::log('recruitment_zone_assigned', "Zone assignée à {$candidate->candidate_code} : {$newZone}", $candidate);
        } catch (\Throwable) {}

        return back()->with('success', 'Zone de recrutement assignée avec succès.');
    }

    public function review(Request $request, RecruitmentCandidate $candidate): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'application_status' => ['required', Rule::in(array_keys(RecruitmentCandidate::STATUS_LABELS))],
            'validation_status' => ['required', Rule::in(array_keys(RecruitmentCandidate::VALIDATION_LABELS))],
            'comment' => 'nullable|string|max:3000',
            'internal_comments' => 'nullable|string|max:5000',
            'clear_duplicate_flag' => 'boolean',
        ]);

        $previousStatus = $candidate->application_status;
        $userId = $request->user()?->id;

        $updates = [
            'application_status' => $validated['application_status'],
            'validation_status' => $validated['validation_status'],
        ];

        if (array_key_exists('internal_comments', $validated) && $validated['internal_comments'] !== null) {
            $updates['internal_comments'] = $validated['internal_comments'];
        }

        if ($validated['validation_status'] === RecruitmentCandidate::VALIDATION_VERIFIED) {
            $updates['verified_by'] = $userId;
            $updates['verified_at'] = now();
        }

        if ($request->boolean('clear_duplicate_flag')) {
            $updates['is_flagged_duplicate'] = false;
            $updates['duplicate_reason'] = null;
        }

        $candidate->update($updates);

        if ($app = $candidate->latestApplication) {
            $app->update([
                'status' => $validated['application_status'],
                'validation_status' => $validated['validation_status'],
                'needs_manual_review' => $validated['validation_status'] !== RecruitmentCandidate::VALIDATION_VERIFIED,
                'reviewer_notes' => $validated['comment'] ?? $app->reviewer_notes,
                'reviewed_by' => $userId,
                'reviewed_at' => now(),
            ]);
        }

        CandidateReview::create([
            'candidate_id' => $candidate->id,
            'application_id' => $candidate->latestApplication?->id,
            'reviewer_id' => $userId,
            'action' => 'validation',
            'previous_status' => $previousStatus,
            'new_status' => $validated['application_status'],
            'validation_decision' => $validated['validation_status'],
            'comment' => $validated['comment'] ?? null,
        ]);

        try {
            ActivityLogger::log(
                'recruitment_candidate_reviewed',
                "Revue du candidat {$candidate->candidate_code} : {$previousStatus} → {$validated['application_status']}",
                $candidate
            );
        } catch (\Throwable) {}

        return back()->with('success', 'Décision de revue enregistrée.');
    }

    public function checkDuplicates(Request $request): JsonResponse
    {
        Gate::authorize('manage-recruitment');

        $matches = $this->duplicateService->findPotentialDuplicates([
            'whatsapp_phone' => $request->input('whatsapp_phone'),
            'email' => $request->input('email'),
            'full_name' => $request->input('full_name'),
        ], $request->integer('exclude_id') ?: null);

        return response()->json([
            'duplicates' => $matches->map(fn ($row) => [
                'id' => $row['candidate']->id,
                'candidate_code' => $row['candidate']->candidate_code,
                'full_name' => $row['candidate']->full_name,
                'whatsapp_phone' => $row['candidate']->whatsapp_phone,
                'email' => $row['candidate']->email,
                'reasons' => $row['reasons'],
            ])->values(),
        ]);
    }

    public function destroy(RecruitmentCandidate $candidate): RedirectResponse
    {
        Gate::authorize('admin-recruitment');

        $code = $candidate->candidate_code;
        $candidate->delete();

        try {
            ActivityLogger::log('recruitment_candidate_deleted', "Candidat {$code} archivé (suppression douce)");
        } catch (\Throwable) {}

        return redirect()
            ->route('recruitment-management.candidates.index')
            ->with('success', "Candidat {$code} archivé.");
    }

    protected function storeUploadedDocument($file, RecruitmentCandidate $candidate, ?RecruitmentIntakeApplication $application, string $type, ?int $userId): RecruitmentDocument
    {
        $diskName = config('services.recruitment.storage_disk', 'local');
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        $safeName = Str::uuid()->toString() . '.' . $extension;
        $path = 'recruitment/documents/' . now()->format('Y/m') . '/' . $safeName;

        Storage::disk($diskName)->putFileAs(dirname($path), $file, basename($path));
        $sha256 = @hash_file('sha256', $file->getRealPath()) ?: null;

        return RecruitmentDocument::create([
            'candidate_id' => $candidate->id,
            'application_id' => $application?->id,
            'document_type' => $type,
            'original_filename' => $file->getClientOriginalName(),
            'storage_disk' => $diskName,
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'file_size' => $file->getSize(),
            'sha256_hash' => $sha256,
            'is_original' => true,
            'source' => 'manual',
            'extraction_status' => RecruitmentDocument::EXTRACTION_PENDING,
            'verification_status' => RecruitmentDocument::VERIFICATION_UNVERIFIED,
            'uploaded_by' => $userId,
        ]);
    }
}
