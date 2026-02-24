<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OrderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view_orders')
            || in_array($user->role, ['Doctor', 'Nurse', 'Receptionist', 'Admin', 'Super Admin']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->hasPermission('view_orders')
            || ($user->id === $order->doctor_id)
            || in_array($user->role, ['Admin', 'Super Admin']);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('create_orders')
            || in_array($user->role, ['Doctor', 'Nurse', 'Receptionist', 'Admin', 'Super Admin']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Order $order): bool
    {
        return $user->hasPermission('update_orders')
            || ($user->id === $order->doctor_id && $order->status === 'Pending')
            || in_array($user->role, ['Admin', 'Super Admin']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Order $order): bool
    {
        return $user->hasPermission('delete_orders')
            || in_array($user->role, ['Admin', 'Super Admin']);
    }
}
