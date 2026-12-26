<?php

namespace App\Http\Controllers\Recruitment;

use App\Http\Controllers\Controller;
use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentDocument;
use App\Models\RecruitmentSetting;
use App\Models\RecruitmentZone;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppWebhookEvent;
use App\Services\ActivityLogger;
use App\Services\Recruitment\RecruitmentStatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentDashboardController extends Controller
{
    public function index(Request $request, RecruitmentStatsService $statsService): Response
    {
        Gate::authorize('manage-recruitment');

        $days = (int) $request->integer('days', 30);
        if (!in_array($days, [7, 14, 30, 60, 90], true)) {
            $days = 30;
        }

        $stats = $statsService->dashboardStats($days);

        $recentCandidates = RecruitmentCandidate::query()
            ->with(['assignedZone:id,name,color', 'preferredZone:id,name', 'cvDocument:id,candidate_id,original_filename,extraction_status,verification_status'])
            ->latest()
            ->limit(8)
            ->get();

        $recentMessages = WhatsAppMessage::query()
            ->with('candidate:id,candidate_code,full_name')
            ->latest('received_at')
            ->limit(5)
            ->get();

        $projectName = RecruitmentSetting::getValue('project_name', 'CKDev — Projet Normes de Genre (Recrutement)');

        return Inertia::render('RecruitmentManagement/Dashboard', [
            'stats' => $stats,
            'days' => $days,
            'projectName' => $projectName,
            'recentCandidates' => $recentCandidates,
            'recentMessages' => $recentMessages,
            'whatsappConfigured' => !empty(config('services.whatsapp.access_token'))
                && !empty(config('services.whatsapp.app_secret'))
                && !empty(config('services.whatsapp.verify_token')),
            'ocrConfigured' => !empty(config('services.recruitment.extraction_url')),
        ]);
    }

    public function settings(): Response
    {
        Gate::authorize('manage-recruitment');

        $settings = [
            'project_name' => RecruitmentSetting::getValue('project_name', 'CKDev — Projet Normes de Genre (Recrutement)'),
            'organization_name' => RecruitmentSetting::getValue('organization_name', 'CKDev / KEMT Center'),
            'campaign_active' => (bool) RecruitmentSetting::getValue('campaign_active', true),
            'auto_extract_documents' => (bool) RecruitmentSetting::getValue('auto_extract_documents', true),
            'require_manual_verification' => (bool) RecruitmentSetting::getValue('require_manual_verification', true),
            'never_auto_reject' => (bool) RecruitmentSetting::getValue('never_auto_reject', true),
            'flag_potential_duplicates' => (bool) RecruitmentSetting::getValue('flag_potential_duplicates', true),
            'max_document_size_kb' => (int) RecruitmentSetting::getValue('max_document_size_kb', 10240),
            'review_sla_hours' => (int) RecruitmentSetting::getValue('review_sla_hours', 48),
        ];

        // Expose ONLY boolean presence flags — NEVER expose secrets to the frontend!
        $envStatus = [
            'whatsapp_enabled' => (bool) config('services.whatsapp.enabled', false),
            'has_app_secret' => !empty(config('services.whatsapp.app_secret')),
            'has_verify_token' => !empty(config('services.whatsapp.verify_token')),
            'has_access_token' => !empty(config('services.whatsapp.access_token')),
            'has_phone_number_id' => !empty(config('services.whatsapp.phone_number_id')),
            'has_business_account_id' => !empty(config('services.whatsapp.business_account_id')),
            'graph_version' => config('services.whatsapp.graph_version', 'v21.0'),
            'signature_required' => (bool) config('services.whatsapp.webhook_signature_required', true),
            'webhook_url' => url('/api/whatsapp/webhook'),
            'ocr_external_configured' => !empty(config('services.recruitment.extraction_url')),
            'ocr_external_url_host' => config('services.recruitment.extraction_url')
                ? parse_url((string) config('services.recruitment.extraction_url'), PHP_URL_HOST)
                : null,
            'ocr_has_token' => !empty(config('services.recruitment.extraction_token')),
            'storage_disk' => config('services.recruitment.storage_disk', 'local'),
        ];

        $stats = [
            'webhook_events_total' => WhatsAppWebhookEvent::query()->count(),
            'webhook_events_failed' => WhatsAppWebhookEvent::query()->where('status', 'failed')->count(),
            'documents_pending_extraction' => RecruitmentDocument::query()->whereIn('extraction_status', ['pending', 'queued'])->count(),
            'zones_active' => RecruitmentZone::query()->where('is_active', true)->count(),
        ];

        return Inertia::render('RecruitmentManagement/Settings/Index', [
            'settings' => $settings,
            'envStatus' => $envStatus,
            'stats' => $stats,
            'canEditSettings' => Gate::allows('admin-recruitment'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        Gate::authorize('admin-recruitment');

        $validated = $request->validate([
            'project_name' => 'required|string|max:180',
            'organization_name' => 'nullable|string|max:180',
            'campaign_active' => 'boolean',
            'auto_extract_documents' => 'boolean',
            'require_manual_verification' => 'boolean',
            'never_auto_reject' => 'boolean',
            'flag_potential_duplicates' => 'boolean',
            'max_document_size_kb' => 'required|integer|min:512|max:25600',
            'review_sla_hours' => 'required|integer|min:1|max:720',
        ]);

        $userId = $request->user()?->id;

        RecruitmentSetting::setValue('project_name', $validated['project_name'], 'string', 'general', null, $userId);
        RecruitmentSetting::setValue('organization_name', $validated['organization_name'] ?? '', 'string', 'general', null, $userId);
        RecruitmentSetting::setValue('campaign_active', $request->boolean('campaign_active'), 'boolean', 'general', null, $userId);
        RecruitmentSetting::setValue('auto_extract_documents', $request->boolean('auto_extract_documents'), 'boolean', 'extraction', null, $userId);
        RecruitmentSetting::setValue('require_manual_verification', $request->boolean('require_manual_verification'), 'boolean', 'extraction', null, $userId);
        RecruitmentSetting::setValue('never_auto_reject', $request->boolean('never_auto_reject'), 'boolean', 'workflow', null, $userId);
        RecruitmentSetting::setValue('flag_potential_duplicates', $request->boolean('flag_potential_duplicates'), 'boolean', 'workflow', null, $userId);
        RecruitmentSetting::setValue('max_document_size_kb', $validated['max_document_size_kb'], 'integer', 'documents', null, $userId);
        RecruitmentSetting::setValue('review_sla_hours', $validated['review_sla_hours'], 'integer', 'workflow', null, $userId);

        try {
            ActivityLogger::log('recruitment_settings_updated', 'Paramètres du module Recrutement mis à jour');
        } catch (\Throwable) {}

        return back()->with('success', 'Paramètres du module de recrutement enregistrés.');
    }
}
