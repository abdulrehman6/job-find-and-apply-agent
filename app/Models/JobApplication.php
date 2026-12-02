<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $table = 'applications';

    protected $fillable = [
        'job_listing_id',
        'channel',
        'to_email',
        'subject',
        'body',
        'status',
        'sent_at',
        'error',
        'dry_run',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'sent_at' => 'datetime',
            'dry_run' => 'boolean',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class, 'job_listing_id');
    }
}
