<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\JobStatus;
use Database\Factories\JobListingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobListing extends Model
{
    /** @use HasFactory<JobListingFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'company',
        'location',
        'work_type',
        'description',
        'job_link',
        'link_hash',
        'apply_email',
        'source',
        'posted_at',
        'status',
        'run_log_id',
        'skip_reason',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'status' => JobStatus::class,
        ];
    }

    public function runLog(): BelongsTo
    {
        return $this->belongsTo(RunLog::class);
    }

    public function score(): HasOne
    {
        return $this->hasOne(JobScore::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }

    public function application(): HasOne
    {
        return $this->hasOne(JobApplication::class);
    }
}
