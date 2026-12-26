import React from 'react';

const APPLICATION_STATUS_MAP = {
  new: { label: 'Nouvelle', cls: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200' },
  pending_review: { label: 'En attente', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' },
  under_review: { label: 'En cours', cls: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-200' },
  validated: { label: 'Validée', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' },
  shortlisted: { label: 'Présélectionnée', cls: 'bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-200' },
  incomplete: { label: 'Incomplète', cls: 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-200' },
  flagged: { label: 'Signalée', cls: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-200' },
  rejected: { label: 'Rejetée', cls: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200' },
  withdrawn: { label: 'Retirée', cls: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' },
};

const VALIDATION_STATUS_MAP = {
  pending: { label: 'En attente', cls: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' },
  verified: { label: 'Vérifiée', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' },
  needs_verification: { label: 'À vérifier', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' },
  flagged: { label: 'Signalée', cls: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-200' },
  incomplete: { label: 'Incomplète', cls: 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-200' },
};

const EXTRACTION_STATUS_MAP = {
  pending: { label: 'En attente', cls: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' },
  queued: { label: 'En file', cls: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200' },
  processing: { label: 'Extraction…', cls: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-200' },
  completed: { label: 'Extrait', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' },
  failed: { label: 'Échec', cls: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200' },
  skipped: { label: 'Ignoré', cls: 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' },
};

const VERIFICATION_STATUS_MAP = {
  unverified: { label: 'Non vérifié', cls: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' },
  verified: { label: 'Vérifié', cls: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' },
  corrected: { label: 'Corrigé', cls: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200' },
};

function Pill({ label, cls }) {
  return (
    <span className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ${cls}`}>
      {label}
    </span>
  );
}

export function ApplicationStatusBadge({ status }) {
  const meta = APPLICATION_STATUS_MAP[status] || { label: status || '—', cls: 'bg-slate-100 text-slate-700' };
  return <Pill {...meta} />;
}

export function ValidationStatusBadge({ status }) {
  const meta = VALIDATION_STATUS_MAP[status] || { label: status || '—', cls: 'bg-slate-100 text-slate-700' };
  return <Pill {...meta} />;
}

export function ExtractionStatusBadge({ status }) {
  const meta = EXTRACTION_STATUS_MAP[status] || { label: status || '—', cls: 'bg-slate-100 text-slate-700' };
  return <Pill {...meta} />;
}

export function VerificationStatusBadge({ status }) {
  const meta = VERIFICATION_STATUS_MAP[status] || { label: status || '—', cls: 'bg-slate-100 text-slate-700' };
  return <Pill {...meta} />;
}

export function ZoneBadge({ zone, fallback = 'Non assignée' }) {
  if (!zone) {
    return (
      <span className="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
        {fallback}
      </span>
    );
  }
  return (
    <span
      className="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold text-white"
      style={{ backgroundColor: zone.color || '#2563EB' }}
    >
      <span className="w-1.5 h-1.5 rounded-full bg-white/80" />
      <span>{zone.name}</span>
    </span>
  );
}
