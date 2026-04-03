<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Bill;
use App\Models\MedicationAdministration;
use App\Models\MedicationDose;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class IPDPrescriptionController extends Controller
{
    public function create(Admission $admission)
    {
        return Inertia::render('IPD/Prescriptions/Create', [
            'admission' => $admission->load(['patient', 'bed']),
            // Hide prices from this list if strictly needed, though search API handles most of it
            'drugs' => Service::where(function($q) {
                            $q->where('department', 'Pharmacy')->orWhere('category', 'Drug');
                        })->orderBy('name')->get(['id', 'name', 'code']) // Removed 'price'
        ]);
    }

    public function store(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'drug_name'    => 'required|string',
            'service_id'   => 'required|exists:services,id',
            'dosage'       => 'required|string',
            'frequency'    => 'required|integer|min:1',
            'duration_days' => 'required|integer|min:1',
            'notes'        => 'nullable|string'
        ]);

        // ──────────────────────────────────────────────────────────────────────
        // SERVER-SIDE ALLERGY GUARD
        // Check if the prescribed drug matches any of the patient's allergies.
        // This is a safety net; the frontend Vue component also performs this
        // check in real-time, but this guarantees backend integrity.
        // ──────────────────────────────────────────────────────────────────────
        $patient   = $admission->patient;
        $allergies = is_array($patient->allergies) ? $patient->allergies : [];

        if (!empty($allergies)) {
            $drugNameLower = strtolower($validated['drug_name']);
            foreach ($allergies as $allergy) {
                $allergyLower = strtolower(is_array($allergy) ? ($allergy['substance'] ?? $allergy['name'] ?? '') : (string) $allergy);
                if ($allergyLower && (str_contains($drugNameLower, $allergyLower) || str_contains($allergyLower, $drugNameLower))) {
                    return back()->withErrors([
                        'drug_name' => "⛔ ALLERGY ALERT: Patient {$patient->full_name} is recorded as allergic to \"{$allergyLower}\". This prescription has been blocked. Confirm with a senior clinician before overriding.",
                    ])->withInput();
                }
            }
        }

        DB::transaction(function () use ($validated, $admission) {
            $user = Auth::user();

            // 1. Create Pharmacy Order Header
            $order = Order::create([
                'patient_id' => $admission->patient_id,
                'doctor_id' => $user->id,
                'appointment_id' => $admission->appointment_id,
                'status' => 'Pending',
                'priority' => 'Routine',
                'notes' => "IPD Rx: {$validated['drug_name']} (Bed: {$admission->bed->bed_number})"
            ]);

            // 2. Create Order Item
            $service = Service::findOrFail($validated['service_id']);
            $totalQty = $validated['frequency'] * $validated['duration_days'];

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'service_id' => $service->id,
                'status' => 'Pending', // Pharmacy needs to dispense this
                'cost' => $service->price * $totalQty, // Cost is calculated but hidden from doctor view
                'quantity' => $totalQty,
                'notes' => $validated['notes']
            ]);

            // 3. Add to Bill (Background process)
            $bill = Bill::firstOrCreate(
                ['patient_id' => $admission->patient_id, 'status' => 'Unpaid'],
                ['created_by_user_id' => $user->id]
            );
            $bill->addService($service, $totalQty);

            // 4. Create MAR Parent Record
            // Now this works because 'frequency' exists and 'scheduled_time' is nullable
            $mar = MedicationAdministration::create([
                'admission_id' => $admission->id,
                'order_item_id' => $orderItem->id,
                'drug_name' => $validated['drug_name'],
                'dose' => $validated['dosage'],
                'frequency' => $validated['frequency'],
                'duration_days' => $validated['duration_days'],
                'status' => 'Pending',
                'ordered_by_user_id' => $user->id
            ]);

            // 5. GENERATE THE CHECKLIST IMMEDIATELY
            // This ensures the popup has data (timings, doctor, etc) right away
            $startTime = Carbon::now();
            $intervalHours = 24 / $validated['frequency'];

            for ($day = 0; $day < $validated['duration_days']; $day++) {
                for ($doseNum = 0; $doseNum < $validated['frequency']; $doseNum++) {

                    $scheduledTime = $startTime->copy()->addDays($day)->addHours($doseNum * $intervalHours);

                    MedicationDose::create([
                        'medication_administration_id' => $mar->id,
                        'scheduled_time' => $scheduledTime,
                        'status' => 'Pending'
                    ]);
                }
            }

            // 6. Notify Pharmacist
            try {
                $pharmacists = \App\Models\User::where('role', 'Pharmacist')->get();
                if ($pharmacists->count() > 0) {
                    \Illuminate\Support\Facades\Notification::send($pharmacists, new \App\Notifications\AppNotification(
                        'New Prescription',
                        "New order for {$admission->patient->first_name} (Bed: {$admission->bed->bed_number})",
                        route('pharmacy.index'),
                        'info'
                    ));
                }
            } catch (\Exception $e) {
                // Log or ignore failures in dispatching to prevent full rollback
                \Illuminate\Support\Facades\Log::error("Prescription Notify Error: " . $e->getMessage());
            }
        });

        return redirect()->route('ipd.patient.dashboard', $admission->id)
            ->with('success', 'Prescription sent to Pharmacy.');
    }
}
