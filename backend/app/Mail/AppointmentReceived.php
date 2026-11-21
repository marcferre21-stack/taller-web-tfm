<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Correu al client: hem rebut la sol·licitud de cita (queda pendent de confirmació). */
class AppointmentReceived extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Hem rebut la teva sol·licitud de cita (' . $this->appointment->reference . ')');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.appointment-received');
    }
}
