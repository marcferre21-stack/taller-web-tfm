<!doctype html>
<html lang="ca"><body style="font-family:Arial,sans-serif;color:#1d232b;line-height:1.5">
<h1 style="font-size:20px;color:#0b2a4a">El teu pressupost {{ $quote->reference }}</h1>
<p>Hola, {{ $quote->customer->name }}.</p>
<p>Et fem arribar el pressupost per al vehicle {{ $quote->vehicle->plate }}@if($quote->vehicle->model) ({{ $quote->vehicle->model }})@endif.
És vàlid fins al <strong>{{ $quote->valid_until->format('d/m/Y') }}</strong>.</p>
<table style="border-collapse:collapse;width:100%;max-width:560px">
  <thead>
    <tr style="background:#eef2f7;text-align:left">
      <th style="padding:6px 8px">Concepte</th><th style="padding:6px 8px;text-align:right">Quant.</th>
      <th style="padding:6px 8px;text-align:right">Preu</th><th style="padding:6px 8px;text-align:right">Import</th>
    </tr>
  </thead>
  <tbody>
  @foreach($quote->lines as $line)
    <tr>
      <td style="padding:6px 8px;border-bottom:1px solid #d5dae1">{{ $line->description }}</td>
      <td style="padding:6px 8px;border-bottom:1px solid #d5dae1;text-align:right">{{ rtrim(rtrim(number_format((float) $line->quantity, 2, ',', '.'), '0'), ',') }}</td>
      <td style="padding:6px 8px;border-bottom:1px solid #d5dae1;text-align:right">{{ number_format((float) $line->unit_price, 2, ',', '.') }} €</td>
      <td style="padding:6px 8px;border-bottom:1px solid #d5dae1;text-align:right">{{ number_format($line->amount(), 2, ',', '.') }} €</td>
    </tr>
  @endforeach
  </tbody>
</table>
<p style="text-align:right;max-width:560px">
  Base imposable: {{ number_format($quote->subtotal(), 2, ',', '.') }} €<br>
  IVA ({{ rtrim(rtrim(number_format((float) $quote->tax_rate, 2, ',', '.'), '0'), ',') }} %): {{ number_format($quote->taxAmount(), 2, ',', '.') }} €<br>
  <strong style="font-size:18px">Total: {{ number_format($quote->total(), 2, ',', '.') }} €</strong>
</p>
@if($quote->notes)<p><strong>Observacions:</strong> {{ $quote->notes }}</p>@endif
<p>Per acceptar-lo o per qualsevol dubte, respon aquest correu o truca'ns.</p>
@include('emails._footer')
</body></html>
