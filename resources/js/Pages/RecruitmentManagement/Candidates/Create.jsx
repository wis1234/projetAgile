import React, { useEffect, useMemo, useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import axios from 'axios';
import AdminLayout from '@/Layouts/AdminLayout';
import RecruitmentNav from '@/Components/Recruitment/RecruitmentNav';
import { FaExclamationTriangle, FaSave, FaArrowLeft } from 'react-icons/fa';

export default function CandidatesCreate({
  zones = [],
  communes = [],
  educationLevels = [],
  languages = [],
  statusLabels = {},
  validationLabels = {},
}) {
  const { data, setData, post, processing, errors } = useForm({
    full_name: '',
    whatsapp_phone: '',
    email: '',
    gender: '',
    application_date: new Date().toISOString().slice(0, 10),
    commune_residence: '',
    department: '',
    preferred_zone_id: '',
    preferred_zone_text: '',
    assigned_zone_id: '',
    education_level: '',
    field_of_study: '',
    experience_years: '',
    professional_experience: '',
    has_survey_experience: false,
    survey_experience: '',
    languages_spoken: [],
    original_whatsapp_message: '',
    source: 'manual',
    application_status: 'pending_review',
    validation_status: 'pending',
    internal_comments: '',
    cv_file: null,
    supporting_files: [],
  });

  const [duplicates, setDuplicates] = useState([]);

  const departments = useMemo(
    () => [...new Set(communes.map((c) => c.department))].sort(),
    [communes]
  );

  const filteredCommunes = useMemo(
    () => (data.department ? communes.filter((c) => c.department === data.department) : communes),
    [communes, data.department]
  );

  // Live duplicate warning (non-blocking)
  useEffect(() => {
    const phone = data.whatsapp_phone.trim();
    const email = data.email.trim();
    const name = data.full_name.trim();
    if (phone.length < 7 && email.length < 5 && name.length < 4) {
      setDuplicates([]);
      return;
    }

    const timer = setTimeout(() => {
      axios
        .get('/recruitment-management/candidates/check-duplicates', {
          params: { whatsapp_phone: phone, email, full_name: name },
        })
        .then((res) => setDuplicates(res.data?.duplicates || []))
        .catch(() => {});
    }, 450);

    return () => clearTimeout(timer);
  }, [data.whatsapp_phone, data.email, data.full_name]);

  const toggleLanguage = (lang) => {
    const list = data.languages_spoken.includes(lang)
      ? data.languages_spoken.filter((l) => l !== lang)
      : [...data.languages_spoken, lang];
    setData('languages_spoken', list);
  };

  const handleCommuneSelect = (value) => {
    setData('commune_residence', value);
    const match = communes.find((c) => c.name.toLowerCase() === value.toLowerCase());
    if (match && !data.department) {
      setData((prev) => ({ ...prev, commune_residence: value, department: match.department }));
    }
  };

  const submit = (e) => {
    e.preventDefault();
    post('/recruitment-management/candidates', { forceFormData: true });
  };

  return (
    <AdminLayout>
      <Head title="Ajouter un candidat — Recrutement CKDev" />

      <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <RecruitmentNav
          title="Enregistrement manuel d’un candidat"
          subtitle="Aucun rejet automatique — les doublons et zones incertaines sont signalés pour vérification humaine."
          actions={
            <Link
              href="/recruitment-management/candidates"
              className="inline-flex items-center gap-2 rounded-xl border border-slate-200 dark:border-white/15 bg-white dark:bg-white/5 px-3.5 py-2 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50"
            >
              <FaArrowLeft className="w-3.5 h-3.5" />
              <span>Retour</span>
            </Link>
          }
        />

        {duplicates.length > 0 && (
          <div className="mb-5 rounded-2xl border border-amber-300 bg-amber-50 dark:bg-amber-900/20 dark:border-amber-700 p-4">
            <div className="flex items-start gap-3">
              <FaExclamationTriangle className="w-5 h-5 text-amber-600 mt-0.5 shrink-0" />
              <div className="text-sm text-amber-900 dark:text-amber-100">
                <p className="font-bold">Doublon(s) potentiel(s) détecté(s) — vérification recommandée</p>
                <ul className="mt-1 space-y-1">
                  {duplicates.map((d) => (
                    <li key={d.id}>
                      <Link href={`/recruitment-management/candidates/${d.id}`} className="underline font-semibold" target="_blank">
                        {d.candidate_code} — {d.full_name}
                      </Link>{' '}
                      ({d.reasons.join(', ')})
                    </li>
                  ))}
                </ul>
              </div>
            </div>
          </div>
        )}

        <form onSubmit={submit} className="space-y-6">
          {/* Identity */}
          <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <h2 className="text-base font-bold text-slate-900 dark:text-white mb-4">1. Identité & coordonnées</h2>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nom complet *</label>
                <input
                  type="text"
                  required
                  value={data.full_name}
                  onChange={(e) => setData('full_name', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
                {errors.full_name && <p className="mt-1 text-xs text-red-600">{errors.full_name}</p>}
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Numéro WhatsApp</label>
                <input
                  type="text"
                  placeholder="+229 01 XX XX XX XX"
                  value={data.whatsapp_phone}
                  onChange={(e) => setData('whatsapp_phone', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
                {errors.whatsapp_phone && <p className="mt-1 text-xs text-red-600">{errors.whatsapp_phone}</p>}
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Adresse email</label>
                <input
                  type="email"
                  value={data.email}
                  onChange={(e) => setData('email', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
                {errors.email && <p className="mt-1 text-xs text-red-600">{errors.email}</p>}
              </div>

              <div className="grid grid-cols-2 gap-3">
                <div>
                  <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Genre (si fourni)</label>
                  <select
                    value={data.gender}
                    onChange={(e) => setData('gender', e.target.value)}
                    className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                  >
                    <option value="">Non précisé</option>
                    <option value="Femme">Femme</option>
                    <option value="Homme">Homme</option>
                    <option value="Autre">Autre</option>
                  </select>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Date candidature</label>
                  <input
                    type="date"
                    value={data.application_date}
                    onChange={(e) => setData('application_date', e.target.value)}
                    className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                  />
                </div>
              </div>
            </div>
          </section>

          {/* Geography */}
          <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <h2 className="text-base font-bold text-slate-900 dark:text-white mb-1">2. Classification géographique (Bénin)</h2>
            <p className="text-xs text-slate-500 dark:text-slate-400 mb-4">
              La commune de résidence, la zone souhaitée et la zone assignée restent strictement séparées.
            </p>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Département</label>
                <select
                  value={data.department}
                  onChange={(e) => setData('department', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  <option value="">— Sélectionner —</option>
                  {departments.map((d) => <option key={d} value={d}>{d}</option>)}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Commune de résidence</label>
                <input
                  list="benin-communes-list"
                  value={data.commune_residence}
                  onChange={(e) => handleCommuneSelect(e.target.value)}
                  placeholder="Ex: Abomey-Calavi, Parakou..."
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
                <datalist id="benin-communes-list">
                  {filteredCommunes.map((c) => <option key={c.id} value={c.name} />)}
                </datalist>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Zone de recrutement souhaitée</label>
                <select
                  value={data.preferred_zone_id}
                  onChange={(e) => setData('preferred_zone_id', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  <option value="">— Non précisée —</option>
                  {zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Zone assignée (décision équipe)</label>
                <select
                  value={data.assigned_zone_id}
                  onChange={(e) => setData('assigned_zone_id', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  <option value="">— À assigner ultérieurement —</option>
                  {zones.map((z) => <option key={z.id} value={z.id}>{z.name}</option>)}
                </select>
              </div>
            </div>
          </section>

          {/* Education & Experience */}
          <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <h2 className="text-base font-bold text-slate-900 dark:text-white mb-4">3. Formation, expérience & langues</h2>
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Niveau d’études le plus élevé</label>
                <select
                  value={data.education_level}
                  onChange={(e) => setData('education_level', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  <option value="">— Sélectionner —</option>
                  {educationLevels.map((lvl) => <option key={lvl} value={lvl}>{lvl}</option>)}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Domaine d’étude</label>
                <input
                  type="text"
                  value={data.field_of_study}
                  onChange={(e) => setData('field_of_study', e.target.value)}
                  placeholder="Sociologie, Statistiques, Économie..."
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Années d’expérience</label>
                <input
                  type="number"
                  min={0}
                  max={60}
                  value={data.experience_years}
                  onChange={(e) => setData('experience_years', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
              </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Expérience professionnelle</label>
                <textarea
                  rows={3}
                  value={data.professional_experience}
                  onChange={(e) => setData('professional_experience', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
              </div>
              <div>
                <div className="flex items-center justify-between mb-1">
                  <label className="text-xs font-semibold text-slate-600 dark:text-slate-300">Expérience enquêtes / collecte de données</label>
                  <label className="inline-flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                    <input
                      type="checkbox"
                      checked={data.has_survey_experience}
                      onChange={(e) => setData('has_survey_experience', e.target.checked)}
                      className="rounded border-slate-300 text-blue-600"
                    />
                    <span>Oui</span>
                  </label>
                </div>
                <textarea
                  rows={3}
                  value={data.survey_experience}
                  onChange={(e) => setData('survey_experience', e.target.value)}
                  placeholder="Ex: Agent enquêteur INStaD, KoboToolbox, ODK..."
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
              </div>
            </div>

            <div>
              <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2">Langues parlées</label>
              <div className="flex flex-wrap gap-2">
                {languages.map((lang) => {
                  const selected = data.languages_spoken.includes(lang);
                  return (
                    <button
                      key={lang}
                      type="button"
                      onClick={() => toggleLanguage(lang)}
                      className={`rounded-full px-3 py-1 text-xs font-semibold border transition-colors ${
                        selected
                          ? 'bg-blue-600 border-blue-600 text-white'
                          : 'bg-slate-50 dark:bg-white/5 border-slate-200 dark:border-white/15 text-slate-700 dark:text-slate-300'
                      }`}
                    >
                      {lang}
                    </button>
                  );
                })}
              </div>
            </div>
          </section>

          {/* Documents & Notes */}
          <section className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 p-5 shadow-sm">
            <h2 className="text-base font-bold text-slate-900 dark:text-white mb-4">4. CV, pièces jointes & statut</h2>
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                  CV (PDF, DOC, DOCX, JPG, PNG)
                </label>
                <input
                  type="file"
                  accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                  onChange={(e) => setData('cv_file', e.target.files?.[0] || null)}
                  className="w-full rounded-xl border border-dashed border-slate-300 dark:border-white/20 p-2 text-xs"
                />
                {errors.cv_file && <p className="mt-1 text-xs text-red-600">{errors.cv_file}</p>}
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">
                  Autres pièces justificatives (max 5)
                </label>
                <input
                  type="file"
                  multiple
                  accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                  onChange={(e) => setData('supporting_files', Array.from(e.target.files || []))}
                  className="w-full rounded-xl border border-dashed border-slate-300 dark:border-white/20 p-2 text-xs"
                />
              </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Source</label>
                <select
                  value={data.source}
                  onChange={(e) => setData('source', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  <option value="manual">Saisie manuelle</option>
                  <option value="whatsapp">WhatsApp</option>
                  <option value="web">Formulaire web</option>
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Statut candidature</label>
                <select
                  value={data.application_status}
                  onChange={(e) => setData('application_status', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  {Object.entries(statusLabels).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                </select>
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Statut validation</label>
                <select
                  value={data.validation_status}
                  onChange={(e) => setData('validation_status', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                >
                  {Object.entries(validationLabels).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                </select>
              </div>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Message WhatsApp original (si applicable)</label>
                <textarea
                  rows={3}
                  value={data.original_whatsapp_message}
                  onChange={(e) => setData('original_whatsapp_message', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
              </div>
              <div>
                <label className="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Commentaires internes</label>
                <textarea
                  rows={3}
                  value={data.internal_comments}
                  onChange={(e) => setData('internal_comments', e.target.value)}
                  className="w-full rounded-xl border-slate-200 dark:border-white/15 bg-white dark:bg-slate-900/60 text-sm"
                />
              </div>
            </div>
          </section>

          <div className="flex justify-end gap-3">
            <Link
              href="/recruitment-management/candidates"
              className="rounded-xl border border-slate-200 dark:border-white/15 px-5 py-2.5 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100"
            >
              Annuler
            </Link>
            <button
              type="submit"
              disabled={processing}
              className="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 px-6 py-2.5 text-sm font-semibold text-white shadow-sm"
            >
              <FaSave className="w-4 h-4" />
              <span>{processing ? 'Enregistrement…' : 'Enregistrer le candidat'}</span>
            </button>
          </div>
        </form>
      </div>
    </AdminLayout>
  );
}
