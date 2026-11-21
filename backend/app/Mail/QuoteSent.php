<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Correu al client amb el detall del pressupost quan el taller el marca com a enviat. */
class QuoteSent extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Quote $quote)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'El teu pressupost ' . $this->quote->reference);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.quote-sent');
    }
}
