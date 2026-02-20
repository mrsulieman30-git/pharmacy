<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Claims Report - {{ $provider->name }}</title>
    <style>
        @page { size: A4; margin: 10mm; }
        body { font-family: sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h1 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .header p { margin: 5px 0; color: #666; }

        .meta { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .provider-box { font-size: 14px; font-weight: bold; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #f3f3f3; text-align: left; padding: 8px; border-bottom: 1px solid #ccc; font-size: 10px; text-transform: uppercase; }
        td { padding: 8px; border-bottom: 1px solid #eee; }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; }
        .bold { font-weight: bold; }

        .totals { float: right; width: 300px; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #eee; }
        .grand { border-top: 2px solid #333; font-weight: bold; font-size: 14px; margin-top: 5px; }

        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 10px; color: #999; }
    </style>
</head>
<body>
    <div class="header">
        <h1>City Hospital</h1>
        <p>Insurance Claims Report</p>
    </div>

    <div class="meta">
        <div class="provider-box">
            Provider: {{ $provider->name }}
        </div>
        <div>
            Period: {{ ucfirst($range) }}<br>
            Generated: {{ $date_generated->format('d M Y, H:i') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Invoice #</th>
                <th>Patient Name</th>
                <th>Policy Number</th>
                <th>Services</th>
                <th class="text-right">Total Bill</th>
                <th class="text-right">Claim Amount</th>
            </tr>
        </thead>
        <tbody>
            @php $grandTotal = 0; @endphp
            @foreach($claims as $claim)
            @php
                $policy = $claim->patient->insurancePolicies->firstWhere('insurance_provider_id', $provider->id);
                $grandTotal += $claim->insurance_amount;
            @endphp
            <tr>
                <td>{{ $claim->created_at->format('d/m/Y') }}</td>
                <td class="font-mono">#{{ str_pad($claim->id, 6, '0', STR_PAD_LEFT) }}</td>
                <td>{{ $claim->patient->first_name }} {{ $claim->patient->last_name }}</td>
                <td class="font-mono">{{ $policy ? $policy->policy_number : 'N/A' }}</td>
                <td>
                    @foreach($claim->items as $item)
                        {{ $item->service->name }}<br>
                    @endforeach
                </td>
                <td class="text-right">${{ number_format($claim->total_amount, 2) }}</td>
                <td class="text-right bold">${{ number_format($claim->insurance_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="totals-row grand">
            <span>Total Claim Amount:</span>
            <span>${{ number_format($grandTotal, 2) }}</span>
        </div>
    </div>

    <div class="footer">
        Confidential Document - City Hospital Billing Department
    </div>

    <script>window.print();</script>
</body>
</html>
