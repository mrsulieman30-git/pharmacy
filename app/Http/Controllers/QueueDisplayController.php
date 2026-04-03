<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class QueueDisplayController extends Controller
{
    /**
     * Public Queue Display for external monitors (TVs).
     * No authentication required — display-only patient data.
     *
     * Supported departments: clinic, lab, pharmacy
     */
    public function show(Request $request, string $department)
    {
        $department = strtolower($department);
        $today = Carbon::today();

        $data = match ($department) {
            'clinic'   => $this->getClinicQueue($today),
            'lab'      => $this->getLabQueue($today),
            'pharmacy' => $this->getPharmacyQueue($today),
            default    => abort(404, 'Unknown department'),
        };

        return Inertia::render('Queue/Display', [
            'department' => $department,
            'queue'      => $data['queue'],
            'nowServing' => $data['now_serving'] ?? null,
            'stats'      => $data['stats'] ?? [],
            'timestamp'  => now()->format('H:i:s'),
        ]);
    }

    /**
     * Clinic Queue — Appointments today with specific statuses.
     */
    private function getClinicQueue(Carbon $today): array
    {
        $appointments = Appointment::with(['patient', 'clinician', 'clinic'])
            ->whereDate('appointment_time', $today)
            ->whereIn('status', ['Scheduled', 'Confirmed', 'Requested', 'Checked-In', 'In Progress'])
            ->orderBy('appointment_time')
            ->get();

        $queue = [];
        $nowServing = null;
        $counter = 1;

        foreach ($appointments as $appt) {
            $entry = [
                'queue_number' => $counter,
                'patient_name' => $appt->patient
                    ? $appt->patient->first_name . ' ' . substr($appt->patient->last_name, 0, 1) . '.'
                    : 'Unknown',
                'doctor'       => $appt->clinician->name ?? 'N/A',
                'clinic'       => $appt->clinic->name ?? 'General',
                'time'         => $appt->appointment_time->format('H:i'),
                'status'       => $appt->status,
                'priority'     => 'normal',
            ];

            if ($appt->status === 'In Progress' && !$nowServing) {
                $nowServing = $entry;
            }

            $queue[] = $entry;
            $counter++;
        }

        $stats = [
            'total'    => count($queue),
            'waiting'  => collect($queue)->whereIn('status', ['Scheduled', 'Confirmed', 'Requested', 'Checked-In'])->count(),
            'serving'  => collect($queue)->where('status', 'In Progress')->count(),
        ];

        return ['queue' => $queue, 'now_serving' => $nowServing, 'stats' => $stats];
    }

    /**
     * Laboratory Queue — Pending lab orders today.
     */
    private function getLabQueue(Carbon $today): array
    {
        $orderIds = OrderItem::whereIn('status', ['Pending', 'Pending Payment', 'Sample Collected'])
            ->whereHas('service', fn($q) => $q->where('department', 'Laboratory'))
            ->whereDate('created_at', $today)
            ->select('order_id')
            ->distinct()
            ->pluck('order_id');

        $orders = Order::whereIn('id', $orderIds)
            ->with(['patient', 'items' => function ($q) {
                $q->whereIn('status', ['Pending', 'Pending Payment', 'Sample Collected'])
                  ->whereHas('service', fn($sq) => $sq->where('department', 'Laboratory'))
                  ->with('service');
            }])
            ->orderBy('created_at')
            ->get();

        $queue = [];
        $nowServing = null;
        $counter = 1;

        foreach ($orders as $order) {
            if ($order->items->isEmpty()) continue;

            $tests = $order->items->map(fn($i) => $i->service->name ?? 'Test')->implode(', ');
            $priority = $order->priority ?? 'Routine';
            $status = $order->items->contains('status', 'Sample Collected') ? 'In Lab' : 'Waiting';

            $entry = [
                'queue_number' => $counter,
                'patient_name' => $order->patient
                    ? $order->patient->first_name . ' ' . substr($order->patient->last_name, 0, 1) . '.'
                    : 'Unknown',
                'tests'        => $tests,
                'status'       => $status,
                'priority'     => strtolower($priority),
                'time'         => $order->created_at->format('H:i'),
                'doctor'       => null,
                'clinic'       => null,
            ];

            if ($status === 'In Lab' && !$nowServing) {
                $nowServing = $entry;
            }

            $queue[] = $entry;
            $counter++;
        }

        $stats = [
            'total'   => count($queue),
            'waiting' => collect($queue)->where('status', 'Waiting')->count(),
            'serving' => collect($queue)->where('status', 'In Lab')->count(),
        ];

        return ['queue' => $queue, 'now_serving' => $nowServing, 'stats' => $stats];
    }

    /**
     * Pharmacy Queue — Pending pharmacy dispensation today.
     */
    private function getPharmacyQueue(Carbon $today): array
    {
        $orders = Order::with(['patient', 'items.service'])
            ->whereDate('created_at', $today)
            ->where('status', 'Pending')
            ->whereHas('items', function ($q) {
                $q->whereHas('service', fn($s) => $s->where('department', 'Pharmacy'))
                  ->where('status', '!=', 'Dispensed');
            })
            ->orderBy('created_at')
            ->get();

        $queue = [];
        $nowServing = null;
        $counter = 1;

        foreach ($orders as $order) {
            $items = $order->items
                ->filter(fn($i) => $i->service && $i->service->department === 'Pharmacy' && $i->status !== 'Dispensed')
                ->map(fn($i) => $i->service->name)
                ->implode(', ');

            if (!$items) continue;

            $entry = [
                'queue_number' => $counter,
                'patient_name' => $order->patient
                    ? $order->patient->first_name . ' ' . substr($order->patient->last_name, 0, 1) . '.'
                    : 'Walk-in',
                'tests'        => $items,
                'status'       => 'Waiting',
                'priority'     => 'normal',
                'time'         => $order->created_at->format('H:i'),
                'doctor'       => null,
                'clinic'       => null,
            ];

            $queue[] = $entry;
            $counter++;
        }

        $stats = [
            'total'   => count($queue),
            'waiting' => count($queue),
            'serving' => 0,
        ];

        return ['queue' => $queue, 'now_serving' => $nowServing, 'stats' => $stats];
    }
}
