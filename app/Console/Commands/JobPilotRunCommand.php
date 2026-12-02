<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\RunStatus;
use App\Services\RunOrchestrator;
use App\Support\Text;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class JobPilotRunCommand extends Command
{
    protected $signature = 'jobpilot:run
        {--dry-run : Force dry-run so employer emails are not sent}
        {--source= : Limit discovery to one source}
        {--once : Process a single batch and exit}
        {--resume : Continue an in-progress run, or exit if none exists}
        {--batch=5 : Tasks to process in each batch}';

    protected $description = 'Find jobs, score them, and queue approval emails';

    public function handle(RunOrchestrator $orchestrator): int
    {
        try {
            $run = $orchestrator->active();
            if ($this->option('resume') && $run === null) {
                $this->info('No discovery run is in progress.');

                return self::SUCCESS;
            }

            if ($run === null) {
                $source = $this->option('source');
                $run = $orchestrator->start(is_string($source) && $source !== '' ? $source : null, (bool) $this->option('dry-run'));
                $this->info('Started run #'.$run->id.($run->dry_run ? ' (dry-run).' : '.'));
            }

            $batch = max(1, (int) $this->option('batch'));
            do {
                $run = $orchestrator->tick($run, $batch);
                $this->line('Run #'.$run->id.' status: '.$run->status->value);
                if ($this->option('once') || $run->status !== RunStatus::Running) {
                    break;
                }
            } while (true);

            if (! $this->option('once') && config('queue.default') !== 'sync') {
                Artisan::call('queue:work', [
                    '--stop-when-empty' => true,
                    '--max-jobs' => 20,
                    '--max-time' => 50,
                    '--tries' => 2,
                ]);
                $this->line(trim(Artisan::output()));
            }

            return $run->status === RunStatus::Failed ? self::FAILURE : self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error(Text::redact($exception->getMessage()));

            return self::FAILURE;
        }
    }
}
