<?php

namespace App\Http\Controllers;

use App\Models\LabResult;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MentionSearchController extends Controller
{
    /**
     * Search for mentionable entities: patients, lab results, services.
     */
    public function search(Request $request): JsonResponse
    {
        $q = $request->get('q', '');
        $type = $request->get('type', 'all'); // all, patient, lab_result, service

        if (strlen($q) < 1) {
            return response()->json([]);
        }

        $results = collect();

        // Search Patients
        if (in_array($type, ['all', 'patient'])) {
            $patients = Patient::where(function ($query) use ($q) {
                    $query->where('name', 'like', "%{$q}%")
                        ->orWhere('id', $q)
                        ->orWhere('national_id', 'like', "%{$q}%");
                })
                ->select('id', 'name', 'national_id')
                ->limit(5)
                ->get()
                ->map(fn($p) => [
                    'type' => 'patient',
                    'id' => $p->id,
                    'label' => "{$p->name} (ID: {$p->id})",
                    'icon' => 'user',
                    'url' => "/patients/{$p->id}",
                ]);
            $results = $results->merge($patients);
        }

        // Search Lab Results (by order item)
        if (in_array($type, ['all', 'lab_result'])) {
            $labResults = OrderItem::where('type', 'Lab')
                ->where(function ($query) use ($q) {
                    $query->where('id', $q)
                        ->orWhereHas('order.patient', function ($pq) use ($q) {
                            $pq->where('name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('service', function ($sq) use ($q) {
                            $sq->where('name', 'like', "%{$q}%");
                        });
                })
                ->with(['order.patient:id,name', 'service:id,name'])
                ->limit(5)
                ->get()
                ->map(fn($oi) => [
                    'type' => 'lab_result',
                    'id' => $oi->id,
                    'label' => ($oi->service->name ?? 'Test') . " #{$oi->id} — " . ($oi->order->patient->name ?? 'Unknown'),
                    'icon' => 'beaker',
                    'url' => "/lab/results/{$oi->id}/report-data",
                ]);
            $results = $results->merge($labResults);
        }

        // Search Services
        if (in_array($type, ['all', 'service'])) {
            $services = Service::where('name', 'like', "%{$q}%")
                ->select('id', 'name', 'category')
                ->limit(5)
                ->get()
                ->map(fn($s) => [
                    'type' => 'service',
                    'id' => $s->id,
                    'label' => "{$s->name}" . ($s->category ? " ({$s->category})" : ''),
                    'icon' => 'clipboard',
                    'url' => "/admin/services/{$s->id}",
                ]);
            $results = $results->merge($services);
        }

        return response()->json($results->values());
    }
}
