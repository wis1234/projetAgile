<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Jobs\ExtractRecruitmentDocumentJob;
use App\Models\CandidateReview;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentDocument;
use App\Models\RecruitmentSetting;
use App\Services\ActivityLogger;
use App\Services\Recruitment\CvExtractionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class RecruitmentDocumentController extends Controller
{
    public function __construct(
        protected CvExtractionService $extractionService
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('manage-recruitment');

        $query = RecruitmentDocument::query()
            ->with([
                'candidate:id,candidate_code,full_name,whatsapp_phone,email,commune_residence,department,education_level,field_of_study,languages_spoken,has_survey_experience',
                'uploader:id,name',
                'verifier:id,name',
            ]);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('original_filename', 'like', "%{$search}%")
                    ->orWhereHas('candidate', function ($sub) use ($search) {
                        $sub->where('full_name', 'like', "%{$search}%")
                            ->orWhere('candidate_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('document_type')) {
            $query->where('document_type', $request->input('document_type'));
        }

        if ($request->filled('extraction_status')) {
            $query->where('extraction_status', $request->input('extraction_status'));
        }

        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->input('verification_status'));
        }

        $documents = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total' => RecruitmentDocument::query()->count(),
            'cvs' => RecruitmentDocument::query()->where('document_type', RecruitmentDocument::TYPE_CV)->count(),
            'extracted' => RecruitmentDocument::query()->where('extraction_status', RecruitmentDocument::EXTRACTION_COMPLETED)->count(),
            'unverified' => RecruitmentDocument::query()->where('verification_status', RecruitmentDocument::VERIFICATION_UNVERIFIED)->count(),
            'failed' => RecruitmentDocument::query()->where('extraction_status', RecruitmentDocument::EXTRACTION_FAILED)->count(),
        ];

        return Inertia::render('RecruitmentManagement/Documents/Index', [
            'documents' => $documents,
            'summary' => $summary,
            'filters' => $request->only(['search', 'document_type', 'extraction_status', 'verification_status']),
            'documentTypeLabels' => RecruitmentDocument::TYPE_LABELS,
            'candidates' => RecruitmentCandidate::query()->orderBy('full_name')->limit(200)->get(['id', 'candidate_code', 'full_name']),
            'ocrConfigured' => !empty(config('services.recruitment.extraction_url')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $maxKb = (int) RecruitmentSetting::getValue('max_document_size_kb', config('services.recruitment.max_upload_kb', 10240));
        $allowedExt = implode(',', RecruitmentDocument::ALLOWED_EXTENSIONS);

        $validated = $request->validate([
            'candidate_id' => 'required|exists:recruitment_candidates,id',
            'document_type' => ['required', Rule::in(array_keys(RecruitmentDocument::TYPE_LABELS))],
            'file' => "required|file|mimes:{$allowedExt}|max:{$maxKb}",
            'run_extraction' => 'boolean',
        ]);

        $candidate = RecruitmentCandidate::query()->findOrFail($validated['candidate_id']);
        $file = $request->file('file');
        $diskName = config('services.recruitment.storage_disk', 'local');
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        $safeName = Str::uuid()->toString() . '.' . $extension;
        $storagePath = 'recruitment/documents/' . now()->format('Y/m') . '/' . $safeName;

        Storage::disk($diskName)->putFileAs(dirname($storagePath), $file, basename($storagePath));
        $sha256 = @hash_file('sha256', $file->getRealPath()) ?: null;

        $document = RecruitmentDocument::create([
            'candidate_id' => $candidate->id,
            'application_id' => $candidate->latestApplication?->id,
            'document_type' => $validated['document_type'],
            'original_filename' => $file->getClientOriginalName(),
            'storage_disk' => $diskName,
            'storage_path' => $storagePath,
            'mime_type' => $file->getMimeType(),
            'extension' => $extension,
            'file_size' => $file->getSize(),
            'sha256_hash' => $sha256,
            'is_original' => true,
            'source' => 'manual',
            'extraction_status' => RecruitmentDocument::EXTRACTION_PENDING,
            'verification_status' => RecruitmentDocument::VERIFICATION_UNVERIFIED,
            'uploaded_by' => $request->user()?->id,
        ]);

        if ($request->boolean('run_extraction', true)) {
            $document->update(['extraction_status' => RecruitmentDocument::EXTRACTION_QUEUED]);
            ExtractRecruitmentDocumentJob::dispatch($document->id);
        }

        if ($app = $candidate->latestApplication) {
            $app->update(['completeness_score' => $candidate->computeCompletenessScore()]);
        }

        try {
            ActivityLogger::log('recruitment_document_uploaded', "Document {$document->original_filename} ajouté pour {$candidate->candidate_code}", $document);
        } catch (\Throwable) {}

        return back()->with('success', 'Document enregistré de manière sécurisée (original préservé).');
    }

    public function download(Request $request, RecruitmentDocument $document): SymfonyResponse
    {
        Gate::authorize('manage-recruitment');

        $disk = Storage::disk($document->storage_disk ?: 'local');
        if (!$disk->exists($document->storage_path)) {
            abort(404, 'Fichier introuvable.');
        }

        $safeDownloadName = preg_replace('/[^\w.\- ]+/u', '_', $document->original_filename) ?: ('document.' . ($document->extension ?: 'bin'));
        $inline = $request->boolean('inline') && in_array(strtolower((string) $document->extension), ['pdf', 'jpg', 'jpeg', 'png'], true);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ];

        try {
            ActivityLogger::log('recruitment_document_accessed', "Consultation/téléchargement du document {$document->original_filename}", $document);
        } catch (\Throwable) {}

        if ($inline) {
            return response()->file($disk->path($document->storage_path), array_merge($headers, [
                'Content-Type' => $document->mime_type ?: 'application/octet-stream',
                'Content-Disposition' => 'inline; filename="' . $safeDownloadName . '"',
            ]));
        }

        return $disk->download($document->storage_path, $safeDownloadName, $headers);
    }

    public function extract(RecruitmentDocument $document): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $this->extractionService->extract($document);

        return back()->with('success', 'Extraction du document terminée. Veuillez vérifier manuellement les informations.');
    }

    public function verify(Request $request, RecruitmentDocument $document): RedirectResponse
    {
        Gate::authorize('manage-recruitment');

        $validated = $request->validate([
            'apply_fields' => 'nullable|array',
            'apply_fields.full_name' => 'nullable|string|max:180',
            'apply_fields.whatsapp_phone' => 'nullable|string|max:40',
            'apply_fields.email' => 'nullable|email|max:180',
            'apply_fields.commune_residence' => 'nullable|string|max:120',
            'apply_fields.department' => 'nullable|string|max:100',
            'apply_fields.education_level' => 'nullable|string|max:120',
            'apply_fields.field_of_study' => 'nullable|string|max:180',
            'apply_fields.has_survey_experience' => 'nullable|boolean',
            'apply_fields.languages_spoken' => 'nullable|array',
            'verification_status' => ['required', Rule::in([
                RecruitmentDocument::VERIFICATION_VERIFIED,
                RecruitmentDocument::VERIFICATION_CORRECTED,
            ])],
            'comment' => 'nullable|string|max:1500',
        ]);

        $userId = $request->user()?->id;

        if ($document->candidate && !empty($validated['apply_fields'])) {
            $this->extractionService->applyVerifiedFields(
                $document,
                $document->candidate,
                $validated['apply_fields'],
                $userId
            );
        }

        $document->update([
            'verification_status' => $validated['verification_status'],
            'verified_by' => $userId,
            'verified_at' => now(),
        ]);

        if ($document->candidate) {
            CandidateReview::create([
                'candidate_id' => $document->candidate_id,
                'application_id' => $document->application_id,
                'reviewer_id' => $userId,
                'action' => 'document_verified',
                'comment' => $validated['comment'] ?? "Document {$document->original_filename} vérifié manuellement.",
                'changes' => $validated['apply_fields'] ?? null,
            ]);
        }

        return back()->with('success', 'Vérification manuelle du document enregistrée.');
    }
}
