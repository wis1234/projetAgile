<?php

namespace App\Services\Recruitment;

use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentDocument;
use App\Models\RecruitmentIntakeApplication;
use App\Models\RecruitmentZone;
use App\Models\WhatsAppMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecruitmentStatsService
{
    /**
     * Build dynamic recruitment statistics from the database (compatible with MySQL & SQLite).
     */
    public function dashboardStats(int $days = 30): array
    {
        $totalApplications = RecruitmentIntakeApplication::query()->count();
        $totalCandidates = RecruitmentCandidate::query()->count();

        $cvQuery = RecruitmentDocument::query()->where('document_type', RecruitmentDocument::TYPE_CV);
        $cvsReceived = (clone $cvQuery)->count();
        $cvsProcessed = (clone $cvQuery)
            ->where('extraction_status', RecruitmentDocument::EXTRACTION_COMPLETED)
            ->count();
        $cvsVerified = (clone $cvQuery)
            ->whereIn('verification_status', [RecruitmentDocument::VERIFICATION_VERIFIED, RecruitmentDocument::VERIFICATION_CORRECTED])
            ->count();

        $pendingReview = RecruitmentCandidate::query()
            ->whereIn('application_status', [
                RecruitmentCandidate::STATUS_NEW,
                RecruitmentCandidate::STATUS_PENDING_REVIEW,
                RecruitmentCandidate::STATUS_UNDER_REVIEW,
            ])->count();

        $validated = RecruitmentCandidate::query()
            ->whereIn('application_status', [
                RecruitmentCandidate::STATUS_VALIDATED,
                RecruitmentCandidate::STATUS_SHORTLISTED,
            ])->count();

        $rejectedOrIncomplete = RecruitmentCandidate::query()
            ->whereIn('application_status', [
                RecruitmentCandidate::STATUS_REJECTED,
                RecruitmentCandidate::STATUS_INCOMPLETE,
                RecruitmentCandidate::STATUS_FLAGGED,
            ])->count();

        $rejected = RecruitmentCandidate::query()
            ->where('application_status', RecruitmentCandidate::STATUS_REJECTED)
            ->count();

        $incomplete = RecruitmentCandidate::query()
            ->where('application_status', RecruitmentCandidate::STATUS_INCOMPLETE)
            ->count();

        $flaggedDuplicates = RecruitmentCandidate::query()
            ->where('is_flagged_duplicate', true)
            ->count();

        $geoNeedsVerification = RecruitmentCandidate::query()
            ->where('geo_verification_needed', true)
            ->count();

        $whatsappPending = WhatsAppMessage::query()
            ->where('processing_status', 'pending_link')
            ->count();

        // Applications classified by geographical zone (assigned zone)
        $zones = RecruitmentZone::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->withCount([
                'assignedCandidates as assigned_count',
                'preferredCandidates as preferred_count',
            ])
            ->get()
            ->map(fn (RecruitmentZone $z) => [
                'id' => $z->id,
                'name' => $z->name,
                'code' => $z->code,
                'color' => $z->color,
                'target_quota' => $z->target_quota,
                'assigned_count' => $z->assigned_count,
                'preferred_count' => $z->preferred_count,
                'is_active' => $z->is_active,
            ])->values()->all();

        $unassignedZoneCount = RecruitmentCandidate::query()
            ->whereNull('assigned_zone_id')
            ->count();

        // Applications received over time (grouped in PHP for MySQL + SQLite parity)
        $startDate = now()->subDays(max(7, $days) - 1)->startOfDay();
        $dateCounts = [];
        for ($i = 0; $i < max(7, $days); $i++) {
            $key = $startDate->copy()->addDays($i)->format('Y-m-d');
            $dateCounts[$key] = 0;
        }

        $recentDates = RecruitmentIntakeApplication::query()
            ->where('created_at', '>=', $startDate)
            ->pluck('created_at');

        if ($recentDates->isEmpty()) {
            $recentDates = RecruitmentCandidate::query()
                ->where('created_at', '>=', $startDate)
                ->pluck('created_at');
        }

        foreach ($recentDates as $dt) {
            $key = Carbon::parse($dt)->format('Y-m-d');
            if (array_key_exists($key, $dateCounts)) {
                $dateCounts[$key]++;
            }
        }

        $timeline = [];
        foreach ($dateCounts as $date => $count) {
            $timeline[] = [
                'date' => $date,
                'label' => Carbon::parse($date)->format('d/m'),
                'count' => $count,
            ];
        }

        // Breakdown by status
        $byStatus = RecruitmentCandidate::query()
            ->select('application_status', DB::raw('COUNT(*) as total'))
            ->groupBy('application_status')
            ->pluck('total', 'application_status')
            ->toArray();

        $statusBreakdown = [];
        foreach (RecruitmentCandidate::STATUS_LABELS as $key => $label) {
            $statusBreakdown[] = [
                'status' => $key,
                'label' => $label,
                'count' => (int) ($byStatus[$key] ?? 0),
            ];
        }

        // Breakdown by department
        $byDepartment = RecruitmentCandidate::query()
            ->selectRaw("COALESCE(department, 'Non précisé') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(12)
            ->get()
            ->map(fn ($r) => ['label' => $r->label, 'count' => (int) $r->total])
            ->all();

        // Breakdown by source
        $bySource = RecruitmentCandidate::query()
            ->selectRaw("COALESCE(source, 'manual') as source, COUNT(*) as total")
            ->groupBy('source')
            ->pluck('total', 'source')
            ->toArray();

        return [
            'kpis' => [
                'total_applications' => $totalApplications,
                'total_candidates' => $totalCandidates,
                'cvs_received' => $cvsReceived,
                'cvs_processed' => $cvsProcessed,
                'cvs_verified' => $cvsVerified,
                'pending_review' => $pendingReview,
                'validated' => $validated,
                'rejected_or_incomplete' => $rejectedOrIncomplete,
                'rejected' => $rejected,
                'incomplete' => $incomplete,
                'flagged_duplicates' => $flaggedDuplicates,
                'geo_needs_verification' => $geoNeedsVerification,
                'whatsapp_pending' => $whatsappPending,
                'unassigned_zone' => $unassignedZoneCount,
            ],
            'by_zone' => $zones,
            'unassigned_zone_count' => $unassignedZoneCount,
            'timeline' => $timeline,
            'by_status' => $statusBreakdown,
            'by_department' => $byDepartment,
            'by_source' => $bySource,
        ];
    }
}
