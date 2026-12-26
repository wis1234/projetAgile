<?php

namespace App\Exports;

use App\Services\Recruitment\RecruitmentStatsService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RecruitmentSummaryExport implements WithMultipleSheets
{
    public function __construct(
        protected RecruitmentStatsService $statsService
    ) {}

    public function sheets(): array
    {
        $stats = $this->statsService->dashboardStats(60);

        return [
            new class($stats['kpis']) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(protected array $kpis) {}
                public function title(): string { return 'Indicateurs'; }
                public function headings(): array { return ['Indicateur', 'Valeur']; }
                public function array(): array
                {
                    return [
                        ['Total candidatures reçues', $this->kpis['total_applications']],
                        ['Total candidats enregistrés', $this->kpis['total_candidates']],
                        ['CV reçus', $this->kpis['cvs_received']],
                        ['CV traités (extraction)', $this->kpis['cvs_processed']],
                        ['CV vérifiés manuellement', $this->kpis['cvs_verified']],
                        ['En attente de revue', $this->kpis['pending_review']],
                        ['Candidatures validées / présélectionnées', $this->kpis['validated']],
                        ['Incomplètes / signalées / rejetées', $this->kpis['rejected_or_incomplete']],
                        ['Doublons potentiels signalés', $this->kpis['flagged_duplicates']],
                        ['Vérification géographique requise', $this->kpis['geo_needs_verification']],
                        ['Messages WhatsApp à associer', $this->kpis['whatsapp_pending']],
                        ['Candidats sans zone assignée', $this->kpis['unassigned_zone']],
                    ];
                }
                public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true]]]; }
            },
            new class($stats['by_zone']) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(protected array $zones) {}
                public function title(): string { return 'Par zone'; }
                public function headings(): array { return ['Code', 'Zone de recrutement', 'Quota cible', 'Candidats assignés', 'Candidats souhaitant la zone', 'Active']; }
                public function array(): array
                {
                    return array_map(fn ($z) => [
                        $z['code'],
                        $z['name'],
                        $z['target_quota'],
                        $z['assigned_count'],
                        $z['preferred_count'],
                        $z['is_active'] ? 'Oui' : 'Non',
                    ], $this->zones);
                }
                public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true]]]; }
            },
            new class($stats['by_department']) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(protected array $departments) {}
                public function title(): string { return 'Par département'; }
                public function headings(): array { return ['Département', 'Nombre de candidats']; }
                public function array(): array
                {
                    return array_map(fn ($d) => [$d['label'], $d['count']], $this->departments);
                }
                public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true]]]; }
            },
            new class($stats['by_status']) implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithStyles {
                public function __construct(protected array $statuses) {}
                public function title(): string { return 'Par statut'; }
                public function headings(): array { return ['Statut', 'Libellé', 'Nombre de candidats']; }
                public function array(): array
                {
                    return array_map(fn ($s) => [$s['status'], $s['label'], $s['count']], $this->statuses);
                }
                public function styles(Worksheet $sheet): array { return [1 => ['font' => ['bold' => true]]]; }
            },
        ];
    }
}
