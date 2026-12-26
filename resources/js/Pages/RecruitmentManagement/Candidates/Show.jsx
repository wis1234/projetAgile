import React, { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import {
  ApplicationStatusBadge,
  ExtractionStatusBadge,
  ValidationStatusBadge,
  VerificationStatusBadge,
  ZoneBadge,
} from '@/Components/Recruitment/StatusBadges';
import {
  FaArrowLeft,
  FaDownload,
  FaEye,
  FaExclamationTriangle,
  FaMapMarkerAlt,
  FaSync,
  FaCheck,
  FaWhatsapp,
  FaUpload,
  FaEdit,
  FaTimes,
} from 'react-icons/fa';

export default function CandidatesShow({
  candidate,
  potentialDuplicates = [],
  completenessScore = 0,
  zones = [],
  communes = [],
  educationLevels = [],
  languages = [],
  statusLabels = {},
  validationLabels = {},
  documentTypeLabels = {},
}) {
  const [editing, setEditing] = useState(false);

  const editForm = useForm({
    full_name: candidate.full_name || '',
    whatsapp_phone: candidate.whatsapp_phone || '',
    email: candidate.email || '',
    gender: candidate.gender || '',
    application_date: candidate.application_date ? String(candidate.application_date).slice(0, 10) : '',
    commune_residence: candidate.commune_residence || '',
    department: candidate.department || '',
    preferred_zone_id: candidate.preferred_zone_id || '',
    assigned_zone_id: candidate.assigned_zone_id || '',
    education_level: candidate.education_level || '',
    field_of_study: candidate.field_of_study || '',
    experience_years: candidate.experience_years ?? '',
    professional_experience: candidate.professional_experience || '',
    has_survey_experience: Boolean(candidate.has_survey_experience),
    survey_experience: candidate.survey_experience || '',
    languages_spoken: Array.isArray(candidate.languages_spoken) ? candidate.languages_spoken : [],
    internal_comments: candidate.internal_comments || '',
  });

  const reviewForm = useForm({
    application_status: candidate.application_status || 'pending_review',
    validation_status: candidate.validation_status || 'pending',
    comment: '',
    clear_duplicate_flag: false,
  });

  const zoneForm = useForm({
    assigned_zone_id: candidate.assigned_zone_id || '',
    mark_geo_verified: Boolean(candidate.geo_verification_needed),
    comment: '',
  });

  const uploadForm = useForm({
    candidate_id: candidate.id,
    document_type: 'cv',
    file: null,
    run_extraction: true,
  });

  const submitReview = (e) => {
    e.preventDefault();
    reviewForm.post(`/recruitment-management/candidates/${candidate.id}/review`, {
      preserveScroll: true,
      onSuccess: () => reviewForm.setData('comment', ''),
    });
  };

  const submitZone = (e) => {
    e.preventDefault();
    zoneForm.post(`/recruitment-management/candidates/${candidate.id}/assign-zone`, { preserveScroll: true });
  };

  const submitUpload = (e) => {
    e.preventDefault();
    uploadForm.post('/recruitment-management/documents', {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => uploadForm.setData('file', null),
    });
  };

  const submitEdit = (e) => {
    e.preventDefault();
    editForm.put(`/recruitment-management/candidates/${candidate.id}`, {
      preserveScroll: true,
      onSuccess: () => setEditing(false),
    });
  };

  return (
    <AdminLayout>
      <Head title={`${candidate.full_name} — Profil candidat`} />

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title={candidate.full_name}
          subtitle={`${candidate.candidate_code} · Complétude du dossier : ${completenessScore}%`}
          actions={
            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={() => setEditing(!editing)}
                className="inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-white/5 px-3.5 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50"
              >
                {editing ? <FaTimes className="w-3.5 h-3.5" /> : <FaEdit className="w-3.5 h-3.5" />}
                <span>{editing ? 'Fermer édition' : 'Modifier'}</span>
              </button>
              <Link
                href="/recruitment-management/candidates"
                className="inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-white/5 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-200"
              >
                <FaArrowLeft className="w-3.5 h-3.5" />
                <span>Répertoire</span>
              </Link>
            </div>
          }
        />

        {/* Alerts: duplicates / geo verification */}
        {(potentialDuplicates.length > 0 || candidate.geo_verification_needed) && (
          <div className="mb-5 space-y-3">
            {potentialDuplicates.length > 0 && (
              <div className="rounded-2xl border border-amber-300 bg-amber-50 dark:bg-amber-900/20 dark:border-amber-700 p-4 flex items-start gap-3">
                <FaExclamationTriangle className="w-5 h-5 text-amber-600 shrink-0 mt-0.5" />
                <div className="text-sm text-amber-900 dark:text-amber-100">
                  <p className="font-bold">Doublon(s) potentiel(s) détecté(s)</p>
                  <ul className="mt-1 space-y-1">
                    {potentialDuplicates.map((d) => (
                      <li key={d.id}>
                        <Link href={`/recruitment-management/candidates/${d.id}`} className="underline font-semibold">
                          {d.candidate_code} — {d.full_name}
                        </Link>{' '}
                        ({d.reasons.join(', ')})
                      </li>
                    ))}
                  </ul>
                </div>
              </div>
            )}

            {candidate.geo_verification_needed && (
              <div className="rounded-2xl border border-rose-200 bg-rose-50 dark:bg-rose-900/20 dark:border-rose-800 p-4 flex items-start gap-3">
                <FaMapMarkerAlt className="w-5 h-5 text-rose-600 shrink-0 mt-0.5" />
                <div className="text-sm text-rose-900 dark:text-rose-100">
                  <p className="font-bold">Vérification géographique requise</p>
                  <p className="mt-0.5">{candidate.geo_verification_note || 'Commune/département incertain — merci de confirmer manuellement.'}</p>
                </div>
              </div>
            )}
          </div>
        )}

        {/* Inline Edit Drawer */}
        {editing && (
          <form onSubmit={submitEdit} className="mb-6 rounded-2xl border border-blue-200 dark:border-blue-800 bg-white dark:bg-[#0b132b] p-5 shadow-md space-y-4">
            <h2 className="text-base font-bold text-slate-900 dark:text-white">Modifier le profil du candidat</h2>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
              <div>
                <label className="block text-xs font-semibold mb-1">Nom complet</label>
                <input type="text" value={editForm.data.full_name} onChange={(e) => editForm.setData('full_name', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">WhatsApp</label>
                <input type="text" value={editForm.data.whatsapp_phone} onChange={(e) => editForm.setData('whatsapp_phone', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Email</label>
                <input type="email" value={editForm.data.email} onChange={(e) => editForm.setData('email', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Commune de résidence</label>
                <input type="text" list="edit-communes" value={editForm.data.commune_residence} onChange={(e) => editForm.setData('commune_residence', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
                <datalist id="edit-communes">{communes.map((c) => <option key={c.id} value={c.name} />)}</datalist>
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Département</label>
                <input type="text" value={editForm.data.department} onChange={(e) => editForm.setData('department', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Zone souhaitée</label>
                <select value={editForm.data.preferred_zone_id} onChange={(e) => editForm.setData('preferred_zone_id', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                  <option value="">—</option>
                  {zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Niveau d’études</label>
                <select value={editForm.data.education_level} onChange={(e) => editForm.setData('education_level', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm">
                  <option value="">—</option>
                  {educationLevels.map((lvl) => <option key={lvl} value={lvl}>{lvl}</option>)}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Domaine d’étude</label>
                <input type="text" value={editForm.data.field_of_study} onChange={(e) => editForm.setData('field_of_study', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Années d’expérience</label>
                <input type="number" min={0} value={editForm.data.experience_years} onChange={(e) => editForm.setData('experience_years', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
            </div>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
              <div>
                <label className="block text-xs font-semibold mb-1">Expérience professionnelle</label>
                <textarea rows={2} value={editForm.data.professional_experience} onChange={(e) => editForm.setData('professional_experience', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
              <div>
                <label className="block text-xs font-semibold mb-1">Expérience enquêtes / collecte</label>
                <textarea rows={2} value={editForm.data.survey_experience} onChange={(e) => editForm.setData('survey_experience', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
              </div>
            </div>
            <div>
              <label className="block text-xs font-semibold mb-1">Commentaires internes</label>
              <textarea rows={2} value={editForm.data.internal_comments} onChange={(e) => editForm.setData('internal_comments', e.target.value)} className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm" />
            </div>
            <div className="flex justify-end gap-2">
              <button type="button" onClick={() => setEditing(false)} className="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold">Annuler</button>
              <button type="submit" disabled={editForm.processing} className="rounded-xl bg-blue-600 text-white px-5 py-2 text-xs font-semibold">Enregistrer</button>
            </div>
          </form>
        )}

        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          {/* Main Left Column */}
          <div className="lg:col-span-2 space-y-6">
            {/* Profile Details */}
            <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
              <div className="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h2 className="text-base font-bold text-slate-900 dark:text-white">Informations du candidat</h2>
                <div className="flex items-center gap-2">
                  <ApplicationStatusBadge status={candidate.application_status} />
                  <ValidationStatusBadge status={candidate.validation_status} />
                </div>
              </div>

              <dl className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div><dt className="text-xs text-slate-400">WhatsApp</dt><dd className="font-medium text-slate-800 dark:text-slate-100">{candidate.whatsapp_phone || '—'}</dd></div>
                <div><dt className="text-xs text-slate-400">Email</dt><dd className="font-medium text-slate-800 dark:text-slate-100">{candidate.email || '—'}</dd></div>
                <div><dt className="text-xs text-slate-400">Genre</dt><dd className="font-medium">{candidate.gender || 'Non précisé'}</dd></div>
                <div><dt className="text-xs text-slate-400">Date candidature</dt><dd className="font-medium">{candidate.application_date ? String(candidate.application_date).slice(0, 10) : '—'}</dd></div>
                <div><dt className="text-xs text-slate-400">Commune de résidence</dt><dd className="font-medium">{candidate.commune_residence || '—'}</dd></div>
                <div><dt className="text-xs text-slate-400">Département</dt><dd className="font-medium">{candidate.department || '—'}</dd></div>
                <div><dt className="text-xs text-slate-400">Zone souhaitée</dt><dd><ZoneBadge zone={candidate.preferred_zone} fallback={candidate.preferred_zone_text || 'Non précisée'} /></dd></div>
                <div><dt className="text-xs text-slate-400">Zone assignée</dt><dd><ZoneBadge zone={candidate.assigned_zone} /></dd></div>
                <div><dt className="text-xs text-slate-400">Niveau d’études</dt><dd className="font-medium">{candidate.education_level || '—'}</dd></div>
                <div><dt className="text-xs text-slate-400">Domaine d’étude</dt><dd className="font-medium">{candidate.field_of_study || '—'}</dd></div>
                <div><dt className="text-xs text-slate-400">Années d’expérience</dt><dd className="font-medium">{candidate.experience_years ?? '—'}</dd></div>
                <div>
                  <dt className="text-xs text-slate-400">Langues parlées</dt>
                  <dd className="flex flex-wrap gap-1 mt-0.5">
                    {Array.isArray(candidate.languages_spoken) && candidate.languages_spoken.length > 0
                      ? candidate.languages_spoken.map((l) => (
                          <span key={l} className="rounded-full bg-slate-100 dark:bg-white/10 px-2 py-0.5 text-xs">{l}</span>
                        ))
                      : '—'}
                  </dd>
                </div>
              </dl>

              <div className="mt-4 pt-4 border-t border-slate-100 dark:border-white/10 space-y-3 text-sm">
                <div>
                  <h3 className="text-xs font-semibold text-slate-400 uppercase mb-1">Expérience professionnelle</h3>
                  <p className="text-slate-700 dark:text-slate-200 whitespace-pre-line">{candidate.professional_experience || 'Non renseignée.'}</p>
                </div>
                <div>
                  <h3 className="text-xs font-semibold text-slate-400 uppercase mb-1">Expérience enquêtes & collecte</h3>
                  <p className="text-slate-700 dark:text-slate-200 whitespace-pre-line">{candidate.survey_experience || 'Non renseignée.'}</p>
                </div>
                {candidate.original_whatsapp_message && (
                  <div className="rounded-xl bg-emerald-50/70 dark:bg-emerald-900/20 border border-emerald-200/70 dark:border-emerald-800/40 p-3">
                    <h3 className="text-xs font-semibold text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5 mb-1">
                      <FaWhatsapp className="w-3.5 h-3.5" /> Message WhatsApp original (non modifié)
                    </h3>
                    <p className="text-slate-800 dark:text-slate-100 whitespace-pre-line text-sm">{candidate.original_whatsapp_message}</p>
                  </div>
                )}
              </div>
            </section>

            {/* Documents */}
            <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
              <div className="flex items-center justify-between mb-4">
                <h2 className="text-base font-bold text-slate-900 dark:text-white">CV & pièces justificatives</h2>
                <span className="text-xs text-slate-500">Originaux conservés intacts (stockage privé)</span>
              </div>

              <div className="space-y-3 mb-4">
                {(candidate.documents || []).length === 0 && (
                  <p className="text-sm text-slate-500">Aucun document attaché.</p>
                )}
                {(candidate.documents || []).map((doc) => (
                  <div key={doc.id} className="rounded-xl border border-slate-200/80 dark:border-white/10 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                      <div className="font-semibold text-sm text-slate-900 dark:text-white">{doc.original_filename}</div>
                      <div className="text-xs text-slate-500 flex flex-wrap items-center gap-2 mt-1">
                        <span>{doc.document_type_label}</span>
                        <span>· {doc.file_size_human}</span>
                        <ExtractionStatusBadge status={doc.extraction_status} />
                        <VerificationStatusBadge status={doc.verification_status} />
                      </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                      {['pdf', 'jpg', 'jpeg', 'png'].includes((doc.extension || '').toLowerCase()) && (
                        <a
                          href={`/recruitment-management/documents/${doc.id}/download?inline=1`}
                          target="_blank"
                          rel="noreferrer"
                          className="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-white/15 px-2.5 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-white/10"
                        >
                          <FaEye className="w-3 h-3" /> Aperçu
                        </a>
                      )}
                      <a
                        href={`/recruitment-management/documents/${doc.id}/download`}
                        className="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 text-white px-2.5 py-1.5 text-xs font-semibold hover:bg-blue-700"
                      >
                        <FaDownload className="w-3 h-3" /> Télécharger
                      </a>
                      <button
                        type="button"
                        onClick={() => router.post(`/recruitment-management/documents/${doc.id}/extract`, {}, { preserveScroll: true })}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 px-2.5 py-1.5 text-xs font-semibold hover:bg-indigo-50"
                      >
                        <FaSync className="w-3 h-3" /> Extraire
                      </button>
                    </div>
                  </div>
                ))}
              </div>

              <form onSubmit={submitUpload} className="pt-3 border-t border-slate-100 dark:border-white/10 flex flex-col sm:flex-row gap-2 items-stretch sm:items-center">
                <select
                  value={uploadForm.data.document_type}
                  onChange={(e) => uploadForm.setData('document_type', e.target.value)}
                  className="rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-xs"
                >
                  {Object.entries(documentTypeLabels).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                </select>
                <input
                  type="file"
                  accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                  onChange={(e) => uploadForm.setData('file', e.target.files?.[0] || null)}
                  className="flex-1 text-xs"
                />
                <button
                  type="submit"
                  disabled={!uploadForm.data.file || uploadForm.processing}
                  className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#1e3a8a] text-white px-4 py-2 text-xs font-semibold disabled:opacity-50"
                >
                  <FaUpload className="w-3 h-3" /> Ajouter
                </button>
              </form>
            </section>

            {/* Review History */}
            <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
              <h2 className="text-base font-bold text-slate-900 dark:text-white mb-4">Historique des revues & commentaires</h2>
              <div className="space-y-3">
                {(candidate.reviews || []).length === 0 && (
                  <p className="text-sm text-slate-500">Aucune action enregistrée.</p>
                )}
                {(candidate.reviews || []).map((r) => (
                  <div key={r.id} className="rounded-xl bg-slate-50 dark:bg-white/5 p-3 text-sm">
                    <div className="flex items-center justify-between text-xs text-slate-500 mb-1">
                      <span className="font-semibold text-slate-700 dark:text-slate-200">{r.reviewer?.name || 'Système'}</span>
                      <span>{r.created_at ? new Date(r.created_at).toLocaleString('fr-FR') : ''}</span>
                    </div>
                    <p className="text-slate-700 dark:text-slate-200">{r.comment || r.action}</p>
                  </div>
                ))}
              </div>
            </section>
          </div>

          {/* Right Action Column */}
          <div className="space-y-6">
            {/* Assign Zone */}
            <form onSubmit={submitZone} className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm space-y-3">
              <h2 className="text-base font-bold text-slate-900 dark:text-white">Assignation de zone</h2>
              <select
                value={zoneForm.data.assigned_zone_id}
                onChange={(e) => zoneForm.setData('assigned_zone_id', e.target.value)}
                className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
              >
                <option value="">— Non assignée —</option>
                {zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
              </select>
              {candidate.geo_verification_needed && (
                <label className="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                  <input
                    type="checkbox"
                    checked={zoneForm.data.mark_geo_verified}
                    onChange={(e) => zoneForm.setData('mark_geo_verified', e.target.checked)}
                    className="rounded border-slate-300 text-blue-600"
                  />
                  <span>Marquer la localisation comme vérifiée</span>
                </label>
              )}
              <button
                type="submit"
                disabled={zoneForm.processing}
                className="w-full rounded-xl bg-[#1e3a8a] hover:bg-blue-800 text-white py-2 text-sm font-semibold"
              >
                Enregistrer la zone
              </button>
            </form>

            {/* Manual Review & Validation */}
            <form onSubmit={submitReview} className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm space-y-3">
              <h2 className="text-base font-bold text-slate-900 dark:text-white">Validation & revue</h2>
              <p className="text-xs text-slate-500">Toute décision est strictement humaine (aucun rejet automatique).</p>

              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Statut de candidature</label>
                <select
                  value={reviewForm.data.application_status}
                  onChange={(e) => reviewForm.setData('application_status', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  {Object.entries(statusLabels).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                </select>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Statut de validation</label>
                <select
                  value={reviewForm.data.validation_status}
                  onChange={(e) => reviewForm.setData('validation_status', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  {Object.entries(validationLabels).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                </select>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Commentaire de revue</label>
                <textarea
                  rows={3}
                  value={reviewForm.data.comment}
                  onChange={(e) => reviewForm.setData('comment', e.target.value)}
                  placeholder="Observations, éléments vérifiés, suivi..."
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
              </div>

              {candidate.is_flagged_duplicate && (
                <label className="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                  <input
                    type="checkbox"
                    checked={reviewForm.data.clear_duplicate_flag}
                    onChange={(e) => reviewForm.setData('clear_duplicate_flag', e.target.checked)}
                    className="rounded border-slate-300 text-emerald-600"
                  />
                  <span>Lever l’alerte de doublon après vérification</span>
                </label>
              )}

              <button
                type="submit"
                disabled={reviewForm.processing}
                className="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white py-2.5 text-sm font-semibold"
              >
                <FaCheck className="w-3.5 h-3.5" />
                <span>Enregistrer la décision</span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </AdminLayout>
  );
}
