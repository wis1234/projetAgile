<?php

namespace App\Services\Recruitment;

use App\Models\RecruitmentCandidate;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DuplicateDetectionService
{
    public function __construct(
        protected PhoneNormalizerService $phoneNormalizer
    ) {}

    /**
     * Find potential duplicate candidates without merging or rejecting them.
     *
     * @return Collection<int, array{candidate: RecruitmentCandidate, reasons: array<int, string>}>
     */
    public function findPotentialDuplicates(array $attributes, ?int $excludeId = null): Collection
    {
        $phone = $attributes['whatsapp_phone'] ?? $attributes['normalized_phone'] ?? null;
        $email = isset($attributes['email']) ? strtolower(trim((string) $attributes['email'])) : null;
        $fullName = isset($attributes['full_name']) ? trim((string) $attributes['full_name']) : null;

        $phoneForms = $this->phoneNormalizer->equivalentForms($phone);

        if (empty($phoneForms) && empty($email) && empty($fullName)) {
            return collect();
        }

        $query = RecruitmentCandidate::query()
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->where(function ($q) use ($phoneForms, $email, $fullName) {
                $hasCondition = false;

                if (!empty($phoneForms)) {
                    $q->orWhereIn('normalized_phone', $phoneForms)
                        ->orWhereIn('whatsapp_phone', $phoneForms);
                    $hasCondition = true;
                }

                if (!empty($email)) {
                    $q->orWhereRaw('LOWER(email) = ?', [$email]);
                    $hasCondition = true;
                }

                if (!empty($fullName) && Str::length($fullName) >= 4) {
                    $q->orWhereRaw('LOWER(full_name) = ?', [Str::lower($fullName)]);
                    $hasCondition = true;
                }

                if (!$hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->limit(10)
            ->get();

        return $query->map(function (RecruitmentCandidate $existing) use ($phoneForms, $email, $fullName) {
            $reasons = [];

            if (!empty($phoneForms) && (
                in_array($existing->normalized_phone, $phoneForms, true)
                || in_array($this->phoneNormalizer->normalize($existing->whatsapp_phone), $phoneForms, true)
            )) {
                $reasons[] = 'Numéro WhatsApp identique';
            }

            if (!empty($email) && $existing->email && strtolower(trim($existing->email)) === $email) {
                $reasons[] = 'Adresse e-mail identique';
            }

            if (!empty($fullName) && Str::lower(trim($existing->full_name)) === Str::lower($fullName)) {
                $reasons[] = 'Nom complet identique';
            }

            return [
                'candidate' => $existing,
                'reasons' => $reasons,
            ];
        })->filter(fn ($row) => !empty($row['reasons']))->values();
    }

    /**
     * Flag a candidate if potential duplicates exist (non-destructive).
     */
    public function evaluateAndFlag(RecruitmentCandidate $candidate): ?RecruitmentCandidate
    {
        $duplicates = $this->findPotentialDuplicates([
            'whatsapp_phone' => $candidate->whatsapp_phone,
            'normalized_phone' => $candidate->normalized_phone,
            'email' => $candidate->email,
            'full_name' => $candidate->full_name,
        ], $candidate->id);

        if ($duplicates->isEmpty()) {
            $candidate->updateQuietly([
                'potential_duplicate_of_id' => null,
                'is_flagged_duplicate' => false,
                'duplicate_reason' => null,
            ]);

            return null;
        }

        $first = $duplicates->first();
        $candidate->updateQuietly([
            'potential_duplicate_of_id' => $first['candidate']->id,
            'is_flagged_duplicate' => true,
            'duplicate_reason' => implode(' · ', $first['reasons']),
        ]);

        return $first['candidate'];
    }
}
