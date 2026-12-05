<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\JobData;
use App\Enums\JobStatus;
use App\Enums\RunStatus;
use App\Mail\RunFailedMail;
use App\Models\JobListing;
use App\Models\Profile;
use App\Models\RunLog;
use App\Services\JobSources\SourceRegistry;
use App\Support\LinkHasher;
use App\Support\Text;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RunOrchestrator
{
    public function __construct(
        private readonly SettingsStore $settings,
        private readonly SourceRegistry $sources,
        private readonly RelevanceFilter $relevance,
        private readonly JobScoringService $scoring,
    ) {}

    public function active(): ?RunLog
    {
        return RunLog::query()->where('status', RunStatus::Running)->latest('id')->first();
    }

    public function start(?string $source, bool $dryRun): RunLog
    {
        if (Profile::query()->doesntExist()) {
            throw new \RuntimeException('No profile is stored. Open Profile and save your details, or run the seeder.');
        }

        if ($source !== null && ! array_key_exists($source, $this->sources->all())) {
            throw new \InvalidArgumentException('Unknown source ['.$source.'].');
        }

        $enabled = $this->settings->get('sources', []);
        $queries = $this->settings->stringList('queries', ['AI developer']);
        $names = $source ? [$source] : array_keys($this->sources->all());
        $tasks = [];

        foreach ($names as $name) {
            if (is_array($enabled) && array_key_exists($name, $enabled) && ! $enabled[$name]) {
                continue;
            }
            if (in_array($name, ['remotive', 'remoteok', 'wwr'], true)) {
                $tasks[] = ['type' => 'fetch', 'source' => $name, 'query' => '*', 'done' => false];
                continue;
            }
            foreach ($queries as $query) {
                $tasks[] = ['type' => 'fetch', 'source' => $name, 'query' => $query, 'done' => false];
            }
        }

        return RunLog::query()->create([
            'type' => 'discovery',
            'status' => RunStatus::Running,
            'started_at' => now(),
            'dry_run' => $dryRun || $this->settings->bool('dry_run', true),
            'source_filter' => $source,
            'stats' => $this->emptyStats($tasks),
        ]);
    }

    public function tick(RunLog $run, int $batch): RunLog
    {
        $lock = Cache::lock('jobpilot-run-'.$run->id, 90);
        if (! $lock->get()) {
            return $run->fresh() ?? $run;
        }

        try {
            $stats = $run->stats ?? $this->emptyStats([]);
            $processed = 0;

            while ($processed < $batch) {
                $index = $this->nextIndex($stats['tasks'] ?? []);
                if ($index === null) {
                    $run->status = RunStatus::Success;
                    $run->finished_at = now();
                    $run->stats = $stats;
                    $run->save();

                    return $run;
                }

                $stats = $this->execute($run, $stats, $index);
                $processed++;
                $run->stats = $stats;
                $run->save();
            }

            return $run->fresh() ?? $run;
        } catch (Throwable $exception) {
            $run->status = RunStatus::Failed;
            $run->finished_at = now();
            $run->error = Text::redact($exception->getMessage());
            $run->save();
            $this->notify($run);

            return $run;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $tasks
     * @return array<string, mixed>
     */
    private function emptyStats(array $tasks): array
    {
        return [
            'tasks' => $tasks,
            'found' => 0,
            'inserted' => 0,
            'duplicates' => 0,
            'stale' => 0,
            'irrelevant' => 0,
            'scored' => 0,
            'pending_approval' => 0,
            'skipped' => 0,
            'failed_sources' => [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $tasks
     */
    private function nextIndex(array $tasks): ?int
    {
        foreach ($tasks as $index => $task) {
            if (! ($task['done'] ?? false)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return array<string, mixed>
     */
    private function execute(RunLog $run, array $stats, int $index): array
    {
        $task = $stats['tasks'][$index];
        try {
            if (($task['type'] ?? '') === 'score') {
                $listing = JobListing::query()->find($task['id'] ?? 0);
                if ($listing) {
                    $this->scoring->score($listing);
                    $stats['scored']++;
                    $fresh = $listing->fresh();
                    if ($fresh?->status === JobStatus::PendingApproval) {
                        $stats['pending_approval']++;
                    } else {
                        $stats['skipped']++;
                    }
                }
            } else {
                $stats = $this->fetch($run, $stats, (string) $task['source'], (string) $task['query']);
            }
        } catch (Throwable $exception) {
            $stats['failed_sources'][] = [
                'source' => $task['source'] ?? 'score',
                'query' => $task['query'] ?? null,
                'error' => Text::redact($exception->getMessage()),
            ];
        }

        $stats['tasks'][$index]['done'] = true;

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return array<string, mixed>
     */
    private function fetch(RunLog $run, array $stats, string $source, string $query): array
    {
        $profile = Profile::query()->firstOrFail();
        $jobs = $this->sources->get($source)->fetch($query);
        $days = PostingAge::totalDays(
            $this->settings->int('max_posting_age_weeks', 0),
            $this->settings->int('max_posting_age_days', (int) config('jobpilot.max_posting_age_days', 7)),
        );
        if ($days < 1) {
            $days = 7;
        }

        foreach ($jobs as $job) {
            $stats['found']++;
            if ($job->postedAt && $job->postedAt->lt(now()->subDays($days))) {
                $this->insert($run, $job, JobStatus::Skipped, 'stale');
                $stats['stale']++;
                continue;
            }
            if (! $this->relevance->relevant($profile, $job->title, $job->description)) {
                $this->insert($run, $job, JobStatus::Skipped, 'irrelevant');
                $stats['irrelevant']++;
                continue;
            }

            $listing = $this->insert($run, $job, JobStatus::New, null);
            if ($listing === null) {
                $stats['duplicates']++;
                continue;
            }

            $stats['inserted']++;
            $stats['tasks'][] = [
                'type' => 'score',
                'id' => $listing->id,
                'source' => $source,
                'done' => false,
            ];
        }

        return $stats;
    }

    private function insert(RunLog $run, JobData $job, JobStatus $status, ?string $reason): ?JobListing
    {
        $hash = LinkHasher::hash($job->jobLink);
        if (JobListing::query()->where('link_hash', $hash)->exists()) {
            return null;
        }

        try {
            return JobListing::query()->create([
                'title' => $job->title,
                'company' => $job->company,
                'location' => $job->location,
                'work_type' => $job->workType,
                'description' => $job->description,
                'job_link' => $job->jobLink,
                'link_hash' => $hash,
                'apply_email' => $job->applyEmail,
                'source' => $job->source,
                'posted_at' => $job->postedAt,
                'status' => $status,
                'run_log_id' => $run->id,
                'skip_reason' => $reason,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }

    private function notify(RunLog $run): void
    {
        try {
            $email = $this->settings->get('notify_email');
            if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            Mail::to($email)->send(new RunFailedMail($run));
        } catch (Throwable) {
            // A notification failure must not hide the original run error.
        }
    }
}
