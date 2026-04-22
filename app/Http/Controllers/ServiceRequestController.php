<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ServiceRequestController extends Controller
{
    /**
     * Display the reception service request page.
     * Only accessible by admin, superadmin, and receptionist roles.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $allowedRoles = ['admin', 'superadmin', 'receptionist'];

        if (!in_array(strtolower($user->role), $allowedRoles)) {
            abort(403, 'Access restricted to administrative staff.');
        }

        // Load all active non-pharmacy services grouped by department
        $services = Service::where('status', '!=', 'inactive')
            ->whereNotNull('department')
            ->where('department', '!=', 'Pharmacy')
            ->orderBy('department')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'price', 'department', 'category', 'description']);

        $departments = $services->pluck('department')->unique()->values();

        return Inertia::render('Reception/ServiceRequest', [
            'services'    => $services,
            'departments' => $departments,
        ]);
    }

    /**
     * Handle patient search via AJAX.
     */
    public function searchPatients(Request $request)
    {
        $query = $request->get('q', '');
        if (strlen($query) < 2) return response()->json([]);

        $patients = Patient::where(function ($q) use ($query) {
            $q->where('first_name', 'like', "%{$query}%")
              ->orWhere('last_name', 'like', "%{$query}%")
              ->orWhere('uhid', 'like', "%{$query}%")
              ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$query}%"]);
        })
        ->limit(10)
        ->get(['id', 'first_name', 'last_name', 'uhid', 'photo_capture_path', 'date_of_birth', 'gender', 'primary_phone'])
        ->map(function ($p) {
            return [
                'id'            => $p->id,
                'first_name'    => $p->first_name,
                'last_name'     => $p->last_name,
                'uhid'          => $p->uhid,
                'photo_url'     => $p->photo_capture_path ? asset('storage/' . $p->photo_capture_path) : null,
                'date_of_birth' => $p->date_of_birth,
                'gender'        => $p->gender,
                'phone'         => $p->primary_phone,
            ];
        });

        return response()->json($patients);
    }

    /**
     * Submit a service order from reception.
     * Creates an Order, OrderItems, and auto-bills non-pharmacy services.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $allowedRoles = ['admin', 'superadmin', 'receptionist'];

        if (!in_array(strtolower($user->role), $allowedRoles)) {
            abort(403);
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'items'      => 'required|array|min:1',
            'items.*.service_id' => 'required|exists:services,id',
            'notes'      => 'nullable|string|max:1000',
        ]);

        $patient   = Patient::findOrFail($validated['patient_id']);
        $addedCount = 0;
        $duplicates = [];

        DB::transaction(function () use ($validated, $patient, $user, &$addedCount, &$duplicates) {

            // Create a dedicated Reception Order (no appointment)
            $order = Order::create([
                'patient_id'   => $patient->id,
                'clinician_id' => $user->id,
                'order_date'   => now(),
                'status'       => 'Pending',
                'notes'        => 'Reception Request' . ($validated['notes'] ? ': ' . $validated['notes'] : ''),
            ]);

            // Find or create a standalone bill for this reception request
            $bill = Bill::create([
                'patient_id'          => $patient->id,
                'status'              => 'Unpaid',
                'created_by_user_id'  => $user->id,
                'department'          => 'Reception',
                'notes'               => 'Reception Service Request',
            ]);

            foreach ($validated['items'] as $itemData) {
                $service = Service::find($itemData['service_id']);
                if (!$service || $service->department === 'Pharmacy') continue;

                // Duplicate check / Update Logic: update if this patient already has a pending order for this service
                $existingItem = OrderItem::where('service_id', $service->id)
                    ->whereIn('status', ['Pending', 'Pending Payment', 'Sample Collected', 'In Progress', 'Radiology Scheduled', 'OT Scheduled'])
                    ->whereHas('order', fn($q) => $q->where('patient_id', $patient->id))
                    ->latest()
                    ->first();

                if ($existingItem) {
                    if (in_array($existingItem->status, ['Pending', 'Pending Payment'])) {
                        $existingItem->update([
                            'quantity' => 1, // Reception orders usually 1, but we update to be safe
                            'cost' => $service->price,
                        ]);
                        
                        // Update the bill item if it exists in the current bill
                        $billItem = $bill->items()->where('service_id', $service->id)->first();
                        if ($billItem) {
                            $billItem->update(['amount' => $service->price]);
                        } else {
                             $bill->addService($service, 1);
                        }
                        $addedCount++;
                        continue;
                    } else {
                        $duplicates[] = $service->name;
                        continue;
                    }
                }

                OrderItem::create([
                    'order_id'   => $order->id,
                    'service_id' => $service->id,
                    'status'     => 'Pending',
                    'cost'       => $service->price,
                    'quantity'   => 1,
                ]);

                // Auto-bill this service to the reception bill
                $bill->addService($service, 1);

                $addedCount++;
            }

            // Clean up the bill if nothing was actually added
            if ($addedCount === 0) {
                $bill->forceDelete();
                $order->forceDelete();
            }
        });

        if ($addedCount === 0 && count($duplicates) > 0) {
            return back()->with('error', 'All selected services were already pending for this patient: ' . implode(', ', $duplicates));
        }

        if ($addedCount === 0) {
            return back()->with('error', 'No orders were added. Please check your selection.');
        }

        $msg = "{$addedCount} service(s) ordered successfully for {$patient->first_name} {$patient->last_name}.";
        if (count($duplicates) > 0) {
            $msg .= ' Skipped duplicates: ' . implode(', ', $duplicates);
        }

        return back()->with('success', $msg);
    }
}
