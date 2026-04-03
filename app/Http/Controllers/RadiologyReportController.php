<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\RadiologyReport;
use App\Models\RadiologyTemplate;
use App\Models\RadiologyImage;
use App\Notifications\AppNotification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RadiologyReportController extends Controller
{
    public function create(OrderItem $orderItem): Response
    {
        $orderItem->load(['order.patient', 'service']);

        $templates = RadiologyTemplate::all();

        return Inertia::render('Radiology/Reports/Create', [
            'orderItem' => $orderItem,
            'templates' => $templates,
        ]);
    }

    public function store(Request $request, OrderItem $orderItem)
    {
        $validated = $request->validate([
            'radiology_template_id' => 'nullable|exists:radiology_templates,id',
            'report_text' => 'nullable|string',
            'sections' => 'nullable|array',
            'modality' => 'nullable|string',
            'study_instance_uid' => 'nullable|string|max:255',
            'images' => 'nullable|array',
            'images.*' => 'file|image|mimes:jpeg,png,jpg,gif,svg,dcm|max:10240' // Allow dcm mime if supported or standard images
        ]);

        DB::transaction(function () use ($validated, $orderItem, $request) {
            $report = RadiologyReport::create([
                'order_item_id' => $orderItem->id,
                'radiology_template_id' => $validated['radiology_template_id'] ?? null,
                'report_text' => $validated['report_text'] ?? '',
                'sections' => $validated['sections'] ?? null,
                'modality' => $validated['modality'] ?? null,
                'study_instance_uid' => $validated['study_instance_uid'] ?? null,
                'reported_by_user_id' => Auth::id(),
            ]);

            // Handle Images
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    $path = $file->store('radiology-images', 'public');
                    RadiologyImage::create([
                        'radiology_report_id' => $report->id,
                        'file_path' => $path,
                        'file_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                    ]);
                }
            }

            $orderItem->update(['status' => 'Completed']);

            // SYNERGY: Notify Ordering Doctor
            try {
                $doctor = $orderItem->order->doctor;
                if ($doctor) {
                    NotificationService::notifyUser(
                        $doctor,
                        '🩻 Radiology Report Ready',
                        "The {$orderItem->service->name} report for {$orderItem->order->patient->first_name} {$orderItem->order->patient->last_name} has been finalized.",
                        route('radiology.report.show', $orderItem->id),
                        'success'
                    );
                }
            } catch (\Exception $e) { \Illuminate\Support\Facades\Log::error('Radiology doctor notification error: '.$e->getMessage()); }

            // SYNERGY: Notify Patient via portal
            try {
                NotificationService::notifyPatientUser(
                    $orderItem->order->patient,
                    '🩻 Radiology Results Available',
                    "Your recent imaging results ({$orderItem->service->name}) are now available to view in your portal.",
                    route('portal.dashboard'),
                    'info'
                );
            } catch (\Exception $e) { \Illuminate\Support\Facades\Log::error('Radiology patient notification error: '.$e->getMessage()); }
        });

        return redirect()->route('radiology.index')->with('success', 'Radiology report finalized.');
    }
}
