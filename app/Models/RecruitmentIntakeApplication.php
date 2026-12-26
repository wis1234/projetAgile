<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RecruitmentIntakeApplication extends Model
{
    use SoftDeletes;

    protected $table = 'recruitment_intake_applications';

    protected $fillable = [
        'reference_code',
        'candidate_id',
        'recruitment_id',
        'source',
        'external_reference',
        'applied_at',
        'status',
        'validation_status',
        'original_message',
        'completeness_score',
        'needs_manual_review',
        'auto_rejected',
        'reviewer_notes',
        'reviewed_by',
        'reviewed_at',
        'metadata',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
        'completeness_score' => 'integer',
        'needs_manual_review' => 'boolean',
        'auto_rejected' => 'boolean',
        'reviewed_at' => 'datetime',
        'metadata' => 'array',
    ];

    public static function generateReferenceCode(): string
    {
        $year = now()->format('Y');
        $prefix = "APP-{$year}-";
        $last = static::withTrashed()
            ->where('reference_code', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('reference_code');

        $next = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        do {
            $code = $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $exists = static::withTrashed()->where('reference_code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(RecruitmentCandidate::class, 'candidate_id');
    }

    public function recruitment(): BelongsTo
    {
        return $this->belongsTo(Recruitment::class, 'recruitment_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RecruitmentDocument::class, 'application_id');
    }

    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'application_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CandidateReview::class, 'application_id')->latest();
    }
}
