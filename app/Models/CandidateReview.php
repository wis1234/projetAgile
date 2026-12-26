<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateReview extends Model
{
    protected $fillable = [
        'candidate_id',
        'application_id',
        'reviewer_id',
        'action',
        'previous_status',
        'new_status',
        'validation_decision',
        'comment',
        'changes',
    ];

    protected $casts = [
        'changes' => 'array',
    ];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(RecruitmentCandidate::class, 'candidate_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(RecruitmentIntakeApplication::class, 'application_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
