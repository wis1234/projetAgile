import React from 'react';
import { Head, useForm } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { FaCheckCircle, FaExclamationCircle, FaSave, FaWhatsapp, FaRobot, FaCopy } from 'react-icons/fa';

function StatusRow({ label, ok, detail }) {
  return (
    <div className="flex items-center justify-between py-2 border-b border-slate-100 dark:border-white/5 last:border-0 text-xs">
      <div>
        <div className="font-semibold text-slate-800 dark:text-slate-100">{label}</div>
        {detail && <div className="text-slate-400">{detail}</div>}
      </div>
      {ok ? (
        <span className="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold">
          <FaCheckCircle /> Configuré
        </span>
      ) : (
        <span className="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400 font-semibold">
          <FaExclamationCircle /> Non défini
        </span>
      )}
    </div>
  );
}

export default function SettingsIndex({ settings, envStatus = {}, stats = {}, canEditSettings = false }) {
  const { data, setData, put, processing } = useForm({
    project_name: settings.project_name || '',
    organization_name: settings.organization_name || '',
    campaign_active: Boolean(settings.campaign_active),
    auto_extract_documents: Boolean(settings.auto_extract_documents),
    require_manual_verification: Boolean(settings.require_manual_verification),
    never_auto_reject: Boolean(settings.never_auto_reject),
    flag_potential_duplicates: Boolean(settings.flag_potential_duplicates),
    max_document_size_kb: settings.max_document_size_kb || 10240,
    review_sla_hours: settings.review_sla_hours || 48,
  });

  const submit = (e) => {
    e.preventDefault();
    put('/recruitment-management/settings', { preserveScroll: true });
  };

  const copyWebhook = () => {
    if (navigator.clipboard && envStatus.webhook_url) {
      navigator.clipboard.writeText(envStatus.webhook_url).catch(() => {});
    }
  };

  return (
    <AdminLayout>
      <Head title="Paramètres — Recrutement CKDev" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Paramètres du module de recrutement"
          subtitle="Les secrets (tokens Meta, app secret, clé OCR) sont lus exclusivement depuis les variables d’environnement (.env)."
        />

        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
          {/* Operational settings */}
          <form onSubmit={submit} className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm space-y-4">
            <h2 className="text-base font-bold text-slate-900 dark:text-white">Paramètres généraux</h2>

            <div>
              <label className="block text-xs font-semibold mb-1">Nom du projet</label>
              <input type="text" disabled={!canEditSettings} value={data.project_name} onChange={(e) => setData('project_name', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm disabled:opacity-60" />
            </div>

            <div>
              <label className="block text-xs font-semibold mb-1">Organisation</label>
              <input type="text" disabled={!canEditSettings} value={data.organization_name} onChange={(e) => setData('organization_name', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm disabled:opacity-60" />
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-xs font-semibold mb-1">Taille max fichier (Ko)</label>
                <input type="number" min={512} max={25600} disabled={!canEditSettings} value={data.max_document_size_kb} onChange={(e) => setData('max_document_size_kb', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm disabled:opacity-60" />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Délai cible revue (h)</label>
                <input type="number" min={1} max={720} disabled={!canEditSettings} value={data.review_sla_hours} onChange={(e) => setData('review_sla_hours', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm disabled:opacity-60" />
              </div>
            </div>

            <div className="space-y-2.5 pt-2 text-sm">
              {[
                ['campaign_active', 'Campagne de recrutement ouverte'],
                ['auto_extract_documents', 'Extraction automatique des CV déposés'],
                ['require_manual_verification', 'Vérification manuelle obligatoire des champs extraits'],
                ['never_auto_reject', 'Interdire tout rejet automatique des candidats'],
                ['flag_potential_duplicates', 'Détecter et signaler les doublons potentiels'],
              ].map(([key, label]) => (
                <label key={key} className="flex items-center gap-2.5 cursor-pointer">
                  <input
                    type="checkbox"
                    disabled={!canEditSettings}
                    checked={Boolean(data[key])}
                    onChange={(e) => setData(key, e.target.checked)}
                    className="rounded border-slate-300 text-blue-600"
                  />
                  <span className="text-xs text-slate-700 dark:text-slate-200">{label}</span>
                </label>
              ))}
            </div>

            {canEditSettings ? (
              <button type="submit" disabled={processing} className="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 text-sm font-semibold">
                <FaSave className="w-3.5 h-3.5" /> Enregistrer
              </button>
            ) : (
              <p className="text-xs text-slate-400">Seuls les administrateurs peuvent modifier ces paramètres.</p>
            )}
          </form>

          {/* Environment checklist (booleans only, zero secrets!) */}
          <div className="space-y-6">
            <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
              <h2 className="text-base font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                <FaWhatsapp className="text-emerald-600" /> Meta WhatsApp Cloud API (.env)
              </h2>

              <div className="mb-3 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200/70 dark:border-white/10 p-3 flex items-center justify-between gap-2">
                <div className="min-w-0">
                  <div className="text-[11px] font-semibold uppercase text-slate-400">URL Webhook proposée</div>
                  <code className="text-xs font-mono text-slate-800 dark:text-slate-100 break-all">{envStatus.webhook_url}</code>
                </div>
                <button type="button" onClick={copyWebhook} className="shrink-0 rounded-lg border border-slate-200 dark:border-white/15 px-2.5 py-1.5 text-xs font-semibold inline-flex items-center gap-1 hover:bg-white">
                  <FaCopy className="w-3 h-3" /> Copier
                </button>
              </div>

              <StatusRow label="WHATSAPP_APP_SECRET" ok={envStatus.has_app_secret} detail="Validation HMAC-SHA256 (X-Hub-Signature-256)" />
              <StatusRow label="WHATSAPP_VERIFY_TOKEN" ok={envStatus.has_verify_token} detail="Vérification GET hub.verify_token" />
              <StatusRow label="WHATSAPP_ACCESS_TOKEN" ok={envStatus.has_access_token} detail="Téléchargement des CV & médias Meta" />
              <StatusRow label="WHATSAPP_PHONE_NUMBER_ID" ok={envStatus.has_phone_number_id} detail={`Graph API ${envStatus.graph_version || 'v21.0'}`} />
              <StatusRow label="WHATSAPP_BUSINESS_ACCOUNT_ID" ok={envStatus.has_business_account_id} detail="Identifiant compte WhatsApp Business" />

              <div className="mt-3 pt-3 border-t border-slate-100 dark:border-white/10 text-xs text-slate-500 flex justify-between">
                <span>Événements webhook enregistrés : <strong>{stats.webhook_events_total ?? 0}</strong></span>
                <span>En échec : <strong>{stats.webhook_events_failed ?? 0}</strong></span>
              </div>
            </section>

            <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
              <h2 className="text-base font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
                <FaRobot className="text-blue-600" /> Extraction CV / OCR Python (.env)
              </h2>
              <StatusRow
                label="RECRUITMENT_EXTRACTION_URL"
                ok={envStatus.ocr_external_configured}
                detail={envStatus.ocr_external_url_host ? `Hôte : ${envStatus.ocr_external_url_host}` : 'Fallback local actif (DOCX / PDF texte)'}
              />
              <StatusRow label="RECRUITMENT_EXTRACTION_TOKEN" ok={envStatus.ocr_has_token} detail="Jeton Bearer optionnel pour le microservice OCR" />
              <div className="mt-3 text-xs text-slate-500">
                Disque de stockage privé : <code className="font-mono">{envStatus.storage_disk}</code>
              </div>
            </section>
          </div>
        </div>
      </div>
    </AdminLayout>
  );
}
