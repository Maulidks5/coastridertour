<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $quote['service_label'] ?? 'Safari' }} quotation {{ $quote['reference'] }}</title>
<style>
body { font-family: DejaVu Sans, sans-serif; color: #173150; font-size: 12px; }
header { padding: 20px; background: #09294a; color: white; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 10px; border-bottom: 1px solid #dce5e8; text-align: left; }
p { line-height: 1.6; }
</style></head>
<body>
<header><strong>Coast Rider Tours</strong><h1>{{ $quote['service_label'] ?? 'Safari' }} quotation</h1>{{ $quote['reference'] }} · Revision {{ $quote['revision'] }}</header>
<h2>{{ $quote['tour'] }}</h2>
<p>{{ $quote['guest'] }} · {{ $quote['date'] }} · {{ $quote['adults'] }} adults, {{ $quote['children'] }} children</p>
<p>Valid through {{ $quote['valid_until'] }}</p>
<table><thead><tr><th>Service</th><th>Amount</th></tr></thead><tbody>
@foreach ($quote['items'] as $item)
<tr><td>{{ $item['description'] }}</td><td>{{ $quote['currency'] }} {{ number_format($item['amount_minor'] / 100, 2) }}</td></tr>
@endforeach
</tbody></table>
<h2>Total {{ $quote['currency'] }} {{ number_format($quote['amount_minor'] / 100, 2) }}</h2>
<h2>Included</h2><p>{!! nl2br(e($quote['inclusions'])) !!}</p>
@if ($quote['exclusions']) <h2>Excluded</h2><p>{!! nl2br(e($quote['exclusions'])) !!}</p> @endif
@if ($quote['terms']) <h2>Terms</h2><p>{!! nl2br(e($quote['terms'])) !!}</p> @endif
<p>Your trip is confirmed when our team sends the booking confirmation.</p>
</body></html>
