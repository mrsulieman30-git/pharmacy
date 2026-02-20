<?php

namespace App\Listeners;

use App\Events\AppointmentCompleted;
use App\Models\Bill;
use App\Models\Service;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GenerateBillForAppointment implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(AppointmentCompleted $event): void
    {
        $appointment = $event->appointment;

        if (!$appointment || !$appointment->id) {
            return;
        }

        Log::info("Starting bill generation for Appointment #{$appointment->id}");

        DB::transaction(function () use ($appointment) {
            // 1. Create or Retrieve the Bill Shell
            $bill = Bill::firstOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'patient_id'         => $appointment->patient_id ?? null,
                    'total_amount'       => 0,
                    'insurance_amount'   => 0,
                    'patient_co_pay'     => 0,
                    'status'             => 'Unpaid',
                    'created_by_user_id' => $appointment->clinician_id ?? null,
                ]
            );

            // 2. Gather Services to Bill
            // A. From linked Orders (Labs, Pharmacy, etc.)
            // Ensure we load the relationship to access items
            $appointment->load('orders.items.service');

            $servicesToBill = collect();

            if ($appointment->orders) {
                foreach ($appointment->orders as $order) {
                    if ($order->items) {
                        foreach ($order->items as $item) {
                            if ($item->service) {
                                $servicesToBill->push($item->service);
                            }
                        }
                    }
                }
            }

            // B. From direct Appointment Service ID (if applicable)
            if (!empty($appointment->service_id)) {
                $apptService = Service::find($appointment->service_id);
                if ($apptService) $servicesToBill->push($apptService);
            }

            // C. Fallback: Default Consultation Service
            // Only add if list is empty OR explicitly configured to always add consultation
            if ($servicesToBill->isEmpty()) {
                $consultationService = Service::where('name', 'Consultation')->first();
                if ($consultationService) {
                    $servicesToBill->push($consultationService);
                } else {
                    Log::warning("No 'Consultation' service found in DB. Bill #{$bill->id} might be empty.");
                }
            }

            // 3. Add Services to Bill (Idempotent Check)
            // We check if the service is already on the bill to avoid duplicates on re-runs
            $existingServiceIds = $bill->items()->pluck('service_id')->toArray();

            foreach ($servicesToBill as $service) {
                // Only add if not already billed
                if (!in_array($service->id, $existingServiceIds)) {
                    try {
                        $bill->addService($service);
                        Log::info("Added Service '{$service->name}' to Bill #{$bill->id}");
                    } catch (\Exception $e) {
                        Log::error("Failed to add service to bill #{$bill->id}: " . $e->getMessage());
                    }
                }
            }

            // 4. Final Recalculation
            $bill->recalculateTotals();
        });
    }
}
