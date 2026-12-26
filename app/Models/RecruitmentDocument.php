<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RecruitmentDocument extends Model
{
    use SoftDeletes;

    public const TYPE_CV = 'cv';
    public const TYPE_DIPLOMA = 'diploma';
    public const TYPE_CERTIFICATE = 'certificate';
    public const TYPE_ID_CARD = 'id_card';
    public const TYPE_COVER_LETTER = 'cover_letter';
    public const TYPE_OTHER = 'other';

    public const TYPE_LABELS = [
        self::TYPE_CV => 'CV',
        self::TYPE_DIPLOMA => 'Diplôme',
        self::TYPE_CERTIFICATE => 'Attestation / Certificat',
        self::TYPE_ID_CARD => 'Pièce d’identité',
        self::TYPE_COVER_LETTER => 'Lettre de motivation',
        self::TYPE_OTHER => 'Autre document',
    ];

    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

    public const EXTRACTION_PENDING = 'pending';
    public const EXTRACTION_QUEUED = 'queued';
    public const EXTRACTION_PROCESSING = 'processing';
    public const EXTRACTION_COMPLETED = 'completed';
    public const EXTRACTION_FAILED = 'failed';
    public const EXTRACTION_SKIPPED = 'skipped';

    public const VERIFICATION_UNVERIFIED = 'unverified';
    public const VERIFICATION_VERIFIED = 'verified';
    public const VERIFICATION_CORRECTED = 'corrected';

    protected $fillable = [
        'candidate_id',
        'application_id',
        'document_type',
        'original_filename',
        'storage_disk',
        'storage_path',
        'mime_type',
        'extension',
        'file_size',
        'sha256_hash',
        'is_original',
        'source',
        'extraction_status',
        'extraction_provider',
        'extracted_text',
        'extracted_data',
        'extraction_error',
        'extracted_at',
        'verification_status',
        'verified_by',
        'verified_at',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'is_original' => 'boolean',
        'extracted_data' => 'array',
        'extracted_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    protected $appends = [
        'document_type_label',
        'file_size_human',
    ];

    public function getDocumentTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->document_type] ?? (string) $this->document_type;
    }

    public function getFileSizeHumanAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes < 1024) {
            return $bytes . ' o';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' Ko';
        }

        return round($bytes / 1048576, 2) . ' Mo';
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(RecruitmentCandidate::class, 'candidate_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(RecruitmentIntakeApplication::class, 'application_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
