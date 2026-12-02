<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\JobListing;
use App\Models\Profile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmployerApplicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public JobListing $listing, public Profile $profile) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Application for '.$this->listing->title.' — '.$this->profile->full_name);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.employer');
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if (! $this->profile->cv_path) {
            return [];
        }

        return [
            Attachment::fromStorageDisk('private', $this->profile->cv_path)
                ->as($this->profile->cv_original_name ?: 'cv.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
