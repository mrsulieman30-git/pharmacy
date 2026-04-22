<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\OrderItem;
use Carbon\Carbon;

class QueueDisplayController extends Controller
{
    public function patient()
    {
        $today = Carbon::today();
        
        // Fetch active lab orders for today
        $items = OrderItem::with(['order.patient', 'service'])
            ->whereHas('service', function($q) {
                $q->where('department', 'Laboratory');
            })
            ->whereDate('created_at', $today)
            ->whereNotIn('status', ['Completed', 'Cancelled'])
            ->get();

        // Group by patient
        $patientsMap = [];
        foreach ($items as $item) {
            $patient = $item->order->patient ?? null;
            if (!$patient) continue;
            
            $pid = $patient->id;
            if (!isset($patientsMap[$pid])) {
                $patientsMap[$pid] = [
                    'id' => $pid,
                    'uhid' => $patient->uhid,
                    'name' => $patient->first_name . ' ' . substr($patient->last_name, 0, 1) . '.', // Privacy format
                    'status' => 'Pending Collection',
                    'updated_at' => $item->updated_at
                ];
            }
            
            // Priority resolution
            $currentStatus = $patientsMap[$pid]['status'];
            $itemStatus = $item->status;
            
            if ($itemStatus == 'Result Ready') {
                $patientsMap[$pid]['status'] = 'Result Ready';
            } elseif ($itemStatus == 'Sample Collected' && $currentStatus != 'Result Ready') {
                $patientsMap[$pid]['status'] = 'In Progress';
            } elseif ($itemStatus == 'Result Verifying' && $currentStatus != 'Result Ready') {
                $patientsMap[$pid]['status'] = 'Pending Verification';
            }
            
            if ($item->updated_at > $patientsMap[$pid]['updated_at']) {
                $patientsMap[$pid]['updated_at'] = $item->updated_at;
            }
        }
        
        $patientsRows = array_values($patientsMap);
        
        // Sort by updated descending
        usort($patientsRows, function($a, $b) {
            return $b['updated_at'] <=> $a['updated_at'];
        });

        return Inertia::render('Lab/PatientMonitor', [
            'patients' => $patientsRows
        ]);
    }

    public function staff()
    {
        $today = Carbon::today();
        
        // Fetch detailed active lab orders
        $items = OrderItem::with(['order.patient', 'service'])
            ->whereHas('service', function($q) {
                $q->where('department', 'Laboratory');
            })
            ->whereDate('created_at', $today)
            ->whereNotIn('status', ['Completed', 'Cancelled', 'Result Verifying', 'Result Ready'])
            ->orderBy('created_at', 'asc')
            ->get();

        $tasks = $items->map(function($item) {
            $patient = $item->order->patient ?? null;
            return [
                'id' => $item->id,
                'patient_name' => $patient ? $patient->first_name . ' ' . $patient->last_name : 'Unknown',
                'uhid' => $patient ? $patient->uhid : '',
                'test_name' => $item->service ? $item->service->name : 'Unknown',
                'status' => $item->status,
                'urgency' => ($item->order->priority ?? 'Routine') !== 'Routine' ? $item->order->priority : 'Routine',
                'ordered_at' => $item->created_at->format('H:i')
            ];
        });

        return Inertia::render('Lab/StaffMonitor', [
            'tasks' => $tasks
        ]);
    }
}
