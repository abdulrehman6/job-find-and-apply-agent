<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, int|string>  $stats
     */
    public function __construct(public array $stats) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'JobPilot daily digest');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.digest');
    }
}
