<?php

namespace App\Http\Controllers\Recruitment;

use App\Exports\RecruitmentCandidatesExport;
use App\Exports\RecruitmentSummaryExport;
use App\Http\Controllers\Controller;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentCommune;
use App\Models\RecruitmentZone;
use App\Services\ActivityLogger;
use App\Services\Recruitment\RecruitmentStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RecruitmentReportController extends Controller
{
    public function index(Request $request, RecruitmentStatsService $statsService): Response
    {
        Gate::authorize('manage-recruitment');

        $filters = $request->only([
            'zone_id', 'department', 'commune', 'education_level',
            'has_survey_experience', 'experience_min', 'status',
            'validation_status', 'date_from', 'date_to', 'search',
        ]);

        $previewCount = (new RecruitmentCandidatesExport($filters, 'all'))->query()->count();
        $pendingCount = (new RecruitmentCandidatesExport($filters, 'pending'))->query()->count();

        return Inertia::render('RecruitmentManagement/Reports/Index', [
            'filters' => $filters,
            'previewCount' => $previewCount,
            'pendingCount' => $pendingCount,
            'stats' => $statsService->dashboardStats(30),
            'zones' => RecruitmentZone::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'code', 'color']),
            'departments' => RecruitmentCommune::query()->distinct()->orderBy('department')->pluck('department'),
            'educationLevels' => RecruitmentCandidate::EDUCATION_LEVELS,
            'statusLabels' => RecruitmentCandidate::STATUS_LABELS,
            'validationLabels' => RecruitmentCandidate::VALIDATION_LABELS,
        ]);
    }

    public function exportCandidates(Request $request): BinaryFileResponse
    {
        Gate::authorize('manage-recruitment');

        $filters = $request->only([
            'zone_id', 'department', 'commune', 'education_level',
            'has_survey_experience', 'experience_min', 'status',
            'validation_status', 'date_from', 'date_to', 'search',
        ]);

        $mode = $request->input('mode', 'all');
        if (!in_array($mode, ['all', 'pending', 'zone'], true)) {
            $mode = 'all';
        }

        $suffix = match ($mode) {
            'pending' => 'en-attente-validation',
            'zone' => 'par-zone',
            default => 'base-complete',
        };

        if ($mode === 'zone' && !empty($filters['zone_id'])) {
            $zone = RecruitmentZone::query()->find((int) $filters['zone_id']);
            if ($zone) {
                $suffix = 'zone-' . Str::slug($zone->code ?: $zone->name);
            }
        }

        $filename = "recrutement-ckdev-{$suffix}-" . now()->format('Y-m-d-His') . '.xlsx';

        try {
            ActivityLogger::log('recruitment_export_excel', "Export Excel généré : {$filename}");
        } catch (\Throwable) {}

        return Excel::download(new RecruitmentCandidatesExport($filters, $mode), $filename);
    }

    public function exportSummary(RecruitmentStatsService $statsService): BinaryFileResponse
    {
        Gate::authorize('manage-recruitment');

        $filename = 'recrutement-ckdev-statistiques-' . now()->format('Y-m-d-His') . '.xlsx';

        try {
            ActivityLogger::log('recruitment_export_stats', "Export statistiques Excel généré : {$filename}");
        } catch (\Throwable) {}

        return Excel::download(new RecruitmentSummaryExport($statsService), $filename);
    }
}
