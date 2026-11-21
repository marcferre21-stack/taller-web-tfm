<!doctype html>
<html lang="ca"><body style="font-family:Arial,sans-serif;color:#1d232b;line-height:1.5">
<h1 style="font-size:20px;color:#0b2a4a">Hem rebut la teva sol·licitud de cita</h1>
<p>Hola, {{ $appointment->customer->name }}.</p>
<p>La teva cita queda <strong>pendent de confirmació</strong>. T'avisarem per correu quan el taller la confirmi.</p>
<ul>
  <li><strong>Codi:</strong> {{ $appointment->reference }}</li>
  <li><strong>Servei:</strong> {{ $appointment->service->name }}</li>
  <li><strong>Data i hora:</strong> {{ $appointment->date->format('d/m/Y') }} a les {{ $appointment->time }}</li>
  <li><strong>Vehicle:</strong> {{ $appointment->vehicle->plate }}@if($appointment->vehicle->model) ({{ $appointment->vehicle->model }})@endif</li>
</ul>
@include('emails._footer')
</body></html>
