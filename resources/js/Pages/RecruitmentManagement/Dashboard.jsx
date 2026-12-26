import React, { useMemo } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { ApplicationStatusBadge, ValidationStatusBadge, ZoneBadge } from '@/Components/Recruitment/StatusBadges';
import { Line, Bar } from 'react-chartjs-2';
import {
  Chart,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  BarElement,
  Title,
  Tooltip,
  Legend,
  Filler,
} from 'chart.js';
import {
  FaFileAlt,
  FaUsers,
  FaInbox,
  FaCheckCircle,
  FaClock,
  FaExclamationTriangle,
  FaWhatsapp,
  FaRobot,
  FaCopy,
  FaMapMarkerAlt,
  FaArrowRight,
  FaFileExcel,
} from 'react-icons/fa';

Chart.register(CategoryScale, LinearScale, PointElement, LineElement, BarElement, Title, Tooltip, Legend, Filler);

function KpiCard({ label, value, icon: Icon, color = 'blue', sub }) {
  const palette = {
    blue: 'bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-300',
    indigo: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300',
    cyan: 'bg-cyan-50 text-cyan-600 dark:bg-cyan-900/30 dark:text-cyan-300',
    emerald: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-300',
    amber: 'bg-amber-50 text-amber-600 dark:bg-amber-900/30 dark:text-amber-300',
    rose: 'bg-rose-50 text-rose-600 dark:bg-rose-900/30 dark:text-rose-300',
    slate: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
  };

  return (
    <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-4 shadow-sm hover:shadow-md transition-shadow">
      <div className="flex items-start justify-between gap-3">
        <div>
          <p className="text-xs font-medium text-slate-500 dark:text-slate-400">{label}</p>
          <p className="mt-1.5 text-2xl font-bold text-slate-900 dark:text-white tabular-nums">{value ?? 0}</p>
          {sub && <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">{sub}</p>}
        </div>
        <div className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${palette[color] || palette.blue}`}>
          <Icon className="w-4 h-4" />
        </div>
      </div>
    </div>
  );
}

export default function Dashboard({ stats, days, projectName, recentCandidates = [], recentMessages = [], whatsappConfigured, ocrConfigured }) {
  const kpis = stats?.kpis || {};
  const byZone = stats?.by_zone || [];
  const timeline = stats?.timeline || [];

  const lineData = useMemo(() => ({
    labels: timeline.map((t) => t.label),
    datasets: [
      {
        label: 'Candidatures reçues',
        data: timeline.map((t) => t.count),
        borderColor: '#2563EB',
        backgroundColor: 'rgba(37, 99, 235, 0.14)',
        fill: true,
        tension: 0.35,
        pointRadius: 3,
        pointHoverRadius: 5,
      },
    ],
  }), [timeline]);

  const zoneData = useMemo(() => ({
    labels: [
      ...byZone.map((z) => z.name.replace(/^Zone\s+/i, '').slice(0, 26)),
      ...(stats?.unassigned_zone_count > 0 ? ['Non assignées'] : []),
    ],
    datasets: [
      {
        label: 'Candidats assignés',
        data: [
          ...byZone.map((z) => z.assigned_count),
          ...(stats?.unassigned_zone_count > 0 ? [stats.unassigned_zone_count] : []),
        ],
        backgroundColor: [
          ...byZone.map((z) => z.color || '#2563EB'),
          ...(stats?.unassigned_zone_count > 0 ? ['#94A3B8'] : []),
        ],
        borderRadius: 8,
      },
    ],
  }), [byZone, stats?.unassigned_zone_count]);

  const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { precision: 0 } },
      x: { grid: { display: false } },
    },
  };

  return (
    <AdminLayout>
      <Head title="Tableau de bord — Recrutement CKDev" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Tableau de bord du recrutement"
          subtitle={projectName}
          actions={
            <Link
              href="/recruitment-management/reports"
              className="inline-flex items-center gap-2 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-700 dark:text-emerald-300 text-sm font-semibold px-3.5 py-2 hover:bg-emerald-100 transition-colors"
            >
              <FaFileExcel className="w-3.5 h-3.5" />
              <span>Exports Excel</span>
            </Link>
          }
        />

        {/* Integration status pills */}
        <div className="mb-5 flex flex-wrap gap-2">
          <Link
            href="/recruitment-management/settings"
            className={`inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold border ${
              whatsappConfigured
                ? 'bg-emerald-50 border-emerald-200 text-emerald-700 dark:bg-emerald-900/20 dark:border-emerald-800 dark:text-emerald-300'
                : 'bg-amber-50 border-amber-200 text-amber-700 dark:bg-amber-900/20 dark:border-amber-800 dark:text-amber-300'
            }`}
          >
            <FaWhatsapp className="w-3.5 h-3.5" />
            <span>{whatsappConfigured ? 'WhatsApp Cloud API configurée' : 'WhatsApp Cloud API en attente de configuration'}</span>
          </Link>
          <Link
            href="/recruitment-management/settings"
            className={`inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold border ${
              ocrConfigured
                ? 'bg-blue-50 border-blue-200 text-blue-700 dark:bg-blue-900/20 dark:border-blue-800 dark:text-blue-300'
                : 'bg-slate-100 border-slate-200 text-slate-600 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-300'
            }`}
          >
            <FaRobot className="w-3.5 h-3.5" />
            <span>{ocrConfigured ? 'Service OCR / Python connecté' : 'Extraction locale active (OCR externe prêt)'}</span>
          </Link>
        </div>

        {/* Primary KPI Grid */}
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
          <KpiCard label="Candidatures reçues" value={kpis.total_applications} icon={FaInbox} color="blue" />
          <KpiCard label="Candidats enregistrés" value={kpis.total_candidates} icon={FaUsers} color="indigo" />
          <KpiCard
            label="CV reçus"
            value={kpis.cvs_received}
            icon={FaFileAlt}
            color="cyan"
            sub={`${kpis.cvs_processed || 0} traité(s) · ${kpis.cvs_verified || 0} vérifié(s)`}
          />
          <KpiCard label="En attente de revue" value={kpis.pending_review} icon={FaClock} color="amber" />
        </div>

        <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
          <KpiCard label="Candidatures validées" value={kpis.validated} icon={FaCheckCircle} color="emerald" />
          <KpiCard
            label="Rejetées / incomplètes"
            value={kpis.rejected_or_incomplete}
            icon={FaExclamationTriangle}
            color="rose"
            sub={`${kpis.incomplete || 0} incomplètes · ${kpis.rejected || 0} rejetées`}
          />
          <KpiCard label="Doublons potentiels" value={kpis.flagged_duplicates} icon={FaCopy} color="amber" />
          <KpiCard label="Vérification géo requise" value={kpis.geo_needs_verification} icon={FaMapMarkerAlt} color="slate" />
        </div>

        {/* Charts Row */}
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
          <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <div className="flex items-center justify-between gap-2 mb-4">
              <h2 className="text-base font-bold text-slate-900 dark:text-white">Candidatures reçues dans le temps</h2>
              <div className="flex gap-1">
                {[7, 14, 30, 60].map((d) => (
                  <button
                    key={d}
                    type="button"
                    onClick={() => router.get('/recruitment-management', { days: d }, { preserveState: true, preserveScroll: true })}
                    className={`rounded-lg px-2.5 py-1 text-xs font-semibold transition-colors ${
                      days === d
                        ? 'bg-blue-600 text-white'
                        : 'bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300 hover:bg-slate-200'
                    }`}
                  >
                    {d}j
                  </button>
                ))}
              </div>
            </div>
            <div className="h-64">
              <Line data={lineData} options={chartOptions} />
            </div>
          </div>

          <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <div className="flex items-center justify-between gap-2 mb-4">
              <h2 className="text-base font-bold text-slate-900 dark:text-white">Répartition par zone géographique</h2>
              <Link href="/recruitment-management/zones" className="text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                Configurer les zones
              </Link>
            </div>
            <div className="h-64">
              {byZone.length > 0 || (stats?.unassigned_zone_count || 0) > 0 ? (
                <Bar data={zoneData} options={chartOptions} />
              ) : (
                <div className="h-full flex items-center justify-center text-sm text-slate-500">
                  Aucune donnée géographique enregistrée pour le moment.
                </div>
              )}
            </div>
          </div>
        </div>

        {/* Zones Progress & Recent Candidates */}
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Zone Quotas */}
          <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <h2 className="text-base font-bold text-slate-900 dark:text-white mb-4">Zones & quotas</h2>
            <div className="space-y-3.5">
              {byZone.length === 0 && (
                <p className="text-sm text-slate-500">Aucune zone configurée. Lancez le seeder Bénin ou créez des zones.</p>
              )}
              {byZone.map((zone) => {
                const pct = zone.target_quota > 0 ? Math.min(100, Math.round((zone.assigned_count / zone.target_quota) * 100)) : 0;
                return (
                  <div key={zone.id}>
                    <div className="flex items-center justify-between text-xs font-medium mb-1">
                      <span className="text-slate-700 dark:text-slate-200 truncate">{zone.name}</span>
                      <span className="text-slate-500 dark:text-slate-400 tabular-nums">
                        {zone.assigned_count}{zone.target_quota > 0 ? ` / ${zone.target_quota}` : ''}
                      </span>
                    </div>
                    <div className="h-2 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                      <div
                        className="h-full rounded-full transition-all"
                        style={{ width: `${zone.target_quota > 0 ? pct : (zone.assigned_count > 0 ? 100 : 0)}%`, backgroundColor: zone.color || '#2563EB' }}
                      />
                    </div>
                  </div>
                );
              })}
            </div>
          </div>

          {/* Recent Candidates */}
          <div className="lg:col-span-2 rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-base font-bold text-slate-900 dark:text-white">Derniers candidats enregistrés</h2>
              <Link
                href="/recruitment-management/candidates"
                className="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline"
              >
                <span>Tout voir</span>
                <FaArrowRight className="w-3 h-3" />
              </Link>
            </div>

            {recentCandidates.length === 0 ? (
              <div className="py-10 text-center">
                <p className="text-sm text-slate-500 dark:text-slate-400">Aucun candidat enregistré pour le moment.</p>
                <Link
                  href="/recruitment-management/candidates/create"
                  className="mt-3 inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2"
                >
                  Enregistrer un premier candidat
                </Link>
              </div>
            ) : (
              <div className="overflow-x-auto">
                <table className="min-w-full text-sm">
                  <thead>
                    <tr className="text-left text-xs font-semibold uppercase text-slate-400 border-b border-slate-100 dark:border-white/10">
                      <th className="pb-2 pr-3">Candidat</th>
                      <th className="pb-2 pr-3">Commune</th>
                      <th className="pb-2 pr-3">Zone assignée</th>
                      <th className="pb-2 pr-3">Statut</th>
                      <th className="pb-2">Validation</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100 dark:divide-white/5">
                    {recentCandidates.map((c) => (
                      <tr key={c.id} className="hover:bg-slate-50/70 dark:hover:bg-white/5">
                        <td className="py-2.5 pr-3">
                          <Link href={`/recruitment-management/candidates/${c.id}`} className="font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                            {c.full_name}
                          </Link>
                          <div className="text-xs text-slate-400">{c.candidate_code} · {c.whatsapp_phone || '—'}</div>
                        </td>
                        <td className="py-2.5 pr-3 text-slate-600 dark:text-slate-300">{c.commune_residence || '—'}</td>
                        <td className="py-2.5 pr-3"><ZoneBadge zone={c.assigned_zone} /></td>
                        <td className="py-2.5 pr-3"><ApplicationStatusBadge status={c.application_status} /></td>
                        <td className="py-2.5"><ValidationStatusBadge status={c.validation_status} /></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </div>
      </div>
    </AdminLayout>
  );
}
