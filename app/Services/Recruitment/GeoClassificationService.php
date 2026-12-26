<?php

namespace App\Services\Recruitment;

use App\Models\RecruitmentCommune;
use Illuminate\Support\Str;

class GeoClassificationService
{
    /**
     * Attempt to resolve a free-text commune/department into a configured Benin commune & zone.
     * NEVER guesses when uncertain — sets geo_verification_needed = true instead.
     *
     * @return array{
     *   commune_id: ?int,
     *   commune_residence: ?string,
     *   department: ?string,
     *   suggested_zone_id: ?int,
     *   geo_verification_needed: bool,
     *   geo_verification_note: ?string
     * }
     */
    public function classify(?string $communeText, ?string $departmentText = null): array
    {
        $cleanCommune = trim((string) $communeText);
        $cleanDepartment = trim((string) $departmentText);

        if ($cleanCommune === '' && $cleanDepartment === '') {
            return [
                'commune_id' => null,
                'commune_residence' => null,
                'department' => null,
                'suggested_zone_id' => null,
                'geo_verification_needed' => true,
                'geo_verification_note' => 'Commune et département absents — vérification manuelle requise.',
            ];
        }

        $communes = RecruitmentCommune::query()->active()->with('zone')->get();
        $needleCommune = $this->normalizeText($cleanCommune);
        $needleDept = $this->normalizeText($cleanDepartment);

        // Exact match by commune name or alias
        $matches = $communes->filter(function (RecruitmentCommune $commune) use ($needleCommune, $needleDept) {
            if ($needleCommune === '') {
                return false;
            }

            $candidates = array_merge([$commune->name], is_array($commune->aliases) ? $commune->aliases : []);
            $matchedName = false;
            foreach ($candidates as $candidate) {
                if ($this->normalizeText($candidate) === $needleCommune) {
                    $matchedName = true;
                    break;
                }
            }

            if (!$matchedName) {
                return false;
            }

            if ($needleDept !== '') {
                return $this->normalizeText($commune->department) === $needleDept;
            }

            return true;
        })->values();

        if ($matches->count() === 1) {
            /** @var RecruitmentCommune $commune */
            $commune = $matches->first();
            $needsVerification = $commune->zone_id === null;

            return [
                'commune_id' => $commune->id,
                'commune_residence' => $commune->name,
                'department' => $commune->department,
                'suggested_zone_id' => $commune->zone_id,
                'geo_verification_needed' => $needsVerification,
                'geo_verification_note' => $needsVerification
                    ? 'Commune identifiée mais aucune zone de recrutement n’est encore rattachée.'
                    : null,
            ];
        }

        if ($matches->count() > 1) {
            return [
                'commune_id' => null,
                'commune_residence' => $cleanCommune ?: null,
                'department' => $cleanDepartment ?: null,
                'suggested_zone_id' => null,
                'geo_verification_needed' => true,
                'geo_verification_note' => 'Correspondance géographique ambiguë — vérification manuelle requise.',
            ];
        }

        return [
            'commune_id' => null,
            'commune_residence' => $cleanCommune ?: null,
            'department' => $cleanDepartment ?: null,
            'suggested_zone_id' => null,
            'geo_verification_needed' => true,
            'geo_verification_note' => $cleanCommune !== ''
                ? "Commune « {$cleanCommune} » non reconnue automatiquement — vérification manuelle requise."
                : 'Seul le département a été fourni — commune à confirmer manuellement.',
        ];
    }

    /**
     * Find Benin communes mentioned in arbitrary text (e.g., CV or WhatsApp message).
     * Returns matched commune objects; empty if none found.
     *
     * @return array<int, array{id:int, name:string, department:string, zone_id:?int}>
     */
    public function detectCommunesInText(?string $text): array
    {
        if (!$text || trim($text) === '') {
            return [];
        }

        $normalized = ' ' . $this->normalizeText($text) . ' ';
        $found = [];

        foreach (RecruitmentCommune::query()->active()->get() as $commune) {
            $terms = array_merge([$commune->name], is_array($commune->aliases) ? $commune->aliases : []);
            foreach ($terms as $term) {
                $normTerm = $this->normalizeText($term);
                if (strlen($normTerm) < 3) {
                    continue;
                }
                if (str_contains($normalized, ' ' . $normTerm . ' ')) {
                    $found[$commune->id] = [
                        'id' => $commune->id,
                        'name' => $commune->name,
                        'department' => $commune->department,
                        'zone_id' => $commune->zone_id,
                    ];
                    break;
                }
            }
        }

        return array_values($found);
    }

    public function normalizeText(?string $value): string
    {
        if (!$value) {
            return '';
        }

        $ascii = Str::ascii(Str::lower(trim($value)));
        $clean = preg_replace('/[^a-z0-9]+/', ' ', $ascii);

        return trim((string) $clean);
    }
}
