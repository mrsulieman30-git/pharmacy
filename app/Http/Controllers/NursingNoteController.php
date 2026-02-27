<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\NursingNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class NursingNoteController extends Controller
{
    /**
     * Show the form for creating a new nursing note.
     */
    public function create(Admission $admission): Response
    {
        // Load data required by the Patient Dashboard header
        $admission->load(['patient', 'bed']);

        return Inertia::render('IPD/CreateNursingNote', [
            'admission' => $admission,
        ]);
    }

    /**
     * Store a newly created nursing note.
     */
    public function store(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'note' => 'required|string|min:3',
        ]);

        NursingNote::create([
            'admission_id' => $admission->id,
            'nurse_id'     => Auth::id(), // Logged-in nurse/clinician
            'note'         => $validated['note'],
        ]);

        // Fix: Redirect back to Nursing Station if user has that role, else stay on Dashboard
        if (Auth::user()->role === 'nurse') {
            return redirect()->route('ipd.nursing.index')->with('success', 'Note added.');
        }

        return redirect()
            ->route('ipd.patient.dashboard', $admission->id)
            ->with('success', 'Nursing note added successfully.');
    }
}
