<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SettingsStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class JobPilotTestMailCommand extends Command
{
    protected $signature = 'jobpilot:test-mail {email? : Recipient. Defaults to the notify address}';

    protected $description = 'Send a test email through the configured SMTP mailer';

    public function handle(SettingsStore $settings): int
    {
        $email = $this->argument('email');
        if (! is_string($email) || $email === '') {
            $configured = $settings->get('notify_email');
            $email = is_string($configured) && $configured !== '' ? $configured : (string) User::query()->value('email');
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('No valid recipient email is configured.');

            return self::FAILURE;
        }

        Mail::raw('JobPilot can send mail. If you can read this, SMTP is working.', function ($message) use ($email) {
            $message->to($email)->subject('JobPilot test email');
        });

        $this->info('Test email sent to '.$email.'.');

        return self::SUCCESS;
    }
}
