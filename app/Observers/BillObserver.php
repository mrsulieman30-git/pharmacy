<?php

namespace App\Observers;

use App\Models\Bill;
use App\Models\OrderItem;

class BillObserver
{
    /**
     * Handle the Bill "updated" event.
     */
    public function updated(Bill $bill)
    {
        // Check if status changed to 'Paid'
        if ($bill->isDirty('status') && $bill->status === 'Paid') {

            // 1. Get all services inside this bill
            $serviceIds = $bill->items->pluck('service_id');

            // 2. Find blocked Clinical Orders for this Patient matching these services
            // We look for 'Pending Payment' status
            OrderItem::whereHas('order', function($q) use ($bill) {
                    $q->where('patient_id', $bill->patient_id);
                })
                ->whereIn('service_id', $serviceIds)
                ->where('status', 'Pending Payment')
                ->update(['status' => 'Pending']); // Unlock for Lab
        }
    }
}
