<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentReviewController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-recruitment');

        $tab = $request->input('tab', 'pending');

        $query = RecruitmentCandidate::query()
            ->with([
                'assignedZone:id,name,color',
                'preferredZone:id,name',
                'cvDocument:id,candidate_id,original_filename,extraction_status,verification_status,extracted_data',
                'latestApplication:id,candidate_id,reference_code,completeness_score,applied_at,needs_manual_review',
            ])
            ->withCount('documents');

        match ($tab) {
            'geo_flagged' => $query->where('geo_verification_needed', true),
            'duplicates' => $query->where('is_flagged_duplicate', true),
            'flagged' => $query->whereIn('application_status', [
                RecruitmentCandidate::STATUS_FLAGGED,
                RecruitmentCandidate::STATUS_INCOMPLETE,
            ]),
            'validated' => $query->whereIn('application_status', [
                RecruitmentCandidate::STATUS_VALIDATED,
                RecruitmentCandidate::STATUS_SHORTLISTED,
            ]),
            'rejected' => $query->where('application_status', RecruitmentCandidate::STATUS_REJECTED),
            default => $query->whereIn('application_status', [
                RecruitmentCandidate::STATUS_NEW,
                RecruitmentCandidate::STATUS_PENDING_REVIEW,
                RecruitmentCandidate::STATUS_UNDER_REVIEW,
            ]),
        };

        if ($request->filled('zone_id')) {
            $query->where('assigned_zone_id', (int) $request->input('zone_id'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('candidate_code', 'like', "%{$search}%")
                    ->orWhere('whatsapp_phone', 'like', "%{$search}%")
                    ->orWhere('commune_residence', 'like', "%{$search}%");
            });
        }

        $candidates = $query->oldest('application_date')->oldest('id')->paginate(15)->withQueryString();

        $counts = [
            'pending' => RecruitmentCandidate::query()->whereIn('application_status', [
                RecruitmentCandidate::STATUS_NEW,
                RecruitmentCandidate::STATUS_PENDING_REVIEW,
                RecruitmentCandidate::STATUS_UNDER_REVIEW,
            ])->count(),
            'geo_flagged' => RecruitmentCandidate::query()->where('geo_verification_needed', true)->count(),
            'duplicates' => RecruitmentCandidate::query()->where('is_flagged_duplicate', true)->count(),
            'flagged' => RecruitmentCandidate::query()->whereIn('application_status', [
                RecruitmentCandidate::STATUS_FLAGGED,
                RecruitmentCandidate::STATUS_INCOMPLETE,
            ])->count(),
            'validated' => RecruitmentCandidate::query()->whereIn('application_status', [
                RecruitmentCandidate::STATUS_VALIDATED,
                RecruitmentCandidate::STATUS_SHORTLISTED,
            ])->count(),
            'rejected' => RecruitmentCandidate::query()->where('application_status', RecruitmentCandidate::STATUS_REJECTED)->count(),
        ];

        return Inertia::render('RecruitmentManagement/Reviews/Index', [
            'candidates' => $candidates,
            'counts' => $counts,
            'tab' => $tab,
            'filters' => $request->only(['search', 'zone_id', 'tab']),
            'zones' => RecruitmentZone::query()->active()->get(['id', 'name', 'color']),
            'statusLabels' => RecruitmentCandidate::STATUS_LABELS,
            'validationLabels' => RecruitmentCandidate::VALIDATION_LABELS,
        ]);
    }
}
