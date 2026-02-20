<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Service;
use Illuminate\Http\Request;

class BillItemController extends Controller
{
    /**
     * Add a manual item to the bill.
     */
    public function store(Request $request, Bill $bill)
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'quantity'   => 'required|integer|min:1',
        ]);

        $service = Service::findOrFail($validated['service_id']);

        // Use smart logic
        $bill->addService($service, $validated['quantity']);

        return back()->with('success', 'Item added to bill.');
    }

    /**
     * Remove an item from the bill.
     */
    public function destroy(BillItem $billItem)
    {
        $bill = $billItem->bill;
        $billItem->delete();
        $bill->recalculateTotals();

        return back()->with('success', 'Item removed.');
    }
}
