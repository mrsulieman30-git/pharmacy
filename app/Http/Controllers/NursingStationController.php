<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NursingStationController extends Controller
{
    public function index(): Response
    {
        $admissions = Admission::where('status', 'Admitted')
            ->with([
                'patient',
                'bed',
                // Fetch last recorded vital
                'patient.vitals' => function($q) {
                    $q->latest()->limit(1);
                },
                // Fetch next scheduled medication that hasn't been given
                'medicationAdministrations' => function($q) {
                    $q->where('status', 'Scheduled')
                      ->where('scheduled_time', '>=', now())
                      ->orderBy('scheduled_time', 'asc')
                      ->limit(1);
                }
            ])
            ->latest('admission_time')
            ->get()
            ->map(function ($adm) {
                // Flatten specific fields for easier frontend usage
                $adm->next_medication_time = $adm->medicationAdministrations->first()?->scheduled_time;
                return $adm;
            });

        return Inertia::render('IPD/NursingStation', [
            'admissions' => $admissions,
        ]);
    }
}
