import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { ApplicationStatusBadge, ValidationStatusBadge, ZoneBadge } from '@/Components/Recruitment/StatusBadges';
import { FaSearch, FaFileExcel, FaExclamationTriangle, FaMapMarkerAlt, FaFileAlt, FaWhatsapp, FaCopy, FaEye } from 'react-icons/fa';

export default function CandidatesIndex({
  candidates,
  filters: initialFilters = {},
  zones = [],
  departments = [],
  statusLabels = {},
  validationLabels = {},
  educationLevels = [],
}) {
  const [filters, setFilters] = useState({
    search: initialFilters.search || '',
    zone_id: initialFilters.zone_id || '',
    department: initialFilters.department || '',
    status: initialFilters.status || '',
    validation_status: initialFilters.validation_status || '',
    education_level: initialFilters.education_level || '',
    source: initialFilters.source || '',
    has_survey_experience: initialFilters.has_survey_experience || 'all',
    duplicates_only: Boolean(initialFilters.duplicates_only),
    geo_flagged_only: Boolean(initialFilters.geo_flagged_only),
  });

  const applyFilters = (e) => {
    if (e) e.preventDefault();
    const cleaned = {};
    Object.entries(filters).forEach(([k, v]) => {
      if (v !== '' && v !== false && v !== 'all') cleaned[k] = v;
    });
    router.get('/recruitment-management/candidates', cleaned, { preserveState: true, replace: true });
  };

  const resetFilters = () => {
    const empty = {
      search: '', zone_id: '', department: '', status: '', validation_status: '',
      education_level: '', source: '', has_survey_experience: 'all',
      duplicates_only: false, geo_flagged_only: false,
    };
    setFilters(empty);
    router.get('/recruitment-management/candidates', {}, { preserveState: true, replace: true });
  };

  const exportUrl = () => {
    const params = new URLSearchParams();
    Object.entries(filters).forEach(([k, v]) => {
      if (v !== '' && v !== false && v !== 'all') params.set(k, String(v));
    });
    return `/recruitment-management/reports/export/candidates?${params.toString()}`;
  };

  const rows = candidates?.data || [];

  return (
    <AdminLayout>
      <Head title="Répertoire des candidats — Recrutement CKDev" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Répertoire des candidats"
          subtitle={`${candidates?.total ?? 0} candidat(s) enregistré(s)`}
          actions={
            <a
              href={exportUrl()}
              className="inline-flex items-center gap-2 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 text-sm font-semibold px-3.5 py-2 hover:bg-emerald-100 transition-colors"
            >
              <FaFileExcel className="w-3.5 h-3.5" />
              <span>Exporter Excel</span>
            </a>
          }
        />

        {/* Filters Panel */}
        <form
          onSubmit={applyFilters}
          className="mb-5 rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-4 shadow-sm space-y-3"
        >
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div className="lg:col-span-2 relative">
              <FaSearch className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                value={filters.search}
                onChange={(e) => setFilters({ ...filters, search: e.target.value })}
                placeholder="Nom, ID, téléphone, email, commune..."
                className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500"
              />
            </div>

            <select
              value={filters.zone_id}
              onChange={(e) => setFilters({ ...filters, zone_id: e.target.value })}
              className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
            >
              <option value="">Toutes les zones</option>
              <option value="unassigned">Non assignées</option>
              {zones.map((z) => (
                <option key={z.id} value={z.id}>{z.name}</option>
              ))}
            </select>

            <select
              value={filters.department}
              onChange={(e) => setFilters({ ...filters, department: e.target.value })}
              className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
            >
              <option value="">Tous les départements</option>
              {departments.map((d) => (
                <option key={d} value={d}>{d}</option>
              ))}
            </select>

            <select
              value={filters.status}
              onChange={(e) => setFilters({ ...filters, status: e.target.value })}
              className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
            >
              <option value="">Tous les statuts</option>
              {Object.entries(statusLabels).map(([k, v]) => (
                <option key={k} value={k}>{v}</option>
              ))}
            </select>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-center">
            <select
              value={filters.validation_status}
              onChange={(e) => setFilters({ ...filters, validation_status: e.target.value })}
              className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
            >
              <option value="">Toutes validations</option>
              {Object.entries(validationLabels).map(([k, v]) => (
                <option key={k} value={k}>{v}</option>
              ))}
            </select>

            <select
              value={filters.education_level}
              onChange={(e) => setFilters({ ...filters, education_level: e.target.value })}
              className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
            >
              <option value="">Tous niveaux d’études</option>
              {educationLevels.map((lvl) => (
                <option key={lvl} value={lvl}>{lvl}</option>
              ))}
            </select>

            <select
              value={filters.has_survey_experience}
              onChange={(e) => setFilters({ ...filters, has_survey_experience: e.target.value })}
              className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
            >
              <option value="all">Exp. enquêtes (tous)</option>
              <option value="true">Avec exp. enquêtes</option>
              <option value="false">Sans exp. précisée</option>
            </select>

            <div className="flex flex-wrap items-center gap-3 text-xs text-slate-600 dark:text-slate-300">
              <label className="inline-flex items-center gap-1.5 cursor-pointer">
                <input
                  type="checkbox"
                  checked={filters.duplicates_only}
                  onChange={(e) => setFilters({ ...filters, duplicates_only: e.target.checked })}
                  className="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                />
                <span>Doublons</span>
              </label>
              <label className="inline-flex items-center gap-1.5 cursor-pointer">
                <input
                  type="checkbox"
                  checked={filters.geo_flagged_only}
                  onChange={(e) => setFilters({ ...filters, geo_flagged_only: e.target.checked })}
                  className="rounded border-slate-300 text-rose-600 focus:ring-rose-500"
                />
                <span>Géo à vérifier</span>
              </label>
            </div>

            <div className="flex justify-end gap-2">
              <button
                type="button"
                onClick={resetFilters}
                className="rounded-xl border border-slate-200 dark:border-white/15 px-3 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/10"
              >
                Réinitialiser
              </button>
              <button
                type="submit"
                className="rounded-xl bg-[#1e3a8a] hover:bg-blue-800 px-4 py-2 text-xs font-semibold text-white"
              >
                Filtrer
              </button>
            </div>
          </div>
        </form>

        {/* Table */}
        <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 shadow-sm overflow-hidden">
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-slate-200/70 dark:divide-white/10 text-sm">
              <thead className="bg-slate-50/80 dark:bg-white/5 text-xs uppercase font-semibold text-slate-500 dark:text-slate-400">
                <tr>
                  <th className="px-4 py-3 text-left">Candidat</th>
                  <th className="px-4 py-3 text-left">Localisation</th>
                  <th className="px-4 py-3 text-left">Zone assignée</th>
                  <th className="px-4 py-3 text-left">Études</th>
                  <th className="px-4 py-3 text-left">Docs</th>
                  <th className="px-4 py-3 text-left">Statuts</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 dark:divide-white/5">
                {rows.length === 0 && (
                  <tr>
                    <td colSpan={7} className="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                      Aucun candidat ne correspond à vos critères.
                    </td>
                  </tr>
                )}
                {rows.map((c) => (
                  <tr key={c.id} className="hover:bg-slate-50/70 dark:hover:bg-white/5 transition-colors">
                    <td className="px-4 py-3">
                      <div className="flex items-start gap-2">
                        <div>
                          <Link
                            href={`/recruitment-management/candidates/${c.id}`}
                            className="font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                          >
                            {c.full_name}
                          </Link>
                          <div className="text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center gap-2 mt-0.5">
                            <span className="font-mono">{c.candidate_code}</span>
                            {c.whatsapp_phone && <span>{c.whatsapp_phone}</span>}
                            {c.source === 'whatsapp' && (
                              <span className="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400">
                                <FaWhatsapp className="w-3 h-3" /> WA
                              </span>
                            )}
                          </div>
                          <div className="flex flex-wrap gap-1.5 mt-1">
                            {c.is_flagged_duplicate && (
                              <span className="inline-flex items-center gap-1 rounded bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-200 px-1.5 py-0.5 text-[10px] font-semibold">
                                <FaCopy className="w-2.5 h-2.5" /> Doublon potentiel
                              </span>
                            )}
                            {c.geo_verification_needed && (
                              <span className="inline-flex items-center gap-1 rounded bg-rose-100 dark:bg-rose-900/40 text-rose-800 dark:text-rose-200 px-1.5 py-0.5 text-[10px] font-semibold">
                                <FaMapMarkerAlt className="w-2.5 h-2.5" /> Géo à vérifier
                              </span>
                            )}
                          </div>
                        </div>
                      </div>
                    </td>
                    <td className="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                      <div className="font-medium">{c.commune_residence || '—'}</div>
                      <div className="text-slate-400">{c.department || '—'}</div>
                    </td>
                    <td className="px-4 py-3">
                      <ZoneBadge zone={c.assigned_zone} />
                      {c.preferred_zone && (
                        <div className="text-[11px] text-slate-400 mt-1">Souhait : {c.preferred_zone.name}</div>
                      )}
                    </td>
                    <td className="px-4 py-3 text-xs text-slate-700 dark:text-slate-300">
                      <div>{c.education_level || '—'}</div>
                      <div className="text-slate-400 truncate max-w-[160px]">{c.field_of_study || ''}</div>
                    </td>
                    <td className="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                      <div className="inline-flex items-center gap-1">
                        <FaFileAlt className={c.cv_document ? 'text-emerald-600' : 'text-slate-300'} />
                        <span>{c.documents_count || 0}</span>
                      </div>
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex flex-col items-start gap-1">
                        <ApplicationStatusBadge status={c.application_status} />
                        <ValidationStatusBadge status={c.validation_status} />
                      </div>
                    </td>
                    <td className="px-4 py-3 text-right">
                      <Link
                        href={`/recruitment-management/candidates/${c.id}`}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-white/15 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-blue-50 dark:hover:bg-white/10 hover:text-blue-700"
                      >
                        <FaEye className="w-3 h-3" />
                        <span>Profil</span>
                      </Link>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          {candidates?.links?.length > 3 && (
            <div className="px-4 py-3 border-t border-slate-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs">
              <span className="text-slate-500">
                Affichage {candidates.from}–{candidates.to} sur {candidates.total}
              </span>
              <div className="flex flex-wrap gap-1">
                {candidates.links.map((link, idx) => (
                  <button
                    key={idx}
                    type="button"
                    disabled={!link.url}
                    onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                    className={`rounded-lg px-2.5 py-1 border ${
                      link.active
                        ? 'bg-[#1e3a8a] text-white border-[#1e3a8a]'
                        : link.url
                          ? 'bg-white dark:bg-white/5 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-white/10 hover:bg-slate-100'
                          : 'bg-slate-50 dark:bg-white/5 text-slate-300 border-slate-100 cursor-not-allowed'
                    }`}
                    dangerouslySetInnerHTML={{ __html: link.label }}
                  />
                ))}
              </div>
            </div>
          )}
        </div>
      </div>
    </AdminLayout>
  );
}
