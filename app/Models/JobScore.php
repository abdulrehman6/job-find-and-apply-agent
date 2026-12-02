<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApplyMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobScore extends Model
{
    protected $fillable = [
        'job_listing_id',
        'score',
        'fit',
        'matched_skills',
        'missing_skills',
        'why',
        'cover_letter',
        'apply_method',
        'deal_breakers',
        'prompt_version',
        'provider',
        'model',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'fit' => 'boolean',
            'matched_skills' => 'array',
            'missing_skills' => 'array',
            'deal_breakers' => 'array',
            'apply_method' => ApplyMethod::class,
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }
}
