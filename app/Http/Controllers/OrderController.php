<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Bill;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class OrderController extends Controller
{
    /**
     * Store CPOE Orders from Consultation Page.
     * Creates Order Items.
     * Logic Update: Pharmacy items are NOT added to the bill immediately (Pharmacist handles billing).
     * Non-Pharmacy items (Labs, etc.) are added to the bill immediately.
     */
    public function store(Request $request, Appointment $appointment)
    {
        $user = Auth::user();

        // Security: Ensure doctors can only order for their own appointments
        if (($user->role === 'doctor' || $user->role === 'Doctor' || $user->role === 'clinician') && $appointment->clinician_id !== $user->id) {
            abort(403, 'Unauthorized action.');
        }

        // Updated Validation to accept Dosage
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.service_id' => 'required|exists:services,id',
            'items.*.dosage' => 'nullable|string|max:255',
        ]);

        $patientId = $appointment->patient_id;
        $duplicates = [];
        $addedCount = 0;

        DB::transaction(function () use ($validated, $appointment, $patientId, $user, &$duplicates, &$addedCount) {

            // 1. Find or Create Order Header
            $order = Order::firstOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'patient_id' => $patientId,
                    'doctor_id' => $user->id,
                    'order_date' => now(),
                    'status' => 'Pending',
                    'notes' => 'CPOE Order'
                ]
            );

            // 2. Determine Initial Status (IPD vs OPD)
            $admission = \App\Models\Admission::where('patient_id', $patientId)
                ->where('status', 'Admitted')
                ->latest()
                ->first();

            $initialStatus = $admission ? 'Pending' : 'Pending Payment';

            // 3. Find or Create Bill
            $bill = Bill::firstOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'patient_id' => $patientId,
                    'status' => 'Unpaid',
                    'created_by_user_id' => $user->id
                ]
            );

            // 4. Process Each Service Item
            foreach ($validated['items'] as $itemData) {
                $service = Service::find($itemData['service_id']);

                if (!$service) continue;

                // DUPLICATE CHECK LOGIC
                // Check if this patient has a pending/active order for this service
                $isDuplicate = OrderItem::where('service_id', $service->id)
                    ->whereIn('status', ['Pending', 'Sample Collected', 'In Progress', 'Pending Payment'])
                    ->whereHas('order', function($q) use ($patientId) {
                        $q->where('patient_id', $patientId);
                    })
                    ->exists();

                if ($isDuplicate) {
                    $duplicates[] = $service->name;
                    continue;
                }

                // Check if already added to THIS specific order object
                if ($order->items()->where('service_id', $service->id)->exists()) {
                    continue;
                }

                // Create Order Item
                // Status is 'Pending' for IPD or 'Pending Payment' for OPD
                OrderItem::create([
                    'order_id' => $order->id,
                    'service_id' => $service->id,
                    'status' => $initialStatus,
                    'cost' => $service->price,
                    'quantity' => 1,
                    'dosage' => $itemData['dosage'] ?? null // Save the instructions
                ]);

                // BILLING LOGIC UPDATE:
                // Only add to the General Bill if it is NOT a Pharmacy item.
                // Pharmacy items are billed by the Pharmacist at the point of dispensation.
                if ($service->department !== 'Pharmacy') {
                    $bill->addService($service, 1);
                }

                $addedCount++;
            }
        });

        // Feedback Messages
        if (count($duplicates) > 0) {
            $msg = "Orders processed ({$addedCount}), but skipped duplicates: " . implode(', ', $duplicates);
            return redirect()->back()->with('error', $msg);
        }

        if ($addedCount === 0) {
            return redirect()->back()->with('info', 'No new orders were added.');
        }

        return redirect()->back()->with('success', 'Orders submitted successfully.');
    }
}
