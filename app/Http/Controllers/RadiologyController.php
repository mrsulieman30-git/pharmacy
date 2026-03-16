<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RadiologyController extends Controller
{
    /**
     * Display the radiology dashboard with imaging orders.
     */
    public function index(): Response
    {
        $baseQuery = OrderItem::whereHas('service', function ($query) {
            $query->where('department', 'Radiology');
        })->with(['order.patient', 'service']);

        $pendingOrders = (clone $baseQuery)->where('status', 'Pending')->latest()->get();
        $scheduledOrders = (clone $baseQuery)->where('status', 'Scheduled')->latest()->get();
        $completedOrders = (clone $baseQuery)->where('status', 'Completed')->latest()->limit(10)->get();

        return Inertia::render('Radiology/Index', [
            'pendingOrders' => $pendingOrders,
            'scheduledOrders' => $scheduledOrders,
            'completedOrders' => $completedOrders,
        ]);
    }

    /**
     * Display a specific completed Radiology Report for printing.
     */
    public function showReport(OrderItem $orderItem): Response
    {
        // Security check: If the user is a patient, they can only view their own reports
        if (auth()->user()->role === 'patient') {
            $patient = \App\Models\Patient::where('email', auth()->user()->email)
                            ->orWhere('primary_phone', auth()->user()->phone)
                            ->first();

            if (!$patient || $orderItem->order->patient_id !== $patient->id) {
                abort(403, 'Unauthorized access to radiology report.');
            }
        }

        $orderItem->load(['order.patient', 'order.doctor', 'service', 'radiologyReport.images', 'radiologyReport.reporter']);

        return Inertia::render('Radiology/Reports/Show', [
            'orderItem' => $orderItem
        ]);
    }
}
