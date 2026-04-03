<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\LabResult;
use App\Models\LabAnalyzerMapping;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LabIntegrationController extends Controller
{
    /**
     * POST /api/v1/lab-integration/results
     * Receive results from an external analyzer middleware.
     */
    public function results(Request $request)
    {
        $token = $request->header('X-Analyzer-Token');
        $systemToken = config('services.lab.analyzer_token', 'lab-dev-token-2026');

        if ($token !== $systemToken) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'accession_number' => 'required|string', // Barcode/Lab Ref
            'analyzer_id' => 'nullable|string',
            'results' => 'required|array',
            'results.*.code' => 'required|string', // Analyzer-specific code (e.g., HGB)
            'results.*.value' => 'required',
            'results.*.unit' => 'nullable|string',
        ]);

        $labOrder = LabOrder::where('lab_ref', $validated['accession_number'])->first();

        if (!$labOrder) {
            return response()->json(['error' => 'Lab Order not found for accession: ' . $validated['accession_number']], 404);
        }

        $processedCount = 0;
        $errors = [];

        DB::transaction(function () use ($validated, $labOrder, &$processedCount, &$errors) {
            foreach ($validated['results'] as $res) {
                // 1. Find mapping
                $mapping = LabAnalyzerMapping::where('analyzer_code', $res['code'])
                    ->when($validated['analyzer_id'], function($q) use ($validated) {
                        return $q->where('analyzer_id', $validated['analyzer_id']);
                    })
                    ->first();

                if (!$mapping) {
                    $errors[] = "No mapping found for analyzer code: " . $res['code'];
                    continue;
                }

                // 2. Find matching OrderItem for this test and order
                $orderItem = OrderItem::where('order_id', $labOrder->order_id)
                    ->whereHas('service.labTest', function($q) use ($mapping) {
                        $q->where('id', $mapping->lab_test_id);
                    })
                    ->first();

                if (!$orderItem) {
                    $errors[] = "Test (" . $res['code'] . ") not requested for this order.";
                    continue;
                }

                // 3. Create/Update Result
                $numVal = is_numeric($res['value']) ? (float)$res['value'] : null;

                LabResult::updateOrCreate(
                    [
                        'order_item_id' => $orderItem->id,
                        'lab_test_id' => $mapping->lab_test_id
                    ],
                    [
                        'lab_order_id' => $labOrder->id,
                        'result_value' => (string) $res['value'],
                        'result_numeric' => $numVal,
                        'units' => $res['unit'] ?? $mapping->test->units ?? '',
                        'flag' => 'Normal', // Default, will be updated by system if rules exist
                        'notes' => 'Auto-imported from analyzer: ' . ($validated['analyzer_id'] ?? 'Unknown'),
                    ]
                );

                // 4. Update status
                $orderItem->update(['status' => 'Result Ready']);
                $processedCount++;
            }
        });

        return response()->json([
            'success' => true,
            'processed' => $processedCount,
            'errors' => $errors
        ]);
    }
}
