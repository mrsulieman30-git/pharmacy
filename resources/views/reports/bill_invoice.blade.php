<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>
    <style>
        @page { size: A4; margin: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; background: #fff; color: #333; font-size: 13px; -webkit-print-color-adjust: exact; }

        .page-container { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 15mm; box-sizing: border-box; position: relative; overflow: hidden; }

        /* Header */
        .header { display: flex; justify-content: space-between; border-bottom: 3px solid #4F46E5; padding-bottom: 15px; margin-bottom: 30px; }
        .logo h1 { margin: 0; font-size: 24px; text-transform: uppercase; letter-spacing: 2px; color: #111827; }
        .logo p { margin: 5px 0 0; font-size: 11px; color: #6B7280; }

        .meta { text-align: right; }
        .invoice-title { font-size: 32px; font-weight: 900; color: #E5E7EB; line-height: 1; margin: 0; letter-spacing: 2px; }
        .invoice-no { font-size: 16px; font-weight: bold; margin-top: 5px; color: #374151; }

        /* Unpaid Stamp */
        .stamp-unpaid {
            position: absolute;
            top: 180px;
            right: 50px;
            border: 4px solid #DC2626;
            color: #DC2626;
            font-size: 24px;
            font-weight: 900;
            text-transform: uppercase;
            padding: 10px 20px;
            transform: rotate(-15deg);
            opacity: 0.6;
            z-index: 0;
            border-radius: 8px;
            letter-spacing: 3px;
        }

        /* Info Grid */
        .info-grid { display: flex; margin-bottom: 30px; gap: 30px; position: relative; z-index: 1; }
        .info-col { flex: 1; }
        .label { font-size: 10px; text-transform: uppercase; color: #9CA3AF; font-weight: bold; display: block; margin-bottom: 4px; }
        .value { font-size: 14px; font-weight: bold; display: block; color: #111827; }
        .sub { font-size: 12px; color: #4B5563; display: block; }

        /* Table */
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th { text-align: left; font-size: 10px; text-transform: uppercase; background: #F3F4F6; padding: 12px 8px; border-bottom: 2px solid #E5E7EB; color: #4B5563; }
        td { padding: 12px 8px; border-bottom: 1px solid #F9FAFB; font-size: 13px; color: #1F2937; vertical-align: middle; }
        .right { text-align: right; }
        .center { text-align: center; }
        .mono { font-family: 'Courier New', monospace; }
        .bold { font-weight: bold; }
        .blue { color: #4F46E5; }

        /* Totals */
        .totals-wrap { display: flex; justify-content: flex-end; }
        .totals-table { width: 40%; }
        .totals-row { display: flex; justify-content: space-between; padding: 6px 0; }
        .totals-row.grand { border-top: 2px solid #111827; padding-top: 10px; margin-top: 5px; font-size: 16px; font-weight: bold; color: #111827; }

        /* Footer */
        .footer { position: absolute; bottom: 15mm; left: 15mm; right: 15mm; text-align: center; font-size: 11px; color: #9CA3AF; border-top: 1px solid #E5E7EB; padding-top: 15px; }
        .issuer { text-align: left; float: left; }
        .page-info { text-align: right; float: right; }

        @media print {
            body { background: white; margin: 0; }
            .page-container { box-shadow: none; margin: 0; page-break-after: always; height: 100%; }
        }
    </style>
</head>
<body>
    <div class="page-container">

        <!-- Stamp -->
        @if($bill->status !== 'Paid')
            <div class="stamp-unpaid">UNPAID</div>
        @endif

        <div class="header">
            <div class="logo">
                <h1>{{ \App\Models\Setting::getVal('hospital_name', 'City Hospital') }}</h1>
                <p>{!! nl2br(e(\App\Models\Setting::getVal('hospital_address', '123 Medical Plaza, Bosaso, Bari'))) !!}<br>{{ \App\Models\Setting::getVal('hospital_phone', '+252 90 123456') }}</p>
            </div>
            <div class="meta">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-no">#{{ str_pad($bill->id, 6, '0', STR_PAD_LEFT) }}</div>
                <div style="margin-top: 8px;">
                    <svg id="barcode"></svg>
                </div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-col">
                <span class="label">Bill To</span>
                <span class="value">{{ $bill->patient->first_name }} {{ $bill->patient->last_name }}</span>
                <span class="sub">UHID: {{ $bill->patient->uhid }}</span>
                <span class="sub">{{ $bill->patient->primary_phone }}</span>
            </div>
            <div class="info-col" style="text-align: right">
                <span class="label">Date & Status</span>
                <span class="value">{{ $bill->created_at->format('M d, Y') }}</span>
                <span class="sub" style="color: {{ $bill->status == 'Paid' ? 'green' : 'red' }}; font-weight: bold;">{{ strtoupper($bill->status) }}</span>

                <div style="margin-top: 15px;">
                    <span class="label">Insurance Provider</span>
                    <span class="value" style="font-size: 12px;">{{ $bill->insuranceProvider ? $bill->insuranceProvider->name : 'Self Pay' }}</span>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 45%">Service Description</th>
                    <th class="center">Qty</th>
                    <th class="right">Unit Price</th>
                    <th class="right">Insurance</th>
                    <th class="right">Net Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bill->items as $item)
                <tr>
                    <td>
                        <span class="bold">{{ $item->service->name }}</span>
                        <div style="font-size: 10px; color: #9CA3AF">{{ $item->service->department }}</div>
                    </td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right mono">@setting('currency_symbol', '$') {{ number_format($item->unit_price, 2) }}</td>
                    <td class="right mono blue">
                        @if($item->insurance_amount > 0) -@setting('currency_symbol', '$') {{ number_format($item->insurance_amount, 2) }} @else - @endif
                    </td>
                    <td class="right mono bold">@setting('currency_symbol', '$') {{ number_format($item->patient_co_pay, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-wrap">
            <div class="totals-table">
                <div class="totals-row">
                    <span style="color: #6B7280;">Subtotal</span>
                    <span>@setting('currency_symbol', '$') {{ number_format($bill->total_amount, 2) }}</span>
                </div>
                @if($bill->insurance_amount > 0)
                <div class="totals-row blue">
                    <span>Insurance Coverage</span>
                    <span>-@setting('currency_symbol', '$') {{ number_format($bill->insurance_amount, 2) }}</span>
                </div>
                @endif
                @if($bill->discount_amount > 0)
                <div class="totals-row" style="color: orange;">
                    <span>Discount ({{ $bill->discount_reason }})</span>
                    <span>-@setting('currency_symbol', '$') {{ number_format($bill->discount_amount, 2) }}</span>
                </div>
                @endif
                @if($bill->paid_amount > 0)
                <div class="totals-row" style="color: green;">
                    <span>Amount Paid</span>
                    <span>-@setting('currency_symbol', '$') {{ number_format($bill->paid_amount, 2) }}</span>
                </div>
                @endif
                <div class="totals-row grand">
                    <span>Balance Due</span>
                    <span>@setting('currency_symbol', '$') {{ number_format($bill->balance_due, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="footer">
            <div class="issuer">
                Issued by: <strong>{{ $bill->creator ? $bill->creator->name : 'System' }}</strong>
            </div>
            <div class="page-info">
                Generated on {{ date('d/m/Y H:i') }}
            </div>
            <div style="clear: both; padding-top: 10px;">
                Thank you for choosing {{ \App\Models\Setting::getVal('hospital_name', 'City Hospital') }}.
            </div>
        </div>
    </div>

    <script>
        JsBarcode("#barcode", "{{ str_pad($bill->id, 6, '0', STR_PAD_LEFT) }}", {
            format: "CODE128", displayValue: false, height: 20, width: 1.5, margin: 0, background: "transparent", lineColor: "#333"
        });
        window.onload = function() { window.print(); }
    </script>
</body>
</html>
