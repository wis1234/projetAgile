<?php

namespace App\Services\Recruitment;

use App\Models\RecruitmentCandidate;
use App\Models\RecruitmentDocument;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class CvExtractionService
{
    public function __construct(
        protected GeoClassificationService $geoService,
        protected PhoneNormalizerService $phoneNormalizer
    ) {}

    /**
     * Extract structured candidate fields from an uploaded CV/document.
     * NEVER modifies the original document and NEVER auto-rejects candidates.
     * Uses an external Python/OCR microservice when configured, otherwise falls back
     * to a safe local text/heuristic parser for PDF/DOCX/TXT.
     */
    public function extract(RecruitmentDocument $document): RecruitmentDocument
    {
        $document->update([
            'extraction_status' => RecruitmentDocument::EXTRACTION_PROCESSING,
            'extraction_error' => null,
        ]);

        try {
            $disk = Storage::disk($document->storage_disk ?: 'local');
            if (!$disk->exists($document->storage_path)) {
                throw new \RuntimeException('Le fichier original est introuvable sur le disque de stockage.');
            }

            $externalUrl = config('services.recruitment.extraction_url');
            if (!empty($externalUrl)) {
                $result = $this->callExternalOcrService($document, $disk->path($document->storage_path), $externalUrl);
                $provider = 'external_python_ocr';
            } else {
                $rawText = $this->extractLocalText($document, $disk->path($document->storage_path));
                $structured = $this->parseStructuredFields($rawText);
                $result = [
                    'raw_text' => $rawText,
                    'structured' => $structured,
                    'needs_ocr' => $rawText === '' && in_array(strtolower((string) $document->extension), ['pdf', 'jpg', 'jpeg', 'png', 'doc'], true),
                ];
                $provider = 'local_heuristic_v1';
            }

            $structuredData = $result['structured'] ?? [];
            $structuredData['_meta'] = [
                'provider' => $provider,
                'needs_ocr' => (bool) ($result['needs_ocr'] ?? false),
                'requires_manual_verification' => true,
                'extracted_at' => now()->toIso8601String(),
                'note' => ($result['needs_ocr'] ?? false)
                    ? 'Ce document nécessite un service OCR / Python externe pour une extraction complète.'
                    : 'Les informations extraites doivent être vérifiées manuellement avant validation.',
            ];

            $document->update([
                'extraction_status' => RecruitmentDocument::EXTRACTION_COMPLETED,
                'extraction_provider' => $provider,
                'extracted_text' => $result['raw_text'] !== '' ? mb_substr((string) $result['raw_text'], 0, 50000) : null,
                'extracted_data' => $structuredData,
                'extracted_at' => now(),
                'verification_status' => RecruitmentDocument::VERIFICATION_UNVERIFIED,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Recruitment document extraction failed', [
                'document_id' => $document->id,
                'error' => $e->getMessage(),
            ]);

            $document->update([
                'extraction_status' => RecruitmentDocument::EXTRACTION_FAILED,
                'extraction_error' => $e->getMessage(),
                'extracted_at' => now(),
            ]);
        }

        return $document->fresh();
    }

    /**
     * Call a future Python CV parsing / OCR HTTP microservice.
     * Expected JSON response: { "raw_text": "...", "structured": { ... }, "needs_ocr": false }
     */
    protected function callExternalOcrService(RecruitmentDocument $document, string $absolutePath, string $url): array
    {
        $token = config('services.recruitment.extraction_token');
        $timeout = (int) config('services.recruitment.extraction_timeout', 45);

        $request = Http::timeout($timeout)->acceptJson();
        if (!empty($token)) {
            $request = $request->withToken($token);
        }

        $response = $request
            ->attach('file', file_get_contents($absolutePath), $document->original_filename)
            ->post($url, [
                'document_id' => $document->id,
                'document_type' => $document->document_type,
                'mime_type' => $document->mime_type,
                'extension' => $document->extension,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Le service OCR externe a répondu avec le statut HTTP ' . $response->status());
        }

        $payload = $response->json();

        return [
            'raw_text' => (string) ($payload['raw_text'] ?? $payload['text'] ?? ''),
            'structured' => is_array($payload['structured'] ?? null)
                ? $payload['structured']
                : $this->parseStructuredFields((string) ($payload['raw_text'] ?? $payload['text'] ?? '')),
            'needs_ocr' => (bool) ($payload['needs_ocr'] ?? false),
        ];
    }

    /**
     * Best-effort local text extraction without external binaries.
     * Supports DOCX XML natively and basic plain-text extraction.
     * Scanned PDFs / images / legacy DOC gracefully defer to external OCR service.
     */
    protected function extractLocalText(RecruitmentDocument $document, string $absolutePath): string
    {
        $ext = strtolower((string) $document->extension);

        if ($ext === 'docx' && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($absolutePath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();
                if ($xml !== false) {
                    $xml = str_replace(['</w:p>', '</w:tr>', '<w:tab/>', '<w:br/>'], ["\n", "\n", "\t", "\n"], $xml);
                    $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
                    return trim(preg_replace("/[ \t]+/", ' ', $text) ?? '');
                }
            }
        }

        if ($ext === 'pdf') {
            $content = @file_get_contents($absolutePath);
            if ($content !== false && preg_match_all('/\(([^()]{3,200})\)\s*Tj/u', $content, $matches)) {
                $joined = implode(' ', $matches[1]);
                $cleaned = trim(preg_replace('/\s+/', ' ', $joined) ?? '');
                if (mb_strlen($cleaned) >= 30 && preg_match('/[a-zA-Zéèêàùôîç]{4,}/u', $cleaned)) {
                    return $cleaned;
                }
            }
        }

        return '';
    }

    /**
     * Parse structured candidate fields from raw CV text using safe heuristics.
     * Returned fields are suggestions only — always manually verified.
     */
    public function parseStructuredFields(string $text): array
    {
        if (trim($text) === '') {
            return [
                'email' => null,
                'whatsapp_phone' => null,
                'education_level' => null,
                'field_of_study' => null,
                'languages_spoken' => [],
                'detected_communes' => [],
                'commune_residence' => null,
                'department' => null,
                'has_survey_experience' => null,
                'survey_keywords' => [],
            ];
        }

        // Email
        $email = null;
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m)) {
            $email = strtolower($m[0]);
        }

        // Phone (Benin & international)
        $phone = null;
        if (preg_match('/(?:\+?229[\s\-]?)?(?:01[\s\-]?)?(?:[24569]\d[\s\-]?\d{2}[\s\-]?\d{2}[\s\-]?\d{2})/', $text, $m)) {
            $phone = trim($m[0]);
        }

        // Education level (highest keyword matched)
        $education = null;
        $eduPatterns = [
            'Doctorat / PhD' => '/\b(doctorat|phd|ph\.d)\b/iu',
            'BAC+5 (Master/Ingénieur)' => '/\b(master|bac\s*\+\s*5|ingénieur|ingenieur|m2|dess|dea)\b/iu',
            'BAC+4 (Maîtrise)' => '/\b(maîtrise|maitrise|bac\s*\+\s*4|m1)\b/iu',
            'BAC+3 (Licence)' => '/\b(licence|bachelor|bac\s*\+\s*3|l3)\b/iu',
            'BAC+2 (BTS/DUT/DEUG)' => '/\b(bts|dut|deug|bac\s*\+\s*2)\b/iu',
            'BAC' => '/\b(baccalauréat|baccalaureat|bac)\b/iu',
            'BEPC' => '/\b(bepc)\b/iu',
        ];
        foreach ($eduPatterns as $label => $pattern) {
            if (preg_match($pattern, $text)) {
                $education = $label;
                break;
            }
        }

        // Languages
        $languages = [];
        $langPatterns = [
            'Français' => '/\b(français|francais|french)\b/iu',
            'Anglais' => '/\b(anglais|english)\b/iu',
            'Fon' => '/\b(fon|fongbe|fongbé)\b/iu',
            'Yoruba / Nagot' => '/\b(yoruba|nagot|nago)\b/iu',
            'Goun' => '/\b(goun|gungbe)\b/iu',
            'Mina' => '/\b(mina|gengbe)\b/iu',
            'Adja' => '/\b(adja|aja)\b/iu',
            'Bariba / Baatonum' => '/\b(bariba|baatonum|baatonu)\b/iu',
            'Dendi' => '/\b(dendi)\b/iu',
            'Ditammari' => '/\b(ditammari|otammari)\b/iu',
            'Peulh / Fulfulde' => '/\b(peulh|peul|fulfulde|fulani)\b/iu',
        ];
        foreach ($langPatterns as $label => $pattern) {
            if (preg_match($pattern, $text)) {
                $languages[] = $label;
            }
        }

        // Survey / data collection keywords
        $surveyKeywords = [];
        $surveyMap = ['enquête' => 'enquête', 'enquete' => 'enquête', 'collecte de données' => 'collecte de données', 'collecte' => 'collecte', 'kobo' => 'KoboToolbox', 'odk' => 'ODK', 'cspro' => 'CSPro', 'sondage' => 'sondage', 'agent enquêteur' => 'agent enquêteur', 'enqueteur' => 'enquêteur', 'recensement' => 'recensement', 'spss' => 'SPSS', 'stata' => 'Stata', 'capi' => 'CAPI'];
        $lower = mb_strtolower($text);
        foreach ($surveyMap as $needle => $label) {
            if (str_contains($lower, $needle)) {
                $surveyKeywords[] = $label;
            }
        }
        $surveyKeywords = array_values(array_unique($surveyKeywords));

        // Detect Benin communes in text
        $detectedCommunes = $this->geoService->detectCommunesInText($text);
        $singleCommune = count($detectedCommunes) === 1 ? $detectedCommunes[0] : null;

        return [
            'email' => $email,
            'whatsapp_phone' => $phone,
            'normalized_phone' => $this->phoneNormalizer->normalize($phone),
            'education_level' => $education,
            'field_of_study' => null,
            'languages_spoken' => $languages,
            'detected_communes' => $detectedCommunes,
            'commune_residence' => $singleCommune['name'] ?? null,
            'department' => $singleCommune['department'] ?? null,
            'suggested_zone_id' => $singleCommune['zone_id'] ?? null,
            'has_survey_experience' => !empty($surveyKeywords),
            'survey_keywords' => $surveyKeywords,
        ];
    }

    /**
     * Apply manually verified extracted fields onto a candidate (never overwrites with nulls).
     */
    public function applyVerifiedFields(RecruitmentDocument $document, RecruitmentCandidate $candidate, array $fields, int $userId): void
    {
        $allowed = [
            'full_name', 'whatsapp_phone', 'email', 'gender',
            'commune_residence', 'department', 'preferred_zone_id',
            'education_level', 'field_of_study', 'professional_experience',
            'survey_experience', 'has_survey_experience', 'languages_spoken',
        ];

        $updates = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $fields) && $fields[$key] !== null && $fields[$key] !== '') {
                $updates[$key] = $fields[$key];
            }
        }

        if (isset($updates['whatsapp_phone'])) {
            $updates['normalized_phone'] = $this->phoneNormalizer->normalize($updates['whatsapp_phone']);
        }

        if (isset($updates['commune_residence']) || isset($updates['department'])) {
            $geo = $this->geoService->classify(
                $updates['commune_residence'] ?? $candidate->commune_residence,
                $updates['department'] ?? $candidate->department
            );
            $updates['commune_id'] = $geo['commune_id'];
            $updates['geo_verification_needed'] = $geo['geo_verification_needed'];
            $updates['geo_verification_note'] = $geo['geo_verification_note'];
            if (empty($candidate->assigned_zone_id) && !empty($geo['suggested_zone_id'])) {
                $updates['assigned_zone_id'] = $geo['suggested_zone_id'];
            }
        }

        if (!empty($updates)) {
            $candidate->update($updates);
        }

        $document->update([
            'verification_status' => RecruitmentDocument::VERIFICATION_VERIFIED,
            'verified_by' => $userId,
            'verified_at' => now(),
        ]);
    }
}
