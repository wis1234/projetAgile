import React, { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { FaMapMarkedAlt, FaPlus } from 'react-icons/fa';

export default function ZonesIndex({ zones = [], communes = [], departments = [], filters: initialFilters = {} }) {
  const [selectedCommunes, setSelectedCommunes] = useState([]);
  const [targetZoneId, setTargetZoneId] = useState('');
  const [search, setSearch] = useState(initialFilters.search || '');
  const [deptFilter, setDeptFilter] = useState(initialFilters.department || '');

  const zoneForm = useForm({
    name: '',
    code: '',
    color: '#2563EB',
    target_quota: 25,
    description: '',
    is_active: true,
  });

  const submitZone = (e) => {
    e.preventDefault();
    zoneForm.post('/recruitment-management/zones', {
      preserveScroll: true,
      onSuccess: () => zoneForm.reset('name', 'code', 'description'),
    });
  };

  const toggleCommune = (id) => {
    setSelectedCommunes((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
  };

  const bulkAssign = () => {
    if (selectedCommunes.length === 0) return;
    router.post(
      '/recruitment-management/zones/assign-communes',
      { commune_ids: selectedCommunes, zone_id: targetZoneId || null },
      { preserveScroll: true, onSuccess: () => setSelectedCommunes([]) }
    );
  };

  const filteredCommunes = communes.filter((c) => {
    if (deptFilter && c.department !== deptFilter) return false;
    if (search) {
      const s = search.toLowerCase();
      return c.name.toLowerCase().includes(s) || c.department.toLowerCase().includes(s);
    }
    return true;
  });

  return (
    <AdminLayout>
      <Head title="Zones de recrutement & Communes du Bénin" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Zones de recrutement & Communes du Bénin"
          subtitle="Configurez librement les zones et rattachez les 77 communes réparties dans les 12 départements du Bénin."
        />

        {/* Zone Cards */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
          {zones.map((z) => (
            <div key={z.id} className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-4 shadow-sm">
              <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2">
                  <span className="w-3.5 h-3.5 rounded-full shrink-0" style={{ backgroundColor: z.color || '#2563EB' }} />
                  <h3 className="font-bold text-sm text-slate-900 dark:text-white">{z.name}</h3>
                </div>
                <span className="text-[11px] font-mono text-slate-400">{z.code}</span>
              </div>
              {z.description && <p className="text-xs text-slate-500 mt-1.5">{z.description}</p>}
              <div className="mt-3 flex flex-wrap gap-3 text-xs text-slate-600 dark:text-slate-300">
                <span><strong>{z.communes_count}</strong> communes</span>
                <span><strong>{z.assigned_candidates_count}</strong> assigné(s)</span>
                <span><strong>{z.preferred_candidates_count}</strong> souhaité(s)</span>
                <span>Quota : <strong>{z.target_quota}</strong></span>
              </div>
            </div>
          ))}
        </div>

        {/* Add Zone Form */}
        <form onSubmit={submitZone} className="mb-6 rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
          <h2 className="text-sm font-bold text-slate-900 dark:text-white mb-3 flex items-center gap-2">
            <FaPlus className="w-3.5 h-3.5 text-blue-600" /> Créer une nouvelle zone de recrutement
          </h2>
          <div className="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            <div className="md:col-span-2">
              <label className="block text-xs font-semibold mb-1">Nom de la zone *</label>
              <input type="text" required value={zoneForm.data.name} onChange={(e) => zoneForm.setData('name', e.target.value)} placeholder="Ex: Zone Spéciale Cotonou" className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Code</label>
              <input type="text" value={zoneForm.data.code} onChange={(e) => zoneForm.setData('code', e.target.value)} placeholder="ZONE-01" className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Quota cible</label>
              <input type="number" min={0} value={zoneForm.data.target_quota} onChange={(e) => zoneForm.setData('target_quota', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
            <button type="submit" disabled={zoneForm.processing} className="rounded-xl bg-[#1e3a8a] hover:bg-blue-800 text-white py-2.5 text-sm font-semibold">
              Ajouter la zone
            </button>
          </div>
        </form>

        {/* Communes Assignment Table */}
        <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
          <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
            <h2 className="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
              <FaMapMarkedAlt className="text-blue-600" /> Communes du Bénin ({filteredCommunes.length})
            </h2>
            <div className="flex flex-wrap gap-2">
              <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Rechercher commune..." className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-xs" />
              <select value={deptFilter} onChange={(e) => setDeptFilter(e.target.value)} className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-xs">
                <option value="">Tous départements</option>
                {departments.map((d) => <option key={d} value={d}>{d}</option>)}
              </select>
            </div>
          </div>

          {selectedCommunes.length > 0 && (
            <div className="mb-3 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
              <span><strong>{selectedCommunes.length}</strong> commune(s) sélectionnée(s)</span>
              <div className="flex items-center gap-2">
                <select value={targetZoneId} onChange={(e) => setTargetZoneId(e.target.value)} className="rounded-lg border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-xs">
                  <option value="">— Retirer de toute zone —</option>
                  {zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
                </select>
                <button type="button" onClick={bulkAssign} className="rounded-lg bg-blue-600 text-white px-3 py-1.5 font-semibold">
                  Appliquer
                </button>
              </div>
            </div>
          )}

          <div className="overflow-x-auto max-h-[520px] overflow-y-auto">
            <table className="min-w-full divide-y divide-slate-200/70 dark:divide-white/10 text-sm">
              <thead className="bg-slate-50/90 dark:bg-slate-900 text-xs uppercase font-semibold text-slate-500 sticky top-0">
                <tr>
                  <th className="px-3 py-2 text-left w-10"></th>
                  <th className="px-3 py-2 text-left">Commune</th>
                  <th className="px-3 py-2 text-left">Département</th>
                  <th className="px-3 py-2 text-left">Zone rattachée</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100 dark:divide-white/5">
                {filteredCommunes.length === 0 && (
                  <tr><td colSpan={4} className="px-3 py-8 text-center text-slate-500 text-xs">Aucune commune chargée. Exécutez `php artisan db:seed --class=BeninGeographySeeder`.</td></tr>
                )}
                {filteredCommunes.map((c) => (
                  <tr key={c.id} className="hover:bg-slate-50/70 dark:hover:bg-white/5">
                    <td className="px-3 py-2">
                      <input type="checkbox" checked={selectedCommunes.includes(c.id)} onChange={() => toggleCommune(c.id)} className="rounded border-slate-300 text-blue-600" />
                    </td>
                    <td className="px-3 py-2 font-medium text-slate-800 dark:text-slate-100">{c.name}</td>
                    <td className="px-3 py-2 text-xs text-slate-500">{c.department}</td>
                    <td className="px-3 py-2 text-xs">
                      {c.zone ? (
                        <span className="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-white font-semibold" style={{ backgroundColor: c.zone.color || '#2563EB' }}>
                          {c.zone.name}
                        </span>
                      ) : <span className="text-slate-400">Non rattachée</span>}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </AdminLayout>
  );
}
