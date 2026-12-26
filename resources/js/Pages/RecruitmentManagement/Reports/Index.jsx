import React, { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { FaFileExcel, FaDownload, FaChartBar } from 'react-icons/fa';

export default function ReportsIndex({
  filters: initialFilters = {},
  previewCount = 0,
  pendingCount = 0,
  zones = [],
  departments = [],
  educationLevels = [],
  statusLabels = {},
}) {
  const [filters, setFilters] = useState({
    zone_id: initialFilters.zone_id || '',
    department: initialFilters.department || '',
    commune: initialFilters.commune || '',
    education_level: initialFilters.education_level || '',
    has_survey_experience: initialFilters.has_survey_experience || 'all',
    experience_min: initialFilters.experience_min || '',
    status: initialFilters.status || '',
    date_from: initialFilters.date_from || '',
    date_to: initialFilters.date_to || '',
  });

  const buildQuery = (extra = {}) => {
    const params = new URLSearchParams();
    Object.entries({ ...filters, ...extra }).forEach(([k, v]) => {
      if (v !== '' && v !== 'all' && v !== null && v !== undefined) {
        params.set(k, String(v));
      }
    });
    return params.toString();
  };

  const refreshPreview = (e) => {
    e.preventDefault();
    const cleaned = {};
    Object.entries(filters).forEach(([k, v]) => {
      if (v !== '' && v !== 'all') cleaned[k] = v;
    });
    router.get('/recruitment-management/reports', cleaned, { preserveState: true, replace: true });
  };

  return (
    <AdminLayout>
      <Head title="Rapports & Exports Excel — Recrutement CKDev" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Rapports & Exports Excel"
          subtitle="Générez des exports Excel (.xlsx) dynamiques filtrés depuis la base MySQL."
        />

        {/* Quick Export Cards */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
          <a
            href={`/recruitment-management/reports/export/candidates?${buildQuery({ mode: 'all' })}`}
            className="rounded-2xl border border-emerald-200 dark:border-emerald-800/60 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm hover:shadow-md transition-all group"
          >
            <FaFileExcel className="w-6 h-6 text-emerald-600 mb-3" />
            <h3 className="font-bold text-sm text-slate-900 dark:text-white group-hover:text-emerald-700">Base complète candidats</h3>
            <p className="text-xs text-slate-500 mt-1">{previewCount} candidat(s) avec filtres actifs</p>
            <span className="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600"><FaDownload /> Télécharger .xlsx</span>
          </a>

          <a
            href="/recruitment-management/reports/export/summary"
            className="rounded-2xl border border-blue-200 dark:border-blue-800/60 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm hover:shadow-md transition-all group"
          >
            <FaChartBar className="w-6 h-6 text-blue-600 mb-3" />
            <h3 className="font-bold text-sm text-slate-900 dark:text-white group-hover:text-blue-700">Statistiques globales</h3>
            <p className="text-xs text-slate-500 mt-1">KPIs, par zone, département et statut</p>
            <span className="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600"><FaDownload /> Télécharger .xlsx</span>
          </a>

          <a
            href={`/recruitment-management/reports/export/candidates?${buildQuery({ mode: 'pending' })}`}
            className="rounded-2xl border border-amber-200 dark:border-amber-800/60 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm hover:shadow-md transition-all group"
          >
            <FaFileExcel className="w-6 h-6 text-amber-600 mb-3" />
            <h3 className="font-bold text-sm text-slate-900 dark:text-white group-hover:text-amber-700">En attente de validation</h3>
            <p className="text-xs text-slate-500 mt-1">{pendingCount} dossier(s) à examiner</p>
            <span className="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600"><FaDownload /> Télécharger .xlsx</span>
          </a>

          <a
            href={`/recruitment-management/reports/export/candidates?${buildQuery({ mode: 'zone' })}`}
            className="rounded-2xl border border-indigo-200 dark:border-indigo-800/60 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm hover:shadow-md transition-all group"
          >
            <FaFileExcel className="w-6 h-6 text-indigo-600 mb-3" />
            <h3 className="font-bold text-sm text-slate-900 dark:text-white group-hover:text-indigo-700">Liste par zone</h3>
            <p className="text-xs text-slate-500 mt-1">Sélectionnez une zone ci-dessous</p>
            <span className="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600"><FaDownload /> Télécharger .xlsx</span>
          </a>
        </div>

        {/* Filter Builder */}
        <form onSubmit={refreshPreview} className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm space-y-4">
          <h2 className="text-base font-bold text-slate-900 dark:text-white">Filtres d’exportation</h2>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div>
              <label className="block text-xs font-semibold mb-1">Zone de recrutement</label>
              <select value={filters.zone_id} onChange={(e) => setFilters({ ...filters, zone_id: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                <option value="">Toutes les zones</option>
                {zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Département</label>
              <select value={filters.department} onChange={(e) => setFilters({ ...filters, department: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                <option value="">Tous</option>
                {departments.map((d) => <option key={d} value={d}>{d}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Commune</label>
              <input type="text" value={filters.commune} onChange={(e) => setFilters({ ...filters, commune: e.target.value })} placeholder="Ex: Cotonou" className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Niveau d’études</label>
              <select value={filters.education_level} onChange={(e) => setFilters({ ...filters, education_level: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                <option value="">Tous</option>
                {educationLevels.map((l) => <option key={l} value={l}>{l}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Expérience enquêtes</label>
              <select value={filters.has_survey_experience} onChange={(e) => setFilters({ ...filters, has_survey_experience: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                <option value="all">Tous</option>
                <option value="true">Avec expérience enquête</option>
                <option value="false">Sans expérience précisée</option>
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Années d’exp. min</label>
              <input type="number" min={0} value={filters.experience_min} onChange={(e) => setFilters({ ...filters, experience_min: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Statut candidature</label>
              <select value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                <option value="">Tous</option>
                {Object.entries(statusLabels).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Date début</label>
              <input type="date" value={filters.date_from} onChange={(e) => setFilters({ ...filters, date_from: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Date fin</label>
              <input type="date" value={filters.date_to} onChange={(e) => setFilters({ ...filters, date_to: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
          </div>

          <div className="flex justify-end gap-3">
            <button type="submit" className="rounded-xl border border-slate-200 dark:border-white/15 px-4 py-2 text-xs font-semibold">
              Mettre à jour l’aperçu ({previewCount})
            </button>
            <a
              href={`/recruitment-management/reports/export/candidates?${buildQuery({ mode: 'all' })}`}
              className="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 text-xs font-semibold"
            >
              <FaFileExcel /> Exporter la sélection
            </a>
          </div>
        </form>
      </div>
    </AdminLayout>
  );
}
