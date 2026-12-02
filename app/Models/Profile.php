<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $fillable = [
        'user_id',
        'full_name',
        'headline',
        'location',
        'years_experience',
        'skills',
        'target_titles',
        'target_locations',
        'projects',
        'min_match_score',
        'deal_breakers',
        'cv_path',
        'cv_original_name',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'target_titles' => 'array',
            'target_locations' => 'array',
            'projects' => 'array',
            'deal_breakers' => 'array',
            'years_experience' => 'integer',
            'min_match_score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPromptArray(): array
    {
        return [
            'name' => $this->full_name,
            'headline' => $this->headline,
            'location' => $this->location,
            'years_experience' => $this->years_experience,
            'skills' => $this->skills,
            'target_titles' => $this->target_titles,
            'target_locations' => $this->target_locations,
            'projects' => $this->projects,
            'deal_breakers' => $this->deal_breakers,
            'min_match_score' => $this->min_match_score,
        ];
    }
}
