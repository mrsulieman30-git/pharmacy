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

        $duplicates = [];
        $addedCount = 0;

        DB::transaction(function () use ($validated, $patient, $user, &$duplicates, &$addedCount) {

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
                if (!$service) continue;

                // 2.5 Duplicate Service Prevention / Update Logic
                // If this patient already has an active (uncompleted) order for this specific service
                $existingItem = OrderItem::where('service_id', $service->id)
                    ->whereHas('order', fn($q) => $q->where('patient_id', $patient->id))
                    ->whereIn('status', ['Pending', 'Pending Payment', 'Sample Collected', 'In Progress', 'Radiology Scheduled', 'OT Scheduled'])
                    ->latest()
                    ->first();

                if ($existingItem) {
                    // Update if Pending/Pending Payment (Not yet processed)
                    if (in_array($existingItem->status, ['Pending', 'Pending Payment'])) {
                        $existingItem->update([
                            'quantity' => $itemData['quantity'],
                            'cost' => $service->price,
                            'notes' => $this->formatNotes($itemData)
                        ]);
                        $orderItem = $existingItem;
                    } else {
                        // Already processed, treat as duplicate (block)
                        $duplicates[] = $service->name;
                        continue;
                    }
                } else {
                    // New Order Item
                    $orderItem = OrderItem::create([
                        'order_id' => $order->id,
                        'service_id' => $service->id,
                        'status' => $initialStatus,
                        'cost' => $service->price, // Unit price snapshot
                        'quantity' => $itemData['quantity'],
                        'notes' => $this->formatNotes($itemData)
                    ]);
                }

                // 4. Add/Update Bill if OPD (EXCLUDING Pharmacy Items to prevent double-billing)
                if ($bill && $service->department !== 'Pharmacy') {
                    $lineTotal = $service->price * $itemData['quantity'];
                    
                    $billItem = $bill->items()->where('service_id', $service->id)->first();
                    if ($billItem) {
                        $billItem->update([
                            'quantity' => $itemData['quantity'],
                            'amount' => $lineTotal
                        ]);
                    } else {
                        $bill->items()->create([
                            'service_id' => $service->id,
                            'amount' => $lineTotal,
                            'quantity' => $itemData['quantity']
                        ]);
                    }
                    $bill->recalculateTotals();
                }

                $addedCount++;

                // IPD MAR Generation / Update (Pharmacy Items)
                if (($itemData['type'] ?? '') === 'Pharmacy' && $admission) {
                    $freq = intval($itemData['frequency'] ?? 1);
                    $duration = intval($itemData['duration'] ?? 1);

                    // Find or Create MAR
                    $mar = MedicationAdministration::updateOrCreate(
                        ['order_item_id' => $orderItem->id],
                        [
                            'admission_id' => $admission->id,
                            'drug_name' => $service->name,
                            'dose' => $itemData['dose'] ?? 'Standard',
                            'frequency' => $freq,
                            'duration_days' => $duration,
                            'status' => 'Pending', // Pending Pharmacy Dispense
                            'ordered_by_user_id' => $user->id
                        ]
                    );

                    // REGENERATE Doses Schedule (Clear old schedule if updated)
                    $mar->doses()->delete();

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

        if ($addedCount === 0 && count($duplicates) > 0) {
            return back()->with('error', 'All items were already pending for this patient: ' . implode(', ', $duplicates));
        }

        $msg = 'Order submitted successfully.';
        if (count($duplicates) > 0) {
            $msg .= ' Note: Skipped duplicates: ' . implode(', ', $duplicates);
        }

        return back()->with('success', $msg);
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
