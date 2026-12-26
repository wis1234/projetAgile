<?php

namespace App\Services\Recruitment;

class PhoneNormalizerService
{
    /**
     * Normalize a WhatsApp/phone number for reliable matching across formats
     * (handles Benin +229 8-digit legacy and 10-digit 01xxxxxxxx formats).
     */
    public function normalize(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (!$digits) {
            return null;
        }

        // Remove leading international prefix 00
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // Benin local numbers (8 digits or 10 digits starting with 01)
        if (strlen($digits) === 8) {
            return '22901' . $digits;
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '01')) {
            return '229' . $digits;
        }

        // Benin +229 + legacy 8 digits -> canonical +22901XXXXXXXX for matching
        if (strlen($digits) === 11 && str_starts_with($digits, '229')) {
            return '22901' . substr($digits, 3);
        }

        return $digits;
    }

    /**
     * Return alternative equivalent normalized forms (e.g., with/without Benin 01 prefix)
     * so we can match legacy WhatsApp numbers with updated records.
     */
    public function equivalentForms(?string $phone): array
    {
        if (!$phone) {
            return [];
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (!$digits) {
            return [];
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        $forms = array_filter([
            $digits,
            $this->normalize($digits),
        ]);

        // If Benin 13-digit 22901XXXXXXXX, also include 229XXXXXXXX
        $normalized = $this->normalize($digits);
        if ($normalized && strlen($normalized) === 13 && str_starts_with($normalized, '22901')) {
            $forms[] = '229' . substr($normalized, 5);
        }

        return array_values(array_unique($forms));
    }

    public function formatDisplay(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '229') && strlen($digits) >= 11) {
            return '+' . $digits;
        }

        return $phone;
    }
}
