<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\LabOrder;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PrintController extends Controller
{
    /**
     * Generate a printable PDF for a specific lab result.
     */
    public function labResult(Request $request, LabOrder $labOrder)
    {
        $labOrder->load('patient', 'results.test');

        if ($request->has('print_all')) {
            $resultsToPrint = $labOrder->results;
        } else {
            $resultsToPrint = $labOrder->results->whereIn('id', array_keys($request->get('print_selection', [])));
        }

        $pdf = Pdf::loadView('print.lab_result', [
            'labOrder' => $labOrder,
            'resultsToPrint' => $resultsToPrint,
        ]);

        return $pdf->stream('lab-result-' . $labOrder->order_id . '.pdf');
    }

    /**
     * Generate a printable PDF for a specific bill.
     */
    public function billInvoice(Bill $bill)
    {
        // Eager load all the necessary data for the invoice
        $bill->load([
            'patient',
            'items.service',
        ]);

        $pdf = Pdf::loadView('reports.bill_invoice', [
            'bill' => $bill,
            'title' => 'Bill Invoice',
            'patient' => $bill->patient,
        ]);

        return $pdf->stream('invoice-' . $bill->id . '.pdf');
    }

    /**
     * Generate a printable PDF for a patient discharge summary.
     */
    public function dischargeSummary(\App\Models\Admission $admission)
    {
        // Eager load everything needed
        $admission->load(['patient', 'bed', 'admittingDoctor', 'nursingNotes.user']);

        // Fetch vitals recorded during this admission
        $vitals = \App\Models\Vital::where('patient_id', $admission->patient_id)
            ->where('created_at', '>=', $admission->admission_time)
            ->when($admission->discharge_time, function($q) use ($admission) {
                $q->where('created_at', '<=', $admission->discharge_time);
            })
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        // Fetch medications administered
        $medicationAdministrations = $admission->medicationAdministrations()
            ->with(['orderItem.service', 'administrator'])
            ->get();

        $pdf = Pdf::loadView('print.discharge_summary', [
            'admission' => $admission,
            'title' => 'Discharge Summary',
            'vitals' => $vitals,
            'medications' => $medicationAdministrations,
        ]);

        return $pdf->stream('discharge-' . $admission->id . '.pdf');
    }

    public function printInvoices($ids)
    {
        $billIds = explode(',', $ids);
        $bills = Bill::with(['patient', 'items.service'])->whereIn('id', $billIds)->get();

        $pdf = Pdf::loadView('reports.invoices', [
            'bills' => $bills,
            'title' => 'Invoices',
        ]);

        return $pdf->stream('invoices.pdf');
    }
}
