<?php

namespace App\Mail;

use App\Models\CareerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewCareerApplicationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $tries = 3;

    public function __construct(public CareerApplication $application)
    {
        $this->afterCommit();
        $this->mailer(config('careers.mailer'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nouvelle candidature Intercocina', replyTo: [new Address($this->application->email, $this->application->full_name)]);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.careers.new');
    }

    public function attachments(): array
    {
        if (! $this->application->cv_path) {
            return [];
        }

        return [Attachment::fromStorageDisk('careers', $this->application->cv_path)->as('CV.'.pathinfo($this->application->cv_path, PATHINFO_EXTENSION))];
    }
}
