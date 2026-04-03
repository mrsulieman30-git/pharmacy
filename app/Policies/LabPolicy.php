<?php

namespace App\Policies;

use App\Models\LabOrder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LabPolicy
{
    public function viewAny(User $user)
    {
        return $user->hasPermission('view_lab_orders')
            || in_array(strtolower($user->role), ['doctor', 'lab technician', 'laboratory', 'admin', 'super admin', 'nurse', 'external_lab']);
    }

    public function view(User $user, LabOrder $labOrder)
    {
        return $user->hasPermission('view_lab_orders')
            || in_array(strtolower($user->role), ['doctor', 'lab technician', 'laboratory', 'admin', 'super admin', 'nurse', 'external_lab']);
    }

    public function create(User $user)
    {
        return $user->hasPermission('create_lab_order')
            || in_array($user->role, ['Doctor', 'Nurse', 'Receptionist', 'Admin', 'Super Admin']);
    }

    public function update(User $user, LabOrder $labOrder = null)
    {
        // Allow updating status or results
        return $user->hasPermission('update_lab_order')
            || in_array(strtolower($user->role), ['lab technician', 'laboratory', 'admin', 'super admin']);
    }

    public function delete(User $user, LabOrder $labOrder)
    {
        return $user->hasPermission('delete_lab_order')
            || in_array($user->role, ['Admin', 'Super Admin']);
    }

    public function verify(User $user)
    {
        return $user->hasPermission('verify_lab_results')
            || in_array(strtolower($user->role), ['pathologist', 'lab technician', 'laboratory', 'admin', 'super admin']);
    }

    public function reject(User $user)
    {
        return $user->hasPermission('reject_lab_results')
            || in_array(strtolower($user->role), ['pathologist', 'lab technician', 'laboratory', 'admin', 'super admin']);
    }
}
