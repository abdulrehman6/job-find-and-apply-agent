<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RunLog extends Model
{
    protected $fillable = [
        'type',
        'status',
        'started_at',
        'finished_at',
        'stats',
        'error',
        'dry_run',
        'source_filter',
    ];

    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'stats' => 'array',
            'dry_run' => 'boolean',
        ];
    }

    public function listings(): HasMany
    {
        return $this->hasMany(JobListing::class);
    }
}
