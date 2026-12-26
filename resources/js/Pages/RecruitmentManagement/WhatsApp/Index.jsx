import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { FaWhatsapp, FaLink, FaUserPlus, FaSync, FaPaperclip, FaTimes } from 'react-icons/fa';

export default function WhatsAppIndex({
  messages,
  summary = {},
  filters: initialFilters = {},
  candidates = [],
  webhookUrl,
  whatsappConfigured = false,
}) {
  const [search, setSearch] = useState(initialFilters.search || '');
  const [unlinkedOnly, setUnlinkedOnly] = useState(Boolean(initialFilters.unlinked_only));
  const [linkModalMsg, setLinkModalMsg] = useState(null);
  const [selectedCandidateId, setSelectedCandidateId] = useState('');

  const rows = messages?.data || [];

  const submitFilters = (e) => {
    e.preventDefault();
    router.get(
      '/recruitment-management/whatsapp',
      { search: search || undefined, unlinked_only: unlinkedOnly ? 1 : undefined },
      { preserveState: true, replace: true }
    );
  };

  const confirmLink = (e) => {
    e.preventDefault();
    if (!linkModalMsg || !selectedCandidateId) return;
    router.post(
      `/recruitment-management/whatsapp/${linkModalMsg.id}/link`,
      { candidate_id: selectedCandidateId },
      { preserveScroll: true, onSuccess: () => { setLinkModalMsg(null); setSelectedCandidateId(''); } }
    );
  };

  return (
    <AdminLayout>
      <Head title="Messages WhatsApp — Recrutement CKDev" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Messages WhatsApp entrants"
          subtitle="Conservation intégrale des messages et pièces jointes reçus via Meta WhatsApp Cloud API."
        />

        {/* Webhook status banner */}
        <div className={`mb-5 rounded-2xl border p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 ${
          whatsappConfigured
            ? 'border-emerald-200 bg-emerald-50/80 dark:border-emerald-800 dark:bg-emerald-900/20'
            : 'border-amber-200 bg-amber-50/80 dark:border-amber-800 dark:bg-amber-900/20'
        }`}>
          <div className="flex items-start gap-3">
            <FaWhatsapp className={`w-5 h-5 mt-0.5 ${whatsappConfigured ? 'text-emerald-600' : 'text-amber-600'}`} />
            <div className="text-xs">
              <p className="font-bold text-slate-900 dark:text-white">
                {whatsappConfigured ? 'Intégration Meta WhatsApp Cloud API prête' : 'Numéro WhatsApp non encore connecté (variables .env en attente)'}
              </p>
              <p className="text-slate-600 dark:text-slate-300 mt-0.5">
                Webhook : <code className="font-mono bg-white/70 dark:bg-black/30 px-1.5 py-0.5 rounded">{webhookUrl}</code>
              </p>
            </div>
          </div>
          <Link href="/recruitment-management/settings" className="text-xs font-semibold text-blue-700 dark:text-blue-300 hover:underline whitespace-nowrap">
            Voir la configuration →
          </Link>
        </div>

        {/* Summary */}
        <div className="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
          {[
            ['Total messages', summary.total],
            ['Non associés', summary.unlinked],
            ['Avec pièce jointe', summary.with_media],
            ['Médias en attente de token', summary.awaiting_token],
          ].map(([label, val]) => (
            <div key={label} className="rounded-xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 px-4 py-3">
              <div className="text-xs text-slate-500">{label}</div>
              <div className="text-xl font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">{val ?? 0}</div>
            </div>
          ))}
        </div>

        {/* Filters */}
        <form onSubmit={submitFilters} className="mb-4 flex flex-wrap items-center gap-3">
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Téléphone, nom, contenu ou fichier..."
            className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm flex-1 min-w-[220px]"
          />
          <label className="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
            <input type="checkbox" checked={unlinkedOnly} onChange={(e) => setUnlinkedOnly(e.target.checked)} className="rounded border-slate-300 text-blue-600" />
            <span>Non associés uniquement</span>
          </label>
          <button type="submit" className="rounded-xl bg-[#1e3a8a] text-white px-4 py-2 text-xs font-semibold">Filtrer</button>
        </form>

        {/* Messages Table */}
        <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 overflow-x-auto shadow-sm">
          <table className="min-w-full divide-y divide-slate-200/70 dark:divide-white/10 text-sm">
            <thead className="bg-slate-50/80 dark:bg-white/5 text-xs uppercase font-semibold text-slate-500">
              <tr>
                <th className="px-4 py-3 text-left">Expéditeur</th>
                <th className="px-4 py-3 text-left">Message & pièce jointe</th>
                <th className="px-4 py-3 text-left">Reçu le</th>
                <th className="px-4 py-3 text-left">Statut</th>
                <th className="px-4 py-3 text-left">Candidat associé</th>
                <th className="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 dark:divide-white/5">
              {rows.length === 0 && (
                <tr><td colSpan={6} className="px-4 py-12 text-center text-slate-500">Aucun message WhatsApp reçu pour le moment.</td></tr>
              )}
              {rows.map((m) => (
                <tr key={m.id} className="hover:bg-slate-50/70 dark:hover:bg-white/5 align-top">
                  <td className="px-4 py-3 text-xs">
                    <div className="font-semibold text-slate-900 dark:text-white">{m.sender_name || 'Inconnu'}</div>
                    <div className="font-mono text-slate-500">{m.sender_phone}</div>
                  </td>
                  <td className="px-4 py-3 max-w-md">
                    <p className="text-xs text-slate-700 dark:text-slate-200 whitespace-pre-line">{m.body || <em className="text-slate-400">({m.message_type})</em>}</p>
                    {m.media_filename && (
                      <div className="mt-1 inline-flex items-center gap-1.5 rounded-lg bg-slate-100 dark:bg-white/10 px-2 py-0.5 text-[11px] font-medium">
                        <FaPaperclip className="w-3 h-3 text-slate-500" />
                        <span>{m.media_filename}</span>
                        {m.media_download_status && <span className="text-slate-400">({m.media_download_status})</span>}
                      </div>
                    )}
                  </td>
                  <td className="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                    {m.received_at ? new Date(m.received_at).toLocaleString('fr-FR') : '—'}
                  </td>
                  <td className="px-4 py-3 text-xs">
                    <span className={`rounded-full px-2 py-0.5 font-semibold ${
                      m.processing_status === 'processed'
                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200'
                        : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200'
                    }`}>
                      {m.processing_status}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-xs">
                    {m.candidate ? (
                      <Link href={`/recruitment-management/candidates/${m.candidate.id}`} className="font-semibold text-blue-600 hover:underline">
                        {m.candidate.candidate_code} — {m.candidate.full_name}
                      </Link>
                    ) : <span className="text-slate-400">Non associé</span>}
                  </td>
                  <td className="px-4 py-3 text-right whitespace-nowrap">
                    <div className="inline-flex items-center gap-1.5">
                      {m.media_id && !m.document_id && (
                        <button
                          type="button"
                          onClick={() => router.post(`/recruitment-management/whatsapp/${m.id}/retry-media`, {}, { preserveScroll: true })}
                          className="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100"
                          title="Télécharger média"
                        >
                          <FaSync className="w-3 h-3" />
                        </button>
                      )}
                      {!m.candidate_id && (
                        <>
                          <button
                            type="button"
                            onClick={() => setLinkModalMsg(m)}
                            className="inline-flex items-center gap-1 rounded-lg border border-blue-200 text-blue-700 px-2.5 py-1 text-xs font-semibold hover:bg-blue-50"
                          >
                            <FaLink className="w-3 h-3" /> Associer
                          </button>
                          <button
                            type="button"
                            onClick={() => router.post(`/recruitment-management/whatsapp/${m.id}/create-candidate`)}
                            className="inline-flex items-center gap-1 rounded-lg bg-emerald-600 text-white px-2.5 py-1 text-xs font-semibold hover:bg-emerald-700"
                          >
                            <FaUserPlus className="w-3 h-3" /> Créer
                          </button>
                        </>
                      )}
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {/* Link modal */}
        {linkModalMsg && (
          <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <form onSubmit={confirmLink} className="w-full max-w-md rounded-2xl bg-white dark:bg-[#0b132b] border border-slate-200 dark:border-white/15 p-5 space-y-4">
              <div className="flex items-center justify-between">
                <h2 className="text-base font-bold text-slate-900 dark:text-white">Associer à un candidat existant</h2>
                <button type="button" onClick={() => setLinkModalMsg(null)}><FaTimes className="text-slate-400" /></button>
              </div>
              <p className="text-xs text-slate-500">Message de <strong>{linkModalMsg.sender_phone}</strong></p>
              <select
                required
                value={selectedCandidateId}
                onChange={(e) => setSelectedCandidateId(e.target.value)}
                className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
              >
                <option value="">— Choisir un candidat —</option>
                {candidates.map((c) => (
                  <option key={c.id} value={c.id}>{c.candidate_code} — {c.full_name} ({c.whatsapp_phone || '—'})</option>
                ))}
              </select>
              <div className="flex justify-end gap-2">
                <button type="button" onClick={() => setLinkModalMsg(null)} className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold">Annuler</button>
                <button type="submit" className="rounded-xl bg-blue-600 text-white px-4 py-2 text-xs font-semibold">Associer</button>
              </div>
            </form>
          </div>
        )}
      </div>
    </AdminLayout>
  );
}
