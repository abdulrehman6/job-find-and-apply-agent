<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\RunLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RunFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RunLog $run) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'JobPilot run failed');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.run-failed');
    }
}
