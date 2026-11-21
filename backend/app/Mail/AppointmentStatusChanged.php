<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Correu al client quan el taller confirma o cancel·la la cita. */
class AppointmentStatusChanged extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment)
    {
    }

    public function envelope(): Envelope
    {
        $what = $this->appointment->status === Appointment::STATUS_CONFIRMED ? 'confirmada' : 'cancel·lada';

        return new Envelope(subject: 'La teva cita ' . $this->appointment->reference . ' ha estat ' . $what);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.appointment-status');
    }
}
