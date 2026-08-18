<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Purchase Order #{{ $order->id }}</title>
    <style>
        body {
            font-family: sans-serif;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 6px;
            border: 1px solid #ddd;
        }

        .right {
            text-align: right;
        }
    </style>
</head>

<body>
    <h2>Purchase Order #{{ $order->id }}</h2>
    <p>Supplier: {{ $order->supplier->supplier_name ?? 'Unknown' }} ({{ $order->supplier->email ?? '' }})</p>
    <p>Delivery To: {{ $order->warehouse->warehouse_name ?? 'Unknown' }}</p>
    <p>Captured By: {{ $order->user->name ?? '' }}</p>
    <p>Comments: {{ $order->comments }}</p>

    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th class="right">Qty</th>
                <th class="right">Unit</th>
                <th class="right">Discount %</th>
                <th class="right">VAT %</th>
                <th class="right">Ex VAT</th>
                <th class="right">Inc VAT</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->lines as $line)
            <tr>
                <td>{{ $line->product->product_name ?? 'N/A' }}</td>
                <td class="right">{{ $line->quantity }}</td>
                <td class="right">{{ number_format($line->unit_price,4) }}</td>
                <td class="right">{{ number_format($line->discount_percentage,2) }}</td>
                <td class="right">{{ number_format($line->vat_percentage,2) }}</td>
                <td class="right">{{ number_format($line->value_ex_vat,4) }}</td>
                <td class="right">{{ number_format($line->value_inc_vat,4) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="right">Totals</th>
                <th class="right">{{ number_format($order->total_ex_vat,4) }}</th>
                <th class="right">{{ number_format($order->total_inc_vat,4) }}</th>
            </tr>
            <tr>
                <th colspan="6" class="right">Total VAT</th>
                <th class="right">{{ number_format($order->total_vat,4) }}</th>
            </tr>
        </tfoot>
    </table>
</body>

</html>