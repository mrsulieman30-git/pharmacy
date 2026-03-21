<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Bill;
use App\Models\Admission;
use App\Models\MedicationAdministration;
use App\Models\MedicationDose;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class UnifiedOrderController extends Controller
{
    public function store(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.type' => 'required|string',
            'context' => 'nullable|string',
            // Pharmacy extra fields
            'items.*.dose' => 'nullable|string',
            'items.*.frequency' => 'nullable|string',
            'items.*.duration' => 'nullable|string',
            'items.*.instruction' => 'nullable|string',
        ]);

        // Authorization Logic
        $user = Auth::user();

        // Basic Role Check (Fallback)
        $allowedRoles = ['Doctor', 'doctor', 'Nurse', 'nurse', 'Receptionist', 'Pharmacist', 'pharmacist', 'Super Admin', 'Admin', 'admin'];
        if (!in_array($user->role, $allowedRoles)) {
             abort(403, 'Unauthorized action.');
        }

        DB::transaction(function () use ($validated, $patient, $user) {

            // 1. Create Order Header
            $order = Order::create([
                'patient_id' => $patient->id,
                'doctor_id' => $user->id,
                'status' => 'Pending',
                'priority' => 'Routine',
                'notes' => 'Unified Order via ' . ($validated['context'] ?? 'Portal')
            ]);

            // 2. Check Admission Status (IPD vs OPD)
            $admission = Admission::where('patient_id', $patient->id)
                ->where('status', 'Admitted')
                ->latest()
                ->first();

            // IPD items go to 'Pending' (Nursing/Lab worklist).
            // OPD items go to 'Pending Payment' (Billing).
            // EXCEPT for Pharmacy POS which might be direct?
            // For now, let's stick to standard flow: OPD needs payment.
            $initialStatus = $admission ? 'Pending' : 'Pending Payment';

            // 3. Find/Create Bill if OPD
            $bill = null;
            if (!$admission) {
                $bill = Bill::firstOrCreate(
                    ['patient_id' => $patient->id, 'status' => 'Unpaid'],
                    ['created_by_user_id' => $user->id]
                );
            }

            foreach ($validated['items'] as $itemData) {
                $service = Service::find($itemData['service_id']);

                // Calculate total cost for this line item
                $lineTotal = $service->price * $itemData['quantity'];

                $orderItem = OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'status' => $initialStatus,
                    'cost' => $service->price, // Unit price snapshot
                    'quantity' => $itemData['quantity'],
                    'notes' => $this->formatNotes($itemData)
                ]);

                // Add to Bill if OPD
                if ($bill) {
                    $bill->items()->create([
                        'service_id' => $service->id,
                        'amount' => $lineTotal, // Total amount for this line
                        'quantity' => $itemData['quantity']
                    ]);
                    $bill->increment('total_amount', $lineTotal);
                }

                // IPD MAR Generation (Pharmacy Items)
                if (($itemData['type'] ?? '') === 'Pharmacy' && $admission) {
                    $freq = intval($itemData['frequency'] ?? 1);
                    $duration = intval($itemData['duration'] ?? 1);

                    $mar = MedicationAdministration::create([
                        'admission_id' => $admission->id,
                        'order_item_id' => $orderItem->id,
                        'drug_name' => $service->name,
                        'dose' => $itemData['dose'] ?? 'Standard',
                        'frequency' => $freq,
                        'duration_days' => $duration,
                        'status' => 'Pending', // Pending Pharmacy Dispense
                        'ordered_by_user_id' => $user->id
                    ]);

                    // Generate Doses Schedule
                    $startTime = Carbon::now();
                    $intervalHours = 24 / max(1, $freq);

                    for ($day = 0; $day < $duration; $day++) {
                        for ($doseNum = 0; $doseNum < $freq; $doseNum++) {
                            $scheduledTime = $startTime->copy()->addDays($day)->addHours($doseNum * $intervalHours);
                            MedicationDose::create([
                                'medication_administration_id' => $mar->id,
                                'scheduled_time' => $scheduledTime,
                                'status' => 'Pending'
                            ]);
                        }
                    }
                }
            }
        });

        return back()->with('success', 'Order submitted successfully.');
    }

    private function formatNotes($item)
    {
        if (($item['type'] ?? '') === 'Pharmacy') {
            $parts = [];
            if (!empty($item['dose'])) $parts[] = "Dose: {$item['dose']}";
            if (!empty($item['frequency'])) $parts[] = "Freq: {$item['frequency']}";
            if (!empty($item['duration'])) $parts[] = "Dur: {$item['duration']} days";
            if (!empty($item['instruction'])) $parts[] = "{$item['instruction']}";

            return implode(', ', $parts);
        }
        return null;
    }
}
