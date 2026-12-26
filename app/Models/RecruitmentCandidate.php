<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class RecruitmentCandidate extends Model
{
    use SoftDeletes;

    public const STATUS_NEW = 'new';
    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_SHORTLISTED = 'shortlisted';
    public const STATUS_INCOMPLETE = 'incomplete';
    public const STATUS_FLAGGED = 'flagged';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_WITHDRAWN = 'withdrawn';

    public const VALIDATION_PENDING = 'pending';
    public const VALIDATION_VERIFIED = 'verified';
    public const VALIDATION_NEEDS_VERIFICATION = 'needs_verification';
    public const VALIDATION_FLAGGED = 'flagged';
    public const VALIDATION_INCOMPLETE = 'incomplete';

    public const STATUS_LABELS = [
        self::STATUS_NEW => 'Nouvelle',
        self::STATUS_PENDING_REVIEW => 'En attente de revue',
        self::STATUS_UNDER_REVIEW => 'En cours d’examen',
        self::STATUS_VALIDATED => 'Validée',
        self::STATUS_SHORTLISTED => 'Présélectionnée',
        self::STATUS_INCOMPLETE => 'Incomplète',
        self::STATUS_FLAGGED => 'Signalée',
        self::STATUS_REJECTED => 'Rejetée',
        self::STATUS_WITHDRAWN => 'Retirée',
    ];

    public const VALIDATION_LABELS = [
        self::VALIDATION_PENDING => 'En attente',
        self::VALIDATION_VERIFIED => 'Vérifiée',
        self::VALIDATION_NEEDS_VERIFICATION => 'À vérifier',
        self::VALIDATION_FLAGGED => 'Signalée',
        self::VALIDATION_INCOMPLETE => 'Incomplète',
    ];

    public const EDUCATION_LEVELS = [
        'BEPC',
        'BAC',
        'BAC+1',
        'BAC+2 (BTS/DUT/DEUG)',
        'BAC+3 (Licence)',
        'BAC+4 (Maîtrise)',
        'BAC+5 (Master/Ingénieur)',
        'Doctorat / PhD',
        'Autre',
    ];

    public const LANGUAGES = [
        'Français',
        'Fon',
        'Yoruba / Nagot',
        'Goun',
        'Mina',
        'Adja',
        'Bariba / Baatonum',
        'Dendi',
        'Ditammari',
        'Peulh / Fulfulde',
        'Anglais',
        'Autre',
    ];

    protected $fillable = [
        'candidate_code',
        'full_name',
        'whatsapp_phone',
        'normalized_phone',
        'email',
        'gender',
        'application_date',
        'commune_residence',
        'department',
        'commune_id',
        'preferred_zone_id',
        'preferred_zone_text',
        'assigned_zone_id',
        'geo_verification_needed',
        'geo_verification_note',
        'education_level',
        'field_of_study',
        'professional_experience',
        'experience_years',
        'survey_experience',
        'has_survey_experience',
        'languages_spoken',
        'original_whatsapp_message',
        'source',
        'application_status',
        'validation_status',
        'internal_comments',
        'potential_duplicate_of_id',
        'is_flagged_duplicate',
        'duplicate_reason',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'application_date' => 'date',
        'languages_spoken' => 'array',
        'has_survey_experience' => 'boolean',
        'experience_years' => 'integer',
        'geo_verification_needed' => 'boolean',
        'is_flagged_duplicate' => 'boolean',
        'verified_at' => 'datetime',
    ];

    protected $appends = [
        'application_status_label',
        'validation_status_label',
    ];

    public static function generateCandidateCode(): string
    {
        $year = now()->format('Y');
        $prefix = "CKD-{$year}-";
        $last = static::withTrashed()
            ->where('candidate_code', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('candidate_code');

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        do {
            $code = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = static::withTrashed()->where('candidate_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    public function getApplicationStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->application_status] ?? (string) $this->application_status;
    }

    public function getValidationStatusLabelAttribute(): string
    {
        return self::VALIDATION_LABELS[$this->validation_status] ?? (string) $this->validation_status;
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(RecruitmentCommune::class, 'commune_id');
    }

    public function preferredZone(): BelongsTo
    {
        return $this->belongsTo(RecruitmentZone::class, 'preferred_zone_id');
    }

    public function assignedZone(): BelongsTo
    {
        return $this->belongsTo(RecruitmentZone::class, 'assigned_zone_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'potential_duplicate_of_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(RecruitmentIntakeApplication::class, 'candidate_id')->latest('applied_at');
    }

    public function latestApplication(): HasOne
    {
        return $this->hasOne(RecruitmentIntakeApplication::class, 'candidate_id')->latestOfMany('applied_at');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RecruitmentDocument::class, 'candidate_id')->latest();
    }

    public function cvDocument(): HasOne
    {
        return $this->hasOne(RecruitmentDocument::class, 'candidate_id')
            ->where('document_type', RecruitmentDocument::TYPE_CV)
            ->latestOfMany();
    }

    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'candidate_id')->orderBy('received_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CandidateReview::class, 'candidate_id')->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function computeCompletenessScore(): int
    {
        $fields = [
            $this->full_name,
            $this->whatsapp_phone,
            $this->email,
            $this->commune_residence,
            $this->department,
            $this->preferred_zone_id ?: $this->preferred_zone_text,
            $this->education_level,
            $this->field_of_study,
            $this->professional_experience,
            $this->survey_experience,
            !empty($this->languages_spoken),
            $this->documents()->where('document_type', RecruitmentDocument::TYPE_CV)->exists(),
        ];

        $filled = 0;
        foreach ($fields as $value) {
            if (is_bool($value)) {
                if ($value) {
                    $filled++;
                }
            } elseif (filled($value)) {
                $filled++;
            }
        }

        return (int) round(($filled / count($fields)) * 100);
    }
}
