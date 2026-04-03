<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatLinkController extends Controller
{
    /**
     * Resolve a chat mention link — role-gated redirect to the linked resource.
     */
    public function resolve(string $type, int $id)
    {
        $user = Auth::user();
        $role = strtolower($user->role ?? '');

        return match ($type) {
            'patient' => $this->resolvePatient($id, $role),
            'lab_result' => $this->resolveLabResult($id, $role),
            'service' => $this->resolveService($id, $role),
            default => abort(404, 'Unknown link type.'),
        };
    }

    private function resolvePatient(int $id, string $role)
    {
        // Doctors, Nurses, Admin, Reception can see full patient
        $fullAccessRoles = ['admin', 'super admin', 'doctor', 'nurse', 'reception', 'receptionist', 'clerk'];
        if (in_array($role, $fullAccessRoles)) {
            return redirect("/patients/{$id}");
        }
        // Lab can see patient's lab history
        if (str_contains($role, 'lab') || str_contains($role, 'technician')) {
            return redirect("/lab/review/{$id}");
        }
        // Others get a minimal read-only redirect
        return redirect("/patients/{$id}");
    }

    private function resolveLabResult(int $id, string $role)
    {
        // Lab roles get full result page
        $labRoles = ['lab technician', 'laboratory', 'admin', 'super admin'];
        if (in_array($role, $labRoles)) {
            return redirect("/lab/orders/{$id}/results");
        }
        // Everyone else gets the read-only report data (print format)
        return redirect()->route('lab.results.report.data', $id);
    }

    private function resolveService(int $id, string $role)
    {
        // Admin can edit services
        if (in_array($role, ['admin', 'super admin'])) {
            return redirect("/admin/services/{$id}");
        }
        // Others just see the service details (read-only), redirect to services index
        return redirect("/admin/services");
    }
}
