<!doctype html>
<html lang="ca"><body style="font-family:Arial,sans-serif;color:#1d232b;line-height:1.5">
@php $confirmed = $appointment->status === \App\Models\Appointment::STATUS_CONFIRMED; @endphp
<h1 style="font-size:20px;color:#0b2a4a">La teva cita ha estat {{ $confirmed ? 'confirmada' : 'cancel·lada' }}</h1>
<p>Hola, {{ $appointment->customer->name }}.</p>
@if($confirmed)
  <p>T'esperem el <strong>{{ $appointment->date->format('d/m/Y') }} a les {{ $appointment->time }}</strong> amb el vehicle {{ $appointment->vehicle->plate }}.</p>
@else
  <p>Lamentem informar-te que hem hagut de cancel·lar la cita del {{ $appointment->date->format('d/m/Y') }} a les {{ $appointment->time }}. Pots demanar-ne una de nova des de la nostra web o trucant-nos.</p>
@endif
<p><strong>Codi de la cita:</strong> {{ $appointment->reference }} · <strong>Servei:</strong> {{ $appointment->service->name }}</p>
@include('emails._footer')
</body></html>
