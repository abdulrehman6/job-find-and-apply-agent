<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiCall extends Model
{
    protected $fillable = [
        'job_listing_id',
        'provider',
        'model',
        'prompt_version',
        'tokens_in',
        'tokens_out',
        'latency_ms',
        'cost_estimate',
        'status',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'tokens_in' => 'integer',
            'tokens_out' => 'integer',
            'latency_ms' => 'integer',
            'cost_estimate' => 'float',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }
}
