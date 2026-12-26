import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { ExtractionStatusBadge, VerificationStatusBadge } from '@/Components/Recruitment/StatusBadges';
import { FaDownload, FaEye, FaSync, FaCheckCircle, FaUpload, FaTimes, FaRobot } from 'react-icons/fa';

export default function DocumentsIndex({
  documents,
  summary = {},
  filters: initialFilters = {},
  documentTypeLabels = {},
  candidates = [],
  ocrConfigured = false,
}) {
  const [search, setSearch] = useState(initialFilters.search || '');
  const [extractionStatus, setExtractionStatus] = useState(initialFilters.extraction_status || '');
  const [verificationStatus, setVerificationStatus] = useState(initialFilters.verification_status || '');
  const [verifyDoc, setVerifyDoc] = useState(null);

  const uploadForm = useForm({
    candidate_id: '',
    document_type: 'cv',
    file: null,
    run_extraction: true,
  });

  const verifyForm = useForm({
    verification_status: 'verified',
    comment: '',
    apply_fields: {
      email: '',
      whatsapp_phone: '',
      commune_residence: '',
      department: '',
      education_level: '',
    },
  });

  const openVerify = (doc) => {
    const ext = doc.extracted_data || {};
    verifyForm.setData({
      verification_status: 'verified',
      comment: '',
      apply_fields: {
        email: ext.email || doc.candidate?.email || '',
        whatsapp_phone: ext.whatsapp_phone || doc.candidate?.whatsapp_phone || '',
        commune_residence: ext.commune_residence || doc.candidate?.commune_residence || '',
        department: ext.department || doc.candidate?.department || '',
        education_level: ext.education_level || doc.candidate?.education_level || '',
      },
    });
    setVerifyDoc(doc);
  };

  const submitVerify = (e) => {
    e.preventDefault();
    if (!verifyDoc) return;
    verifyForm.post(`/recruitment-management/documents/${verifyDoc.id}/verify`, {
      preserveScroll: true,
      onSuccess: () => setVerifyDoc(null),
    });
  };

  const submitFilters = (e) => {
    e.preventDefault();
    router.get(
      '/recruitment-management/documents',
      {
        search: search || undefined,
        extraction_status: extractionStatus || undefined,
        verification_status: verificationStatus || undefined,
      },
      { preserveState: true, replace: true }
    );
  };

  const rows = documents?.data || [];

  return (
    <AdminLayout>
      <Head title="CV & Documents — Recrutement CKDev" />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="CV & Documents"
          subtitle="Stockage privé des originaux (PDF, DOC, DOCX, JPG, PNG) avec extraction structurée et vérification manuelle."
        />

        {/* Summary KPI Strip */}
        <div className="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5">
          {[
            ['Total documents', summary.total],
            ['CV reçus', summary.cvs],
            ['Extraits', summary.extracted],
            ['À vérifier', summary.unverified],
            ['Échecs extraction', summary.failed],
          ].map(([label, val]) => (
            <div key={label} className="rounded-xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 px-4 py-3">
              <div className="text-xs text-slate-500">{label}</div>
              <div className="text-xl font-bold text-slate-900 dark:text-white mt-0.5 tabular-nums">{val ?? 0}</div>
            </div>
          ))}
        </div>

        {/* OCR Info */}
        <div className="mb-5 rounded-xl border border-blue-200/70 dark:border-blue-800/50 bg-blue-50/70 dark:bg-blue-900/20 px-4 py-3 text-xs text-blue-900 dark:text-blue-200 flex items-center gap-2">
          <FaRobot className="w-4 h-4 shrink-0" />
          <span>
            {ocrConfigured
              ? 'Service externe Python / OCR connecté. Les fichiers originaux restent intacts.'
              : 'Mode extraction locale actif (DOCX/PDF texte). Configurez RECRUITMENT_EXTRACTION_URL dans .env pour brancher votre microservice Python / OCR.'}
          </span>
        </div>

        {/* Quick Upload */}
        <form
          onSubmit={(e) => {
            e.preventDefault();
            uploadForm.post('/recruitment-management/documents', {
              forceFormData: true,
              preserveScroll: true,
              onSuccess: () => uploadForm.reset('file'),
            });
          }}
          className="mb-5 rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-4 flex flex-col lg:flex-row gap-3 items-stretch lg:items-center"
        >
          <select
            required
            value={uploadForm.data.candidate_id}
            onChange={(e) => uploadForm.setData('candidate_id', e.target.value)}
            className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm lg:w-64"
          >
            <option value="">Sélectionner un candidat...</option>
            {candidates.map((c) => (
              <option key={c.id} value={c.id}>{c.candidate_code} — {c.full_name}</option>
            ))}
          </select>
          <select
            value={uploadForm.data.document_type}
            onChange={(e) => uploadForm.setData('document_type', e.target.value)}
            className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm lg:w-44"
          >
            {Object.entries(documentTypeLabels).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
          </select>
          <input
            type="file"
            required
            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
            onChange={(e) => uploadForm.setData('file', e.target.files?.[0] || null)}
            className="flex-1 text-xs"
          />
          <button
            type="submit"
            disabled={uploadForm.processing}
            className="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1e3a8a] hover:bg-blue-800 text-white px-4 py-2 text-xs font-semibold"
          >
            <FaUpload className="w-3.5 h-3.5" /> Importer document
          </button>
        </form>

        {/* Filter bar */}
        <form onSubmit={submitFilters} className="mb-4 flex flex-wrap gap-2">
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder="Nom de fichier ou candidat..."
            className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm flex-1 min-w-[200px]"
          />
          <select value={extractionStatus} onChange={(e) => setExtractionStatus(e.target.value)} className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
            <option value="">Extraction (tous)</option>
            <option value="pending">En attente</option>
            <option value="queued">En file</option>
            <option value="completed">Extrait</option>
            <option value="failed">Échec</option>
          </select>
          <select value={verificationStatus} onChange={(e) => setVerificationStatus(e.target.value)} className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
            <option value="">Vérification (tous)</option>
            <option value="unverified">Non vérifié</option>
            <option value="verified">Vérifié</option>
            <option value="corrected">Corrigé</option>
          </select>
          <button type="submit" className="rounded-xl bg-blue-600 text-white px-4 py-2 text-xs font-semibold">Filtrer</button>
        </form>

        {/* Table */}
        <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 overflow-x-auto shadow-sm">
          <table className="min-w-full divide-y divide-slate-200/70 dark:divide-white/10 text-sm">
            <thead className="bg-slate-50/80 dark:bg-white/5 text-xs uppercase font-semibold text-slate-500">
              <tr>
                <th className="px-4 py-3 text-left">Fichier original</th>
                <th className="px-4 py-3 text-left">Candidat</th>
                <th className="px-4 py-3 text-left">Type</th>
                <th className="px-4 py-3 text-left">Extraction</th>
                <th className="px-4 py-3 text-left">Vérification</th>
                <th className="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100 dark:divide-white/5">
              {rows.length === 0 && (
                <tr><td colSpan={6} className="px-4 py-10 text-center text-slate-500">Aucun document trouvé.</td></tr>
              )}
              {rows.map((doc) => (
                <tr key={doc.id} className="hover:bg-slate-50/70 dark:hover:bg-white/5">
                  <td className="px-4 py-3">
                    <div className="font-semibold text-slate-900 dark:text-white">{doc.original_filename}</div>
                    <div className="text-xs text-slate-400">{(doc.extension || '').toUpperCase()} · {doc.file_size_human} · {doc.source}</div>
                  </td>
                  <td className="px-4 py-3 text-xs">
                    {doc.candidate ? (
                      <Link href={`/recruitment-management/candidates/${doc.candidate.id}`} className="font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                        {doc.candidate.candidate_code} — {doc.candidate.full_name}
                      </Link>
                    ) : <span className="text-slate-400">Non associé</span>}
                  </td>
                  <td className="px-4 py-3 text-xs">{doc.document_type_label}</td>
                  <td className="px-4 py-3"><ExtractionStatusBadge status={doc.extraction_status} /></td>
                  <td className="px-4 py-3"><VerificationStatusBadge status={doc.verification_status} /></td>
                  <td className="px-4 py-3 text-right">
                    <div className="inline-flex items-center gap-1.5">
                      {['pdf', 'jpg', 'jpeg', 'png'].includes((doc.extension || '').toLowerCase()) && (
                        <a href={`/recruitment-management/documents/${doc.id}/download?inline=1`} target="_blank" rel="noreferrer" className="rounded-lg border border-slate-200 dark:border-white/15 p-1.5 text-slate-600 hover:bg-slate-100" title="Aperçu">
                          <FaEye className="w-3.5 h-3.5" />
                        </a>
                      )}
                      <a href={`/recruitment-management/documents/${doc.id}/download`} className="rounded-lg border border-slate-200 dark:border-white/15 p-1.5 text-blue-600 hover:bg-blue-50" title="Télécharger">
                        <FaDownload className="w-3.5 h-3.5" />
                      </a>
                      <button type="button" onClick={() => router.post(`/recruitment-management/documents/${doc.id}/extract`, {}, { preserveScroll: true })} className="rounded-lg border border-indigo-200 p-1.5 text-indigo-600 hover:bg-indigo-50" title="Lancer l’extraction">
                        <FaSync className="w-3.5 h-3.5" />
                      </button>
                      <button type="button" onClick={() => openVerify(doc)} className="rounded-lg bg-emerald-600 text-white px-2.5 py-1 text-xs font-semibold hover:bg-emerald-700 inline-flex items-center gap-1">
                        <FaCheckCircle className="w-3 h-3" /> Vérifier
                      </button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        {/* Manual Verification Modal */}
        {verifyDoc && (
          <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <form onSubmit={submitVerify} className="w-full max-w-2xl rounded-2xl bg-white dark:bg-[#0b132b] border border-slate-200 dark:border-white/15 shadow-2xl p-6 space-y-4 max-h-[90vh] overflow-y-auto">
              <div className="flex items-start justify-between">
                <div>
                  <h2 className="text-lg font-bold text-slate-900 dark:text-white">Vérification manuelle des données extraites</h2>
                  <p className="text-xs text-slate-500">{verifyDoc.original_filename}</p>
                </div>
                <button type="button" onClick={() => setVerifyDoc(null)} className="text-slate-400 hover:text-slate-700"><FaTimes /></button>
              </div>

              {verifyDoc.extracted_data?._meta?.note && (
                <div className="rounded-xl bg-amber-50 dark:bg-amber-900/20 border border-amber-200 p-3 text-xs text-amber-800 dark:text-amber-200">
                  {verifyDoc.extracted_data._meta.note}
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div>
                  <label className="block text-xs font-semibold mb-1">Email</label>
                  <input type="email" value={verifyForm.data.apply_fields.email} onChange={(e) => verifyForm.setData('apply_fields', { ...verifyForm.data.apply_fields, email: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
                </div>
                <div>
                  <label className="block text-xs font-semibold mb-1">WhatsApp</label>
                  <input type="text" value={verifyForm.data.apply_fields.whatsapp_phone} onChange={(e) => verifyForm.setData('apply_fields', { ...verifyForm.data.apply_fields, whatsapp_phone: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
                </div>
                <div>
                  <label className="block text-xs font-semibold mb-1">Commune de résidence</label>
                  <input type="text" value={verifyForm.data.apply_fields.commune_residence} onChange={(e) => verifyForm.setData('apply_fields', { ...verifyForm.data.apply_fields, commune_residence: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
                </div>
                <div>
                  <label className="block text-xs font-semibold mb-1">Département</label>
                  <input type="text" value={verifyForm.data.apply_fields.department} onChange={(e) => verifyForm.setData('apply_fields', { ...verifyForm.data.apply_fields, department: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
                </div>
                <div className="sm:col-span-2">
                  <label className="block text-xs font-semibold mb-1">Niveau d’études</label>
                  <input type="text" value={verifyForm.data.apply_fields.education_level} onChange={(e) => verifyForm.setData('apply_fields', { ...verifyForm.data.apply_fields, education_level: e.target.value })} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
                </div>
              </div>

              <div>
                <label className="block text-xs font-semibold mb-1">Statut de vérification</label>
                <select value={verifyForm.data.verification_status} onChange={(e) => verifyForm.setData('verification_status', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                  <option value="verified">Vérifié (conforme à l’original)</option>
                  <option value="corrected">Corrigé manuellement</option>
                </select>
              </div>

              <div>
                <label className="block text-xs font-semibold mb-1">Note de vérification</label>
                <textarea rows={2} value={verifyForm.data.comment} onChange={(e) => verifyForm.setData('comment', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>

              <div className="flex justify-end gap-2">
                <button type="button" onClick={() => setVerifyDoc(null)} className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold">Annuler</button>
                <button type="submit" disabled={verifyForm.processing} className="rounded-xl bg-emerald-600 text-white px-5 py-2 text-xs font-semibold">Valider & appliquer au candidat</button>
              </div>
            </form>
          </div>
        )}
      </div>
    </AdminLayout>
  );
}
