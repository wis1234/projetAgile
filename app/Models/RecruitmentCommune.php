<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecruitmentCommune extends Model
{
    protected $fillable = [
        'zone_id',
        'department',
        'name',
        'slug',
        'aliases',
        'is_active',
    ];

    protected $casts = [
        'aliases' => 'array',
        'is_active' => 'boolean',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(RecruitmentZone::class, 'zone_id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(RecruitmentCandidate::class, 'commune_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('department')->orderBy('name');
    }
}
