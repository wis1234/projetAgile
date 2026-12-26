import React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { ApplicationStatusBadge, ValidationStatusBadge, ZoneBadge } from '@/Components/Recruitment/StatusBadges';
import { FaCheck, FaFlag, FaEye, FaCopy, FaMapMarkerAlt } from 'react-icons/fa';

const TABS = [
  { key: 'pending', label: 'À examiner' },
  { key: 'geo_flagged', label: 'Géo à vérifier' },
  { key: 'duplicates', label: 'Doublons potentiels' },
  { key: 'flagged', label: 'Signalées / Incomplètes' },
  { key: 'validated', label: 'Validées' },
  { key: 'rejected', label: 'Rejetées' },
];

export default function ReviewsIndex({ candidates, counts = {}, tab = 'pending', filters = {}, zones = [] }) {
  const rows = candidates?.data || [];

  const switchTab = (key) => {
    router.get('/recruitment-management/reviews', { tab: key, zone_id: filters.zone_id || undefined }, { preserveState: true, replace: true });
  };

  const quickDecision = (candidateId, applicationStatus, validationStatus) => {
    router.post(
      `/recruitment-management/candidates/${candidateId}/review`,
      { application_status: applicationStatus, validation_status: validationStatus },
      { preserveScroll: true }
    );
  };

  return (
    <AdminLayout>
      <Head title="Revue des candidatures — Recrutement CKDev" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Revue & validation des candidatures"
          subtitle="Aucun rejet automatique : chaque candidature est validée ou signalée manuellement par l’équipe."
        />

        {/* Tabs */}
        <div className="mb-5 flex flex-wrap gap-2">
          {TABS.map((t) => {
            const active = tab === t.key;
            return (
              <button
                key={t.key}
                type="button"
                onClick={() => switchTab(t.key)}
                className={`inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold border transition-colors ${
                  active
                    ? 'bg-blue-600 text-white border-blue-600'
                    : 'bg-white dark:bg-white/5 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/10 hover:bg-slate-50'
                }`}
              >
                <span>{t.label}</span>
                <span className={`rounded-full px-1.5 py-0.5 text-[11px] ${active ? 'bg-white/25 text-white' : 'bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300'}`}>
                  {counts[t.key] ?? 0}
                </span>
              </button>
            );
          })}
        </div>

        {/* Review Cards */}
        <div className="space-y-3">
          {rows.length === 0 && (
            <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-10 text-center text-sm text-slate-500">
              Aucune candidature dans cet onglet.
            </div>
          )}

          {rows.map((c) => (
            <div
              key={c.id}
              className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4"
            >
              <div className="space-y-1.5">
                <div className="flex flex-wrap items-center gap-2">
                  <Link href={`/recruitment-management/candidates/${c.id}`} className="text-base font-bold text-blue-600 dark:text-blue-400 hover:underline">
                    {c.full_name}
                  </Link>
                  <span className="font-mono text-xs text-slate-400">{c.candidate_code}</span>
                  <ApplicationStatusBadge status={c.application_status} />
                  <ValidationStatusBadge status={c.validation_status} />
                </div>

                <div className="text-xs text-slate-600 dark:text-slate-300 flex flex-wrap items-center gap-3">
                  <span>{c.whatsapp_phone || 'Sans téléphone'}</span>
                  <span>· {c.commune_residence || 'Commune non précisée'}{c.department ? ` (${c.department})` : ''}</span>
                  <span>· {c.education_level || 'Niveau non précisé'}</span>
                  <span>· {c.documents_count || 0} doc(s)</span>
                </div>

                <div className="flex flex-wrap items-center gap-2 pt-0.5">
                  <ZoneBadge zone={c.assigned_zone} />
                  {c.is_flagged_duplicate && (
                    <span className="inline-flex items-center gap-1 rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-[11px] font-semibold">
                      <FaCopy className="w-2.5 h-2.5" /> {c.duplicate_reason || 'Doublon potentiel'}
                    </span>
                  )}
                  {c.geo_verification_needed && (
                    <span className="inline-flex items-center gap-1 rounded-full bg-rose-100 text-rose-800 px-2.5 py-0.5 text-[11px] font-semibold">
                      <FaMapMarkerAlt className="w-2.5 h-2.5" /> Localisation à vérifier
                    </span>
                  )}
                </div>
              </div>

              <div className="flex flex-wrap items-center gap-2 shrink-0">
                <Link
                  href={`/recruitment-management/candidates/${c.id}`}
                  className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-white/15 px-3 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50"
                >
                  <FaEye className="w-3 h-3" /> Examiner
                </Link>
                <button
                  type="button"
                  onClick={() => quickDecision(c.id, 'validated', 'verified')}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 text-xs font-semibold"
                >
                  <FaCheck className="w-3 h-3" /> Valider
                </button>
                <button
                  type="button"
                  onClick={() => quickDecision(c.id, 'flagged', 'needs_verification')}
                  className="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white px-3 py-2 text-xs font-semibold"
                >
                  <FaFlag className="w-3 h-3" /> Signaler
                </button>
              </div>
            </div>
          ))}
        </div>
      </div>
    </AdminLayout>
  );
}
