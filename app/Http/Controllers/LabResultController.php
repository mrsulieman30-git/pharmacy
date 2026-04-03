<?php

namespace App\Http\Controllers;

use App\Models\LabResult;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LabResultController extends Controller
{
    public function create(OrderItem $orderItem): Response
    {
        $orderItem->load(['order.patient', 'service.referenceRanges']);

        return Inertia::render('Laboratory/Results/Create', [
            'orderItem' => $orderItem,
        ]);
    }

    public function store(Request $request, OrderItem $orderItem)
    {
        $validated = $request->validate([
            'result_value' => 'required|string|max:255',
            'result_numeric' => 'nullable|numeric',
            'notes' => 'nullable|string',
        ]);

        $orderItem->load(['order.patient', 'service.referenceRanges']);
        $patient = $orderItem->order->patient;
        $service = $orderItem->service;
        $flag = null;
        $referenceRangeText = null;

        if (isset($validated['result_numeric'])) {
            $resultValue = (float) $validated['result_numeric'];

            // Find matching range based on age/gender
            $matchingRange = null;
            if ($service->referenceRanges) {
                 $matchingRange = $service->referenceRanges->first(function ($range) use ($patient) {
                    return $patient->age >= $range->age_min
                        && $patient->age <= $range->age_max
                        && ($range->gender === 'All' || $range->gender === $patient->gender);
                });
            }

            if ($matchingRange) {
                $referenceRangeText = "{$matchingRange->range_low} - {$matchingRange->range_high}";
                if ($matchingRange->critical_low !== null && $resultValue < $matchingRange->critical_low) {
                    $flag = 'Critical Low';
                } elseif ($matchingRange->critical_high !== null && $resultValue > $matchingRange->critical_high) {
                    $flag = 'Critical High';
                } elseif ($resultValue < $matchingRange->range_low) {
                    $flag = 'Low';
                } elseif ($resultValue > $matchingRange->range_high) {
                    $flag = 'High';
                } else {
                    $flag = 'Normal';
                }
            }
        }

        LabResult::create([
            'order_item_id' => $orderItem->id,
            'result_value' => $validated['result_value'],
            'result_numeric' => $validated['result_numeric'] ?? null,
            'units' => $service->units,
            'reference_range' => $referenceRangeText,
            'flag' => $flag,
            'notes' => $validated['notes'],
            'entered_by_user_id' => Auth::id(),
        ]);

        $orderItem->update(['status' => 'Result Ready']);

        // Notify Doctor
        try {
            $doctor = $orderItem->order->doctor;
            if ($doctor) {
                // Find active admission for dashboard link fallback
                $admission = \App\Models\Admission::where('patient_id', $patient->id)->where('status', 'Admitted')->first();
                $link = $admission 
                    ? route('ipd.patient.dashboard', $admission->id) 
                    : route('ipd.index'); // Backwards fallback

                $doctor->notify(new \App\Notifications\AppNotification(
                    'Lab Result Ready',
                    "Result for {$patient->first_name} - {$service->name} is ready.",
                    $link,
                    'success'
                ));
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Lab Result Notify Error: " . $e->getMessage());
        }

        return redirect()->route('lab.index')->with('success', 'Result entered successfully.');
    }

    /**
     * Verify a lab result.
     */
    public function verifyResult(Request $request, LabResult $labResult)
    {
        DB::transaction(function () use ($labResult) {
            $labResult->update([
                'verified_by_user_id' => Auth::id(),
                'verified_at' => now(),
            ]);

            $labResult->orderItem->update(['status' => 'Completed']);
        });

        return back()->with('success', 'Result verified successfully.');
    }

    /**
     * Reject a lab result (Return to processing/collected status).
     */
    public function rejectResult(Request $request, LabResult $labResult)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string'
        ]);

        DB::transaction(function () use ($labResult, $validated) {
            // Log rejection notes if you have an audit trail or notes field
            // $labResult->update(['notes' => $labResult->notes . "\nREJECTED: " . $validated['reason']]);

            // Delete the bad result so it can be re-entered
            $labResult->delete();

            // Revert status to 'Sample Collected' so it appears in Entry queue again
            $labResult->orderItem->update(['status' => 'Sample Collected']);
        });

        return back()->with('warning', 'Result rejected and sent back for re-entry.');
    }
}
