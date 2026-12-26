import React from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
  FaChartPie,
  FaUsers,
  FaClipboardCheck,
  FaFileAlt,
  FaWhatsapp,
  FaMapMarkedAlt,
  FaFileExcel,
  FaCog,
  FaPlus,
} from 'react-icons/fa';

const NAV_ITEMS = [
  { key: 'dashboard', label: 'Tableau de bord', href: '/recruitment-management', icon: FaChartPie, exact: true },
  { key: 'candidates', label: 'Candidats', href: '/recruitment-management/candidates', icon: FaUsers },
  { key: 'reviews', label: 'Revue', href: '/recruitment-management/reviews', icon: FaClipboardCheck },
  { key: 'documents', label: 'CV & Documents', href: '/recruitment-management/documents', icon: FaFileAlt },
  { key: 'whatsapp', label: 'WhatsApp', href: '/recruitment-management/whatsapp', icon: FaWhatsapp },
  { key: 'zones', label: 'Zones & Bénin', href: '/recruitment-management/zones', icon: FaMapMarkedAlt },
  { key: 'reports', label: 'Rapports & Excel', href: '/recruitment-management/reports', icon: FaFileExcel },
  { key: 'settings', label: 'Paramètres', href: '/recruitment-management/settings', icon: FaCog },
];

export default function RecruitmentNav({ title, subtitle, actions }) {
  const { url } = usePage();
  const cleanUrl = (url || '').split('?')[0];

  const isActive = (item) => {
    if (item.exact) {
      return cleanUrl === item.href || cleanUrl === `${item.href}/`;
    }
    return cleanUrl === item.href || cleanUrl.startsWith(`${item.href}/`);
  };

  return (
    <div className="mb-6 space-y-4">
      {/* Header banner */}
      <div className="rounded-2xl border border-slate-200/80 dark:border-white/10 bg-white/90 dark:bg-[#0b132b]/80 backdrop-blur-md shadow-sm px-5 py-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
          <div className="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">
            <span>Module Recrutement</span>
            <span className="text-slate-300 dark:text-slate-600">•</span>
            <span>CKDev — Projet Normes de Genre</span>
          </div>
          <h1 className="mt-1 text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">
            {title}
          </h1>
          {subtitle && (
            <p className="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{subtitle}</p>
          )}
        </div>

        <div className="flex flex-wrap items-center gap-2">
          {actions}
          <Link
            href="/recruitment-management/candidates/create"
            className="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2 shadow-sm transition-colors"
          >
            <FaPlus className="w-3.5 h-3.5" />
            <span>Ajouter un candidat</span>
          </Link>
        </div>
      </div>

      {/* Horizontal module tabs */}
      <nav
        aria-label="Navigation du module Recrutement"
        className="flex items-center gap-1.5 overflow-x-auto pb-1 [scrollbar-width:thin]"
      >
        {NAV_ITEMS.map((item) => {
          const Icon = item.icon;
          const active = isActive(item);
          return (
            <Link
              key={item.key}
              href={item.href}
              className={[
                'inline-flex items-center gap-2 whitespace-nowrap rounded-xl px-3.5 py-2 text-sm font-medium transition-all border',
                active
                  ? 'bg-[#1e3a8a] text-white border-[#1e3a8a] shadow-sm'
                  : 'bg-white/80 dark:bg-white/5 text-slate-600 dark:text-slate-300 border-slate-200/80 dark:border-white/10 hover:bg-blue-50 dark:hover:bg-white/10 hover:text-blue-700 dark:hover:text-white',
              ].join(' ')}
            >
              <Icon className={`w-3.5 h-3.5 ${active ? 'text-white' : 'text-slate-400 dark:text-slate-400'}`} />
              <span>{item.label}</span>
            </Link>
          );
        })}
      </nav>
    </div>
  );
}
