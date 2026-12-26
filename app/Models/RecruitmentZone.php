<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecruitmentZone extends Model
{
    protected $fillable = [
        'name',
        'code',
        'description',
        'color',
        'target_quota',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'target_quota' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function communes(): HasMany
    {
        return $this->hasMany(RecruitmentCommune::class, 'zone_id')->orderBy('department')->orderBy('name');
    }

    public function preferredCandidates(): HasMany
    {
        return $this->hasMany(RecruitmentCandidate::class, 'preferred_zone_id');
    }

    public function assignedCandidates(): HasMany
    {
        return $this->hasMany(RecruitmentCandidate::class, 'assigned_zone_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
