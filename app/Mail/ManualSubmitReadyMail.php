<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\JobListing;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ManualSubmitReadyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public JobListing $listing) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Ready to submit: '.$this->listing->title);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.manual');
    }
}
