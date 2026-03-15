<?php

namespace App\Http\Controllers;

use App\Models\LabInventoryItem;
use App\Models\LabStockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class LabInventoryController extends Controller
{
    /**
     * Display the inventory list with filters.
     */
    public function index(Request $request): Response
    {
        $query = LabInventoryItem::query();

        // Search Filter
        if ($request->input('search')) {
            $search = $request->input('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('brand', 'like', "%{$search}%");
            });
        }

        // Category Filter
        if ($request->input('category')) {
            $query->where('sub_category', $request->input('category'));
        }

        // Status Filter
        if ($request->input('filter') === 'low_stock') {
            $query->whereColumn('quantity_in_stock', '<=', 'reorder_level');
        } elseif ($request->input('filter') === 'expired') {
            $query->whereDate('expiry_date', '<', now());
        }

        $items = $query->latest()
            ->paginate(10)
            ->withQueryString();

        // Generate general statistics
        $stats = [
            'total_items' => LabInventoryItem::count(),
            'low_stock' => LabInventoryItem::whereColumn('quantity_in_stock', '<=', 'reorder_level')->count(),
            'value' => LabInventoryItem::sum(LabInventoryItem::raw('quantity_in_stock * unit_cost'))
        ];

        // Advanced Reporting (30 day consumption chart)
        $consumptionTrends = LabStockTransaction::select(
            \Illuminate\Support\Facades\DB::raw('DATE(created_at) as date'),
            \Illuminate\Support\Facades\DB::raw('SUM(ABS(quantity)) as consumed_qty')
        )
        ->where('quantity', '<', 0)
        ->where('created_at', '>=', Carbon::now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date', 'asc')
        ->get();

        $itemUsage = LabStockTransaction::select('lab_inventory_item_id', \Illuminate\Support\Facades\DB::raw('SUM(ABS(quantity)) as total_consumed'))
            ->where('quantity', '<', 0)
            ->where('created_at', '>=', Carbon::now()->subDays(30))
            ->groupBy('lab_inventory_item_id')
            ->with('inventoryItem')
            ->orderByDesc('total_consumed')
            ->take(5)
            ->get();

        return Inertia::render('Laboratory/Inventory/Index', [
            'items' => $items,
            'filters' => $request->only(['search', 'category', 'filter']),
            'stats' => $stats,
            'reports' => [
                'consumption_trends' => $consumptionTrends,
                'top_consumed' => $itemUsage
            ]
        ]);
    }

    /**
     * Show the form for creating a new item.
     */
    public function create(): Response
    {
        return Inertia::render('Laboratory/Inventory/Create');
    }

    /**
     * Store a newly created item in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:255|unique:lab_inventory_items,sku',
            'brand' => 'nullable|string|max:255',
            'batch_number' => 'nullable|string|max:255',
            'expiry_date' => 'nullable|date',
            'item_type' => 'required|string',
            'sub_category' => 'nullable|string',
            'quantity_in_stock' => 'required|numeric|min:0',
            'reorder_level' => 'required|numeric|min:0',
            'unit' => 'required|string',
            'sub_units' => 'nullable|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'currency' => 'required|string',
            'supplier' => 'nullable|string',
            'description' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
        ]);

        // Handle Photo Upload
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('lab_inventory', 'public');
            $validated['photo_url'] = Storage::url($path);
        }

        $item = LabInventoryItem::create($validated);

        // Log Initial Stock
        if ($validated['quantity_in_stock'] > 0) {
            LabStockTransaction::create([
                'lab_inventory_item_id' => $item->id,
                'transaction_type' => 'Initial Stock',
                'quantity' => $validated['quantity_in_stock'],
                'user_id' => Auth::id(),
                'notes' => 'Initial item creation'
            ]);
        }

        return redirect()->route('lab-inventory.index')->with('success', 'Item added to inventory.');
    }

    /**
     * Show the form for editing the specified item.
     */
    public function edit($id): Response
    {
        $item = LabInventoryItem::findOrFail($id);
        return Inertia::render('Laboratory/Inventory/Edit', [
            'item' => $item
        ]);
    }

    /**
     * Update the specified item in storage.
     */
    public function update(Request $request, $id)
    {
        $item = LabInventoryItem::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:255|unique:lab_inventory_items,sku,' . $item->id,
            'brand' => 'nullable|string',
            'batch_number' => 'nullable|string',
            'expiry_date' => 'nullable|date',
            'item_type' => 'required|string',
            'sub_category' => 'nullable|string',
            'quantity_in_stock' => 'required|numeric|min:0',
            'reorder_level' => 'required|numeric|min:0',
            'unit' => 'required|string',
            'sub_units' => 'nullable|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'currency' => 'required|string',
            'supplier' => 'nullable|string',
            'description' => 'nullable|string',
            'photo' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('lab_inventory', 'public');
            $validated['photo_url'] = Storage::url($path);
        }

        // Check for manual quantity change to log it
        $qtyDiff = $validated['quantity_in_stock'] - $item->quantity_in_stock;

        $item->update($validated);

        if ($qtyDiff !== 0) {
            LabStockTransaction::create([
                'lab_inventory_item_id' => $item->id,
                'transaction_type' => $qtyDiff > 0 ? 'Manual Adjustment (Add)' : 'Manual Adjustment (Remove)',
                'quantity' => $qtyDiff,
                'user_id' => Auth::id(),
                'notes' => 'Updated via edit form',
            ]);
        }

        return redirect()->route('lab-inventory.index')->with('success', 'Item updated successfully.');
    }

    /**
     * Remove the specified item from storage.
     */
    public function destroy($id)
    {
        $item = LabInventoryItem::findOrFail($id);
        $item->delete();
        return redirect()->route('lab-inventory.index')->with('success', 'Item deleted successfully.');
    }

    /**
     * Quick Adjust Stock (AJAX action from Index).
     */
    public function exportCsv(Request $request)
    {
        $items = LabInventoryItem::all();

        $hospitalName = \App\Models\Setting::where('key', 'hospital_name')->value('value') ?? 'HMS Hospital';
        $date = Carbon::now()->format('Y-m-d H:i:s');
        $user = Auth::user()->name;

        $filename = "lab_inventory_export_{$date}.csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use ($items, $hospitalName, $date, $user) {
            $file = fopen('php://output', 'w');

            // Header Meta Data
            fputcsv($file, [$hospitalName]);
            fputcsv($file, ["Laboratory Inventory Report"]);
            fputcsv($file, ["Generated By: $user"]);
            fputcsv($file, ["Date: $date"]);
            fputcsv($file, []); // Empty row

            // Data Headers
            fputcsv($file, ['ID', 'Item Name', 'SKU', 'Brand', 'Category', 'Batch', 'Expiry Date', 'Qty in Stock', 'Unit', 'Unit Cost', 'Reorder Level']);

            foreach ($items as $item) {
                fputcsv($file, [
                    $item->id,
                    $item->name,
                    $item->sku,
                    $item->brand,
                    $item->sub_category,
                    $item->batch_number,
                    $item->expiry_date,
                    $item->quantity_in_stock,
                    $item->unit,
                    $item->unit_cost,
                    $item->reorder_level
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function adjustStock(Request $request, $id)
    {
        $validated = $request->validate([
            'amount' => 'required|integer|min:1',
            'operation' => 'required|in:add,remove',
            'notes' => 'nullable|string'
        ]);

        $item = LabInventoryItem::findOrFail($id);
        $amount = $validated['amount'];

        if ($validated['operation'] === 'remove') {
            if ($item->quantity_in_stock < $amount) {
                return back()->withErrors(['quantity' => 'Insufficient stock.']);
            }
            $amount = -$amount;
        }

        $item->increment('quantity_in_stock', $amount);

        LabStockTransaction::create([
            'lab_inventory_item_id' => $item->id,
            'transaction_type' => $validated['operation'] === 'add' ? 'Restock' : 'Usage',
            'quantity' => $amount,
            'user_id' => Auth::id(),
            'notes' => $validated['notes'] ?? 'Quick adjust from dashboard',
        ]);

        return back()->with('success', 'Stock updated.');
    }
}
