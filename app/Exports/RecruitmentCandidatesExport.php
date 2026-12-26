<?php

namespace App\Exports;

use App\Models\RecruitmentCandidate;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RecruitmentCandidatesExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    public function __construct(
        protected array $filters = [],
        protected string $mode = 'all' // all, pending, zone
    ) {}

    public function query(): Builder
    {
        $query = RecruitmentCandidate::query()
            ->with(['preferredZone', 'assignedZone', 'commune', 'cvDocument'])
            ->latest('application_date')
            ->latest('id');

        if ($this->mode === 'pending') {
            $query->where(function ($q) {
                $q->whereIn('application_status', [
                    RecruitmentCandidate::STATUS_NEW,
                    RecruitmentCandidate::STATUS_PENDING_REVIEW,
                    RecruitmentCandidate::STATUS_UNDER_REVIEW,
                ])->orWhereIn('validation_status', [
                    RecruitmentCandidate::VALIDATION_PENDING,
                    RecruitmentCandidate::VALIDATION_NEEDS_VERIFICATION,
                ]);
            });
        }

        if (!empty($this->filters['zone_id'])) {
            $zoneId = (int) $this->filters['zone_id'];
            $query->where(function ($q) use ($zoneId) {
                $q->where('assigned_zone_id', $zoneId)
                    ->orWhere(function ($sub) use ($zoneId) {
                        $sub->whereNull('assigned_zone_id')
                            ->where('preferred_zone_id', $zoneId);
                    });
            });
        }

        if (!empty($this->filters['department'])) {
            $query->where('department', $this->filters['department']);
        }

        if (!empty($this->filters['commune'])) {
            $commune = $this->filters['commune'];
            $query->where('commune_residence', 'like', "%{$commune}%");
        }

        if (!empty($this->filters['education_level'])) {
            $query->where('education_level', $this->filters['education_level']);
        }

        if (!empty($this->filters['has_survey_experience']) && $this->filters['has_survey_experience'] !== 'all') {
            $query->where('has_survey_experience', filter_var($this->filters['has_survey_experience'], FILTER_VALIDATE_BOOLEAN));
        }

        if (!empty($this->filters['experience_min'])) {
            $query->where('experience_years', '>=', (int) $this->filters['experience_min']);
        }

        if (!empty($this->filters['status'])) {
            $query->where('application_status', $this->filters['status']);
        }

        if (!empty($this->filters['validation_status'])) {
            $query->where('validation_status', $this->filters['validation_status']);
        }

        if (!empty($this->filters['date_from'])) {
            $query->whereDate('application_date', '>=', $this->filters['date_from']);
        }

        if (!empty($this->filters['date_to'])) {
            $query->whereDate('application_date', '<=', $this->filters['date_to']);
        }

        if (!empty($this->filters['search'])) {
            $search = trim((string) $this->filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('candidate_code', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('whatsapp_phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('commune_residence', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function headings(): array
    {
        return [
            'ID Candidat',
            'Nom complet',
            'Téléphone WhatsApp',
            'Email',
            'Genre',
            'Date de candidature',
            'Commune de résidence',
            'Département',
            'Zone souhaitée',
            'Zone assignée',
            'Vérification géo requise',
            'Niveau d’études',
            'Domaine d’étude',
            'Années d’expérience',
            'Expérience professionnelle',
            'Expérience enquêtes / collecte',
            'A déjà enquêté',
            'Langues parlées',
            'Source',
            'Statut candidature',
            'Statut validation',
            'Doublon potentiel',
            'CV présent',
            'Statut extraction CV',
            'Commentaires internes',
        ];
    }

    public function map($candidate): array
    {
        $cv = $candidate->cvDocument;

        return [
            $candidate->candidate_code,
            $candidate->full_name,
            $candidate->whatsapp_phone,
            $candidate->email,
            $candidate->gender,
            $candidate->application_date?->format('Y-m-d') ?? $candidate->created_at?->format('Y-m-d'),
            $candidate->commune_residence,
            $candidate->department,
            $candidate->preferredZone?->name ?? $candidate->preferred_zone_text,
            $candidate->assignedZone?->name,
            $candidate->geo_verification_needed ? 'Oui' : 'Non',
            $candidate->education_level,
            $candidate->field_of_study,
            $candidate->experience_years,
            $candidate->professional_experience,
            $candidate->survey_experience,
            $candidate->has_survey_experience ? 'Oui' : 'Non',
            is_array($candidate->languages_spoken) ? implode(', ', $candidate->languages_spoken) : $candidate->languages_spoken,
            $candidate->source,
            RecruitmentCandidate::STATUS_LABELS[$candidate->application_status] ?? $candidate->application_status,
            RecruitmentCandidate::VALIDATION_LABELS[$candidate->validation_status] ?? $candidate->validation_status,
            $candidate->is_flagged_duplicate ? 'Oui' : 'Non',
            $cv ? 'Oui' : 'Non',
            $cv?->extraction_status,
            $candidate->internal_comments,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
