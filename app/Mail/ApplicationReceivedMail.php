<?php

namespace App\Mail;

use App\Models\CareerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationReceivedMail extends Mailable implements ShouldQueue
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
        return new Envelope(subject: 'Votre candidature a été reçue');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.careers.received');
    }
}
