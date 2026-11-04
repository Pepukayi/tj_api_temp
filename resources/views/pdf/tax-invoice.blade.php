<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:11px}table{width:100%;border-collapse:collapse}td,th{padding:8px;border-bottom:1px solid #ddd;text-align:left}.right{text-align:right}</style></head><body>
<h1>TAX INVOICE</h1><h3>{{ $profile->company_name }}</h3>
<p>Company registration: {{ $profile->registration_number ?? 'Not supplied' }}<br>VAT/Tax number: {{ $profile->tax_number ?? 'Not supplied' }}<br>Invoice number: {{ $invoice->invoice_number }}<br>Invoice date: {{ $invoice->invoice_date->format('Y-m-d') }}</p>
<h4>Bill to: {{ $invoice->customer_name }}</h4><p>VAT/Tax number: {{ $invoice->customer_tax_number ?? 'Not supplied' }}<br>{{ $invoice->customer_address }}</p>
<table><thead><tr><th>Description</th><th>Quantity</th><th>Unit price</th><th>Ex VAT</th><th>VAT</th><th>Total</th></tr></thead><tbody>
@foreach($invoice->lines as $line)<tr><td>{{ $line->description }}</td><td>{{ $line->quantity }}</td><td>{{ $line->unit_price }}</td><td>{{ $line->line_subtotal }}</td><td>{{ $line->vat_amount }}</td><td>{{ $line->line_total }}</td></tr>@endforeach
</tbody></table><p class="right">Subtotal: {{ $invoice->subtotal }}<br>VAT: {{ $invoice->vat_amount }}<br><strong>Total: {{ $invoice->total }} {{ $profile->base_currency_code }}</strong></p>
</body></html>
