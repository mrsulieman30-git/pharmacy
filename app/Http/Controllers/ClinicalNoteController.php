<?php

namespace App\Http\Controllers;

use App\Models\Admission; // Added to check IPD status
use App\Models\Appointment;
use App\Models\Bill;
use App\Models\ClinicalNote;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\Template;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class ClinicalNoteController extends Controller
{
    /**
     * Show the Consultation Workspace.
     */
    public function create(Appointment $appointment): Response
    {
        $user = Auth::user();

        // 1. Security Check
        if (($user->role === 'doctor' || $user->role === 'clinician') && $appointment->clinician_id !== $user->id) {
            abort(403, 'Unauthorized: This patient is assigned to another doctor.');
        }

        // 2. Load Context
        $appointment->load([
            'patient.vitals' => fn($q) => $q->latest()->take(1),
            'patient.bloodRequests',
            'patient.clinicalNotes', // Required for notes history
            'orders.items.service',
            'clinicalNote'
        ]);

        // 3. Fetch Templates
        $templates = Template::where('is_active', true)->get();
        $defaultTemplate = null;

        if ($appointment->clinicalNote) {
            $defaultTemplate = $templates->find($appointment->clinicalNote->template_id);
        } else {
            $defaultTemplate = $templates->firstWhere('type', 'Consultation') ?? $templates->first();
        }

        // 4. Render View
        return Inertia::render('Appointments/Consultation', [
            'appointment' => $appointment,
            'patient' => $appointment->patient,
            'templates' => $templates,
            'defaultTemplate' => $defaultTemplate,
            'existingNote' => $appointment->clinicalNote,
            'template' => $defaultTemplate, 
            'services' => [], // Handled via API search
            'orderSets' => [], 
            'orderedServiceIds' => $appointment->orders->flatMap(fn($o) => $o->items->pluck('service_id'))->toArray()
        ]);
    }

    /**
     * Store Clinical Note AND Process Orders.
     */
    public function store(Request $request, Appointment $appointment)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'template_id' => 'nullable|exists:templates,id',
            'diagnosis_text' => 'nullable|string',
            'fields' => 'nullable|array',
            'complete_visit' => 'boolean',
            'orders' => 'nullable|array',
            'orders.lab' => 'nullable|array',
            'orders.pharmacy' => 'nullable|array',
            'orders.general' => 'nullable|array',
        ]);

        DB::transaction(function () use ($validated, $appointment, $user, $request) {

            // --- 1. SAVE CLINICAL NOTE ---
            if (!empty($validated['template_id'])) {
                $data = [];
                if (isset($validated['fields'])) {
                    foreach ($validated['fields'] as $fieldId => $value) {
                        $data[] = ['template_field_id' => $fieldId, 'value' => $value];
                    }
                }

                ClinicalNote::updateOrCreate(
                    ['appointment_id' => $appointment->id],
                    [
                        'patient_id' => $appointment->patient_id,
                        'clinician_id' => $user->id,
                        'user_id' => $user->id,
                        'template_id' => $validated['template_id'],
                        'provisional_diagnosis' => $validated['diagnosis_text'],
                        'data' => $data
                    ]
                );
            }

            // --- 2. PROCESS ORDERS ---
            if (!empty($validated['orders'])) {
                $this->processOrders($validated['orders'], $appointment, $user);
            }

            // --- 3. UPDATE APPOINTMENT STATUS ---
            if ($request->input('complete_visit')) {
                $appointment->update(['status' => 'Completed']);
            } else {
                $appointment->update(['status' => 'In Progress']);
            }
        });

        return redirect()->back()->with('success', 'Consultation saved. Orders sent to billing/departments.');
    }

    /**
     * Helper to process orders with IPD/OPD logic.
     */
    private function processOrders(array $orders, Appointment $appointment, $user)
    {
        // Check if patient is currently Admitted (IPD)
        $isAdmitted = Admission::where('patient_id', $appointment->patient_id)
            ->where('status', 'Admitted')
            ->exists();

        // ---------------------------------------------------------
        // A. PHARMACY (Always Direct)
        // ---------------------------------------------------------
        if (!empty($orders['pharmacy'])) {
            $rxOrder = Order::create([
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $user->id,
                'appointment_id' => $appointment->id,
                'order_date' => now(),
                'status' => 'Pending', // Pharmacy sees Pending immediately
                'priority' => 'Routine',
                'notes' => 'Consultation Prescription'
            ]);

            $bill = Bill::firstOrCreate(
                ['patient_id' => $appointment->patient_id, 'status' => 'Unpaid', 'department' => 'Pharmacy'],
                ['created_by_user_id' => $user->id, 'appointment_id' => $appointment->id]
            );

            foreach ($orders['pharmacy'] as $item) {
                if (!empty($item['is_external'])) {
                    OrderItem::create([
                        'order_id' => $rxOrder->id,
                        'service_id' => null,
                        'item_name' => $item['name'] ?? 'External Drug',
                        'status' => 'Pending',
                        'quantity' => $item['quantity'] ?? 1,
                        'cost' => 0,
                        'is_external' => true,
                        'notes' => $item['dose_instruction'] ?? null
                    ]);
                    continue; // Do not bill
                }

                $service = Service::find($item['id']);
                if (!$service) continue;

                $qty = $item['quantity'] ?? 1;
                $cost = $service->price * $qty;

                OrderItem::create([
                    'order_id' => $rxOrder->id,
                    'service_id' => $service->id,
                    'status' => 'Pending',
                    'quantity' => $qty,
                    'cost' => $cost,
                    'notes' => $item['dose_instruction'] ?? null
                ]);

                $bill->addService($service, $qty);
            }
            $bill->refreshTotal();
        }

        // ---------------------------------------------------------
        // B. LAB ORDERS (Hybrid Gate: IPD=Direct, OPD=Bill First)
        // ---------------------------------------------------------
        if (!empty($orders['lab'])) {
            $labOrder = Order::create([
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $user->id,
                'appointment_id' => $appointment->id,
                'order_date' => now(),
                'status' => 'Pending', 
                // NOTE: We set 'Pending' for both. 
                // The LabController Logic (Check 1 & Check 2) handles visibility.
                // IPD 'Pending' -> Visible immediately.
                // OPD 'Pending' -> Hidden until Bill is Paid.
                'priority' => 'Routine',
                'notes' => 'Lab Request'
            ]);

            $bill = Bill::firstOrCreate(
                ['patient_id' => $appointment->patient_id, 'status' => 'Unpaid'],
                ['created_by_user_id' => $user->id, 'appointment_id' => $appointment->id]
            );

            foreach ($orders['lab'] as $item) {
                if (!empty($item['is_external'])) {
                    OrderItem::create([
                        'order_id' => $labOrder->id,
                        'service_id' => null,
                        'item_name' => $item['name'] ?? 'External Lab Test',
                        'status' => 'Pending',
                        'quantity' => 1,
                        'cost' => 0,
                        'is_external' => true,
                        'notes' => $item['notes'] ?? null
                    ]);
                    continue; // Do not bill
                }

                $service = Service::find($item['id']);
                if (!$service) continue;

                OrderItem::create([
                    'order_id' => $labOrder->id,
                    'service_id' => $service->id,
                    'status' => 'Pending',
                    'quantity' => 1,
                    'cost' => $service->price,
                    'notes' => $item['notes'] ?? null
                ]);

                $bill->addService($service, 1);
            }
            $bill->refreshTotal();
        }

        // ---------------------------------------------------------
        // C. GENERAL SERVICES (Hybrid Gate: IPD=Direct, OPD=Bill First)
        // ---------------------------------------------------------
        if (!empty($orders['general'])) {
            $genOrder = Order::create([
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $user->id,
                'appointment_id' => $appointment->id,
                'order_date' => now(),
                'status' => 'Pending',
                'priority' => 'Routine',
                'notes' => 'General Services'
            ]);

            $bill = Bill::firstOrCreate(
                ['patient_id' => $appointment->patient_id, 'status' => 'Unpaid'],
                ['created_by_user_id' => $user->id, 'appointment_id' => $appointment->id]
            );

            foreach ($orders['general'] as $item) {
                if (!empty($item['is_external'])) {
                    OrderItem::create([
                        'order_id' => $genOrder->id,
                        'service_id' => null,
                        'item_name' => $item['name'] ?? 'External Service',
                        'status' => 'Pending',
                        'quantity' => 1,
                        'cost' => 0,
                        'is_external' => true,
                        'notes' => $item['notes'] ?? null
                    ]);
                    continue; // Do not bill
                }

                $service = Service::find($item['id']);
                if (!$service) continue;

                OrderItem::create([
                    'order_id' => $genOrder->id,
                    'service_id' => $service->id,
                    'status' => 'Pending',
                    'quantity' => 1,
                    'cost' => $service->price,
                    'notes' => $item['notes'] ?? null
                ]);

                $bill->addService($service, 1);
            }
            $bill->refreshTotal();
        }
    }
}