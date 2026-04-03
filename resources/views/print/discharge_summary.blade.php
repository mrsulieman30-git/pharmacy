<!DOCTYPE html>
<html>
<head>
    <title>{{ $title }}</title>
    <style>
        body { font-family: 'Helvetica', sans-serif; font-size: 12px; color: #333; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #4f46e5; padding-bottom: 10px; }
        .header h1 { margin: 0; color: #4f46e5; font-size: 24px; }
        .section { margin-bottom: 20px; }
        .section-title { font-size: 14px; font-weight: bold; color: #1e3a8a; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-block: 8px; }
        th, td { border: 1px solid #e5e7eb; padding: 6px 8px; text-align: left; }
        th { bg-color: #f9fafb; font-weight: bold; color: #4b5563; font-size: 11px; text-transform: uppercase; }
        .grid { display: block; }
        .col { width: 49%; display: inline-block; vertical-align: top; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        .badge-success { background: #d1fae5; color: #065f46; }
    </style>
</head>
<body>

    <div class="header">
        <h1>{{ $title }}</h1>
        <p style="margin: 4px 0;">Generated on: {{ now()->format('d M Y H:i') }}</p>
    </div>

    <div class="section">
        <div class="section-title">Patient Profile</div>
        <div class="grid">
            <div class="col">
                <strong>Name:</strong> {{ $admission->patient->full_name }}<br>
                <strong>Gender:</strong> {{ $admission->patient->gender }}<br>
                <strong>Age:</strong> {{ $admission->patient->age_display }}<br>
            </div>
            <div class="col">
                <strong>UHID / MRN:</strong> {{ $admission->patient->uhid }} / {{ $admission->patient->mrn }}<br>
                <strong>Ward/Bed:</strong> {{ $admission->bed->ward->name ?? 'N/A' }} / {{ $admission->bed->name ?? 'N/A' }}<br>
                <strong>Doctor:</strong> {{ $admission->admittingDoctor->name ?? 'Unassigned' }}
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Admission Details</div>
        <strong>Reason for Admission:</strong> {{ $admission->reason_for_admission }}<br>
        <strong>Admission Time:</strong> {{ $admission->admission_time->format('d M Y H:i') }}<br>
        <strong>Discharge Time:</strong> {{ $admission->discharge_time ? $admission->discharge_time->format('d M Y H:i') : 'Admitted' }}<br>
    </div>

    @if($vitals->isNotEmpty())
    <div class="section">
        <div class="section-title">Vitals Timeline</div>
        <table>
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>BP</th>
                    <th>HR</th>
                    <th>Temp</th>
                    <th>SpO2</th>
                </tr>
            </thead>
            <tbody>
                @foreach($vitals as $v)
                <tr>
                    <td>{{ $v->created_at->format('d/m H:i') }}</td>
                    <td>{{ $v->bp_systolic }}/{{ $v->bp_diastolic }}</td>
                    <td>{{ $v->heart_rate }} bpm</td>
                    <td>{{ $v->temperature_celsius }}°C</td>
                    <td>{{ $v->oxygen_saturation }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    @if($medications->isNotEmpty())
    <div class="section">
        <div class="section-title">Medication Administered</div>
        <table>
            <thead>
                <tr>
                    <th>Medication Name</th>
                    <th>Dose</th>
                    <th>Given At</th>
                    <th>Administered By</th>
                </tr>
            </thead>
            <tbody>
                @foreach($medications as $m)
                @if($m->status === 'Given')
                <tr>
                    <td>{{ $m->orderItem->service->name ?? 'Custom Item' }}</td>
                    <td>{{ $m->dose }}</td>
                    <td>{{ $m->administered_at ? $m->administered_at->format('d/m H:i') : '--' }}</td>
                    <td>{{ $m->administrator->name ?? 'Nurse' }}</td>
                </tr>
                @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

</body>
</html>
