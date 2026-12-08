<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quote->quote_number }}</title>
    <style>
        @page { margin: 35px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #243247; }
        h1 { font-size: 24px; margin-bottom: 4px; }
        h2 { font-size: 16px; }
        .muted { color: #65758b; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #243247; color: white; text-align: left; }
        td, th { padding: 7px 5px; border-bottom: 1px solid #e1e6ed; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
        .number { text-align: right; }
        .totals { width: 45%; margin-left: auto; }
        .notes { white-space: pre-wrap; margin-top: 25px; }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }}</h1>
    <p class="muted">Quotation · Prices in MAD</p>
    <h2>{{ $quote->quote_number }}</h2>
    <p><strong>Client:</strong> {{ $quote->client->title }} ({{ $quote->client->number }})</p>
    <p>Date: {{ $quote->quote_date->format('Y-m-d') }} · Valid until: {{ $quote->valid_until?->format('Y-m-d') ?? 'Not specified' }} · Status: {{ $quote->status->getLabel() }}</p>
    <table>
        <thead><tr><th>#</th><th>Article / tariff</th><th>Designation / dimensions (mm)</th><th>Qty</th><th>Unit price</th><th>Discount</th><th>Tax</th><th class="number">Total excl.</th></tr></thead>
        <tbody>
            @foreach ($quote->lines as $line)
                <tr>
                    <td>{{ $line->line_number }}</td>
                    <td>{{ $line->reference }}<br><span class="muted">{{ $line->tariff_reference }}</span></td>
                    <td>
                        {{ $line->designation }}
                        @if ($line->tariff_designation)<br><span class="muted">{{ $line->tariff_designation }}</span>@endif
                        @foreach (['height' => 'H', 'width' => 'W', 'depth' => 'D', 'thickness' => 'Thickness'] as $field => $label)
                            @if ($line->$field !== null)<br>{{ $label }}: {{ $line->$field }}@endif
                        @endforeach
                    </td>
                    <td>{{ $line->quantity }}</td><td>{{ number_format($line->unit_price, 2) }}</td><td>{{ $line->discount_percent }}%</td><td>{{ $line->tax_rate }}%</td><td class="number">{{ number_format($line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table class="totals">
        <tr><td>Total excluding tax</td><td class="number">{{ number_format($quote->total_excl_tax, 2) }} MAD</td></tr>
        <tr><td>Tax</td><td class="number">{{ number_format($quote->total_tax, 2) }} MAD</td></tr>
        <tr><td><strong>Total including tax</strong></td><td class="number"><strong>{{ number_format($quote->total_incl_tax, 2) }} MAD</strong></td></tr>
    </table>
    @if ($quote->notes)<div class="notes"><strong>Notes</strong><br>{{ $quote->notes }}</div>@endif
</body>
</html>
