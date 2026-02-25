<?php

namespace App\Traits;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToClinic
{
    /**
     * Scope a query to only include records for the user's clinics.
     * Use this in AppointmentController::index
     */
    public function scopeForUserClinics(Builder $query)
    {
        $user = Auth::user();

        // Admin/Super Admin sees all
        if ($user->hasPermission('view_all_clinics') || $user->role === 'Admin' || $user->role === 'Super Admin') {
            return $query;
        }

        // If user has clinics assigned, filter by them
        if ($user->clinics()->exists()) {
            $clinicIds = $user->clinics()->pluck('clinics.id');
            // Appointments table must have 'clinic_id'
            // OR derive it from clinician_id (if appointment is linked to doctor)
            // But strict 'clinic_id' on appointment is better.
            return $query->whereIn('clinic_id', $clinicIds);
        }

        // If no clinic assigned, but user is doctor, maybe show only their own appointments?
        // Fallback to standard logic (already in controller usually)
        return $query;
    }
}
