<?php

namespace App\Http\Controllers;

use App\Models\PharmacyDispensation;
use App\Models\PharmacyReturn;
use App\Models\InventoryItem;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PharmacyReturnController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'dispensation_id' => 'required|exists:pharmacy_dispensations,id',
            'quantity_returned' => 'required|integer|min:1',
            'reason_code' => 'required|string',
            'restock' => 'boolean',
            'notes' => 'nullable|string'
        ]);

        $dispensation = PharmacyDispensation::with(['inventoryItem', 'orderItem'])->findOrFail($validated['dispensation_id']);

        if ($validated['quantity_returned'] > $dispensation->quantity_dispensed) {
            throw ValidationException::withMessages(['quantity_returned' => 'Cannot return more than was dispensed.']);
        }

        DB::transaction(function () use ($validated, $dispensation) {
            $returnRecord = PharmacyReturn::create([
                'dispensation_id' => $dispensation->id,
                'returned_by_user_id' => Auth::id(),
                'quantity_returned' => $validated['quantity_returned'],
                'reason_code' => $validated['reason_code'],
                'restocked' => $validated['restock'] ?? false,
                'notes' => $validated['notes'],
            ]);

            // Adjust dispensation
            $dispensation->decrement('quantity_dispensed', $validated['quantity_returned']);

            // Adjust order item if all items are returned
            if ($dispensation->quantity_dispensed == 0) {
                $dispensation->orderItem->update(['status' => 'Returned']);
            }

            // Restock inventory if requested
            if ($returnRecord->restocked) {
                $inventoryItem = $dispensation->inventoryItem;
                if ($inventoryItem) {
                    $inventoryItem->increment('quantity_in_stock', $validated['quantity_returned']);
                }
            }
        });

        return redirect()->back()->with('success', 'Medication returned successfully.');
    }
}
