<?php

namespace App\Services;

use App\Mail\AppointmentReceived;
use App\Mail\AppointmentStatusChanged;
use App\Mail\QuoteSent;
use App\Models\Appointment;
use App\Models\Quote;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Avisos per correu als clients. Un error d'enviament mai ha de trencar l'operació
 * principal (reservar, canviar un estat): es registra al log i es continua.
 */
class Notifier
{
    public function appointmentReceived(Appointment $appointment): void
    {
        $appointment->loadMissing(['customer', 'vehicle', 'service']);
        $this->send($appointment->customer->email, new AppointmentReceived($appointment));
    }

    public function appointmentStatusChanged(Appointment $appointment): void
    {
        $appointment->loadMissing(['customer', 'vehicle', 'service']);
        $this->send($appointment->customer->email, new AppointmentStatusChanged($appointment));
    }

    public function quoteSent(Quote $quote): void
    {
        $quote->loadMissing(['customer', 'vehicle', 'lines']);
        $this->send($quote->customer->email, new QuoteSent($quote));
    }

    private function send(string $to, Mailable $mail): void
    {
        try {
            Mail::to($to)->send($mail);
        } catch (Throwable $e) {
            Log::warning('No s\'ha pogut enviar el correu ' . $mail::class . ': ' . $e->getMessage());
        }
    }
}
