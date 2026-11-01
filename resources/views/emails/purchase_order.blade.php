<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Purchase Order #{{ $order->id }}</title>
    <style>
        @page {
            margin: 24px 30px 34px;
        }

        body {
            color: #171717;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .header {
            margin-bottom: 22px;
        }

        .seller {
            width: 57%;
            vertical-align: top;
        }

        .title-block {
            width: 43%;
            vertical-align: top;
            text-align: right;
        }

        .seller-name {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .seller-info {
            line-height: 1.55;
        }

        .document-title {
            border-bottom: 2px solid #222;
            font-size: 18px;
            font-weight: bold;
            padding: 0 0 8px;
            text-align: right;
        }

        .metadata {
            margin-top: 8px;
        }

        .metadata td {
            padding: 3px 0 3px 8px;
        }

        .meta-label {
            color: #555;
            font-size: 8px;
            font-weight: bold;
            text-align: right;
            white-space: nowrap;
        }

        .meta-value {
            font-weight: bold;
            min-width: 90px;
            text-align: right;
        }

        .rule {
            border-top: 1px solid #333;
            height: 1px;
            margin: 0 0 14px;
        }

        .address-row {
            margin-bottom: 25px;
        }

        .supplier-block {
            vertical-align: top;
            width: 55%;
        }

        .delivery-block {
            vertical-align: top;
            width: 45%;
        }

        .block-label {
            color: #555;
            font-size: 8px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .supplier-name {
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .address-copy,
        .delivery-copy {
            line-height: 1.55;
        }

        .items {
            table-layout: fixed;
        }

        .items thead th {
            border-top: 1px solid #222;
            border-bottom: 1px solid #222;
            font-size: 8px;
            padding: 6px 4px;
            text-align: left;
        }

        .items tbody td {
            border-bottom: 1px solid #aaa;
            padding: 7px 4px;
            vertical-align: top;
        }

        .code {
            width: 15%;
        }

        .description {
            width: 34%;
        }

        .qty {
            width: 8%;
        }

        .price {
            width: 12%;
        }

        .discount {
            width: 9%;
        }

        .vat {
            width: 8%;
        }

        .extension {
            width: 14%;
        }

        .numeric {
            text-align: right !important;
            white-space: nowrap;
        }

        .description-copy {
            line-height: 1.45;
        }

        .totals-wrap {
            margin-top: 18px;
        }

        .authorization {
            border-top: 2px solid #222;
            padding-top: 7px;
            vertical-align: bottom;
            width: 60%;
        }

        .signature-line {
            border-bottom: 1px solid #222;
            height: 26px;
            margin-bottom: 5px;
        }

        .totals {
            margin-left: auto;
            width: 40%;
        }

        .totals td {
            padding: 4px 5px;
        }

        .totals .label {
            font-weight: bold;
            text-align: right;
        }

        .totals .amount {
            text-align: right;
            width: 75px;
        }

        .grand-total td {
            border-top: 1px solid #222;
            font-size: 11px;
            font-weight: bold;
            padding-top: 7px;
        }

        .footer {
            bottom: -18px;
            color: #555;
            font-size: 7px;
            position: fixed;
            width: 100%;
        }

        .footer td {
            width: 33.33%;
        }

        .footer .center {
            text-align: center;
        }

        .footer .right {
            text-align: right;
        }
    </style>
</head>

<body>
    @php
    $seller = config('purchase_order.seller') ?? [];
    $seller = is_array($seller) ? $seller : [];
    $sellerAddress = $seller['address'] ?? [];
    $sellerAddress = is_array($sellerAddress) ? $sellerAddress : [];
    $date = $order->approved_at ?? $order->created_at;
    @endphp

    <table class="header">
        <tr>
            <td class="seller">
                <div class="seller-name">{{ $seller['name'] ?? '' }}</div>
                <div class="seller-info">
                    @foreach ($sellerAddress as $addressLine)
                    {{ $addressLine }}<br>
                    @endforeach
                    Phone: {{ $seller['phone'] ?? '' }}<br>
                    Fax: {{ $seller['fax'] ?? '' }}
                </div>
            </td>
            <td class="title-block">
                <div class="document-title">Purchase Order</div>
                <table class="metadata">
                    <tr>
                        <td class="meta-label">VAT No:</td>
                        <td class="meta-value">{{ $seller['vat_number'] ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Reg No:</td>
                        <td class="meta-value">{{ $seller['registration_number'] ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Date:</td>
                        <td class="meta-value">{{ $date?->format('Y/m/d') ?? now()->format('Y/m/d') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Our Order No:</td>
                        <td class="meta-value">{{ $order->po_number ?? $order->id }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Order Taken By:</td>
                        <td class="meta-value">{{ $order->user?->name ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Internal Reference:</td>
                        <td class="meta-value">{{ $order->comments ?? '' }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Account:</td>
                        <td class="meta-value">{{ $order->supplier?->supplier_code ?? '' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <table class="address-row">
        <tr>
            <td class="supplier-block">
                <div class="block-label">Supplier</div>
                <div class="supplier-name">{{ $order->supplier?->supplier_name ?? '' }}</div>
                <div class="address-copy">
                    @if ($order->supplier?->contact_name){{ $order->supplier->contact_name }}<br>@endif
                    @if ($order->supplier?->address_line_1){{ $order->supplier->address_line_1 }}<br>@endif
                    @if ($order->supplier?->city){{ $order->supplier->city }}<br>@endif
                    {{ $order->supplier?->email ?? '' }}
                </div>
            </td>
            <td class="delivery-block">
                <div class="block-label">Deliver To</div>
                <div class="supplier-name">{{ $order->warehouse?->warehouse_name ?? '' }}</div>
                <div class="delivery-copy">
                    @if ($order->warehouse?->warehouse_code)Warehouse code: {{ $order->warehouse->warehouse_code }}@endif
                    @if ($order->comments)<br>Comments: {{ $order->comments }}@endif
                </div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="code">Code</th>
                <th class="description">Description</th>
                <th class="qty numeric">Qty</th>
                <th class="price numeric">Price</th>
                <th class="discount numeric">Disc %</th>
                <th class="vat numeric">VAT %</th>
                <th class="extension numeric">Extension</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->lines as $line)
            <tr>
                <td>{{ $line->product?->product_code ?? '' }}</td>
                <td class="description-copy">
                    {{ $line->product?->product_name ?? '' }}
                    @if ($line->product?->product_description)<br>{{ $line->product->product_description }}@endif
                </td>
                <td class="numeric">{{ number_format((float) $line->quantity, 2) }}</td>
                <td class="numeric">{{ number_format((float) $line->unit_price, 2) }}</td>
                <td class="numeric">{{ number_format((float) $line->discount_percentage, 2) }}</td>
                <td class="numeric">{{ number_format((float) $line->vat_percentage, 2) }}</td>
                <td class="numeric">{{ number_format((float) $line->value_ex_vat, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-wrap">
        <tr>
            <td class="authorization">
                <div class="signature-line"></div>
                Authorized by:
            </td>
            <td>
                <table class="totals">
                    <tr>
                        <td class="label">Sub-total</td>
                        <td class="amount">{{ number_format((float) $order->total_ex_vat, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="label">VAT</td>
                        <td class="amount">{{ number_format((float) $order->total_vat, 2) }}</td>
                    </tr>
                    <tr class="grand-total">
                        <td class="label">Total</td>
                        <td class="amount">{{ number_format((float) $order->total_inc_vat, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="footer">
        <tr>
            <td>{{ $date?->format('Y/m/d H:i') ?? now()->format('Y/m/d H:i') }}</td>
            <td class="center">Purchase Order {{ $order->po_number ?? $order->id }}</td>
            <td class="right">Generated {{ now()->format('Y/m/d H:i') }}</td>
        </tr>
    </table>
</body>

</html>