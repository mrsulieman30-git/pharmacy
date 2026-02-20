<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\OrderItem;
use App\Models\PharmacyDispensation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PharmacyDispensationController extends Controller
{
    /**
     * Store the dispensation record (Process the "Dispense" button).
     */
    public function store(Request $request, $orderItemId)
    {
        $orderItem = OrderItem::with('service')->findOrFail($orderItemId);
        $isControlled = $orderItem->service->is_controlled_substance ?? false;

        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity_dispensed' => 'required|integer|min:1',
            // Verification required only if controlled
            'verifier_email' => $isControlled ? 'required|email|exists:users,email' : 'nullable',
            'verifier_password' => $isControlled ? 'required|string' : 'nullable',
        ]);

        // 1. Inventory Check
        $inventoryItem = InventoryItem::findOrFail($validated['inventory_item_id']);

        if ($inventoryItem->quantity_in_stock < $validated['quantity_dispensed']) {
            throw ValidationException::withMessages(['quantity_dispensed' => 'Insufficient stock in selected batch.']);
        }

        // 2. Controlled Substance Verification
        $verifierId = null;
        if ($isControlled) {
            $verifier = User::where('email', $validated['verifier_email'])->first();

            // Check credentials
            if (!$verifier || !Hash::check($validated['verifier_password'], $verifier->password)) {
                throw ValidationException::withMessages(['verifier_password' => 'Invalid witness credentials.']);
            }

            // Prevent self-verification
            if ($verifier->id === Auth::id()) {
                throw ValidationException::withMessages(['verifier_email' => 'Dispenser cannot witness themselves.']);
            }

            $verifierId = $verifier->id;
        }

        // 3. Transaction
        DB::transaction(function () use ($validated, $orderItem, $inventoryItem, $verifierId) {
            // Create Dispensation Record
            PharmacyDispensation::create([
                'order_item_id' => $orderItem->id,
                'inventory_item_id' => $inventoryItem->id,
                'quantity_dispensed' => $validated['quantity_dispensed'],
                'dispensed_by_user_id' => Auth::id(),
                'verified_by_user_id' => $verifierId,
                'verified_at' => $verifierId ? now() : null,
            ]);

            // Decrement Stock
            $inventoryItem->decrement('quantity_in_stock', $validated['quantity_dispensed']);

            // Update Order Status
            $orderItem->update(['status' => 'Completed']);
        });

        return redirect()->back()->with('success', 'Medication dispensed successfully.');
    }
}
