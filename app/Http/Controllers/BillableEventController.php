<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\BillableEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class BillableEventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/BillableEvents/Index', [
            'billableEvents' => BillableEvent::where('status', 'Pending')->with(['patient', 'service'])->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|integer|exists:patients,id',
            'service_id' => 'required|integer|exists:services,id',
        ]);

        BillableEvent::create([
            'patient_id' => $validated['patient_id'],
            'service_id' => $validated['service_id'],
            'status' => 'Pending',
        ]);

        return redirect()->back()->with('success', 'Billable event queued.');
    }

    public function generateBill(Request $request)
    {
        $validated = $request->validate([
            'event_ids' => 'required|array|min:1',
            'event_ids.*' => 'required|integer|exists:billable_events,id',
        ]);

        $events = BillableEvent::with(['service', 'patient'])->find($validated['event_ids']);

        if ($events->isEmpty()) return back();

        $patientId = $events->first()->patient_id;

        // Validate same patient
        if ($events->pluck('patient_id')->unique()->count() > 1) {
            return redirect()->back()->with('error', 'All events must belong to the same patient.');
        }

        DB::transaction(function () use ($patientId, $events) {
            // Create New Bill
            $bill = Bill::create([
                'patient_id' => $patientId,
                'status' => 'Unpaid',
                'created_by_user_id' => Auth::id()
            ]);

            foreach ($events as $event) {
                // Use Smart Logic for insurance calculation
                $bill->addService($event->service);

                // Mark event as billed
                $event->update(['status' => 'Billed', 'bill_id' => $bill->id]);
            }
        });

        return redirect()->back()->with('success', 'Bill generated from events successfully.');
    }
}
