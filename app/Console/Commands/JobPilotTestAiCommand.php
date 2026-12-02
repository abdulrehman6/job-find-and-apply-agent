<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Ai\AiManager;
use App\Support\Text;
use Illuminate\Console\Command;
use Throwable;

class JobPilotTestAiCommand extends Command
{
    protected $signature = 'jobpilot:test-ai';

    protected $description = 'Send a tiny JSON prompt to the configured LLM provider';

    public function handle(AiManager $ai): int
    {
        try {
            $result = $ai->ping();
        } catch (Throwable $exception) {
            $this->error(Text::redact($exception->getMessage()));

            return self::FAILURE;
        }

        $this->line('Provider: '.$result['provider']);
        $this->line('OK: '.($result['ok'] ? 'yes' : 'no'));
        $this->line($result['text']);

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
