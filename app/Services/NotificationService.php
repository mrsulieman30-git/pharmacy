<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use App\Notifications\AppNotification;

class NotificationService
{
    /**
     * Notify all users with a specific role.
     */
    public static function notifyRole(string|array $roles, string $title, string $message, ?string $actionUrl = null, string $type = 'info'): void
    {
        $roles = is_array($roles) ? $roles : [$roles];

        User::whereIn('role', $roles)->each(function (User $user) use ($title, $message, $actionUrl, $type) {
            $user->notify(new AppNotification($title, $message, $actionUrl, $type));
        });
    }

    /**
     * Notify a specific user.
     */
    public static function notifyUser(User $user, string $title, string $message, ?string $actionUrl = null, string $type = 'info'): void
    {
        $user->notify(new AppNotification($title, $message, $actionUrl, $type));
    }

    /**
     * Notify multiple specific users.
     */
    public static function notifyUsers($users, string $title, string $message, ?string $actionUrl = null, string $type = 'info'): void
    {
        foreach ($users as $user) {
            $user->notify(new AppNotification($title, $message, $actionUrl, $type));
        }
    }

    /**
     * Notify all users except the given one that match certain roles.
     */
    public static function notifyRoleExcept(string|array $roles, int $exceptUserId, string $title, string $message, ?string $actionUrl = null, string $type = 'info'): void
    {
        $roles = is_array($roles) ? $roles : [$roles];

        User::whereIn('role', $roles)
            ->where('id', '!=', $exceptUserId)
            ->each(function (User $user) use ($title, $message, $actionUrl, $type) {
                $user->notify(new AppNotification($title, $message, $actionUrl, $type));
            });
    }

    /**
     * Resolve a Patient's portal User account and notify them.
     *
     * Tries: linked_patient_id first, then email fallback.
     * Silently skips if the patient has no portal account.
     */
    public static function notifyPatientUser(Patient|int $patient, string $title, string $message, ?string $actionUrl = null, string $type = 'info'): void
    {
        try {
            if (is_int($patient)) {
                $patient = Patient::find($patient);
            }
            if (!$patient) return;

            // Primary: look for a User whose linked_patient_id points to this patient
            $portalUser = User::where('linked_patient_id', $patient->id)->first();

            // Fallback: match by email (patient registered before portal account was linked)
            if (!$portalUser && $patient->email) {
                $portalUser = User::where('email', $patient->email)
                    ->where('role', 'Patient')
                    ->first();
            }

            if ($portalUser) {
                $portalUser->notify(new AppNotification($title, $message, $actionUrl, $type));
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('notifyPatientUser failed: ' . $e->getMessage());
        }
    }
}
