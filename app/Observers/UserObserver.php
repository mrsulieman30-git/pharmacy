<?php

namespace App\Observers;

use App\Models\User;
use App\Services\DepartmentChannelService;

class UserObserver
{
    /**
     * When a new user is created, add them to their department channel.
     */
    public function created(User $user): void
    {
        DepartmentChannelService::addUserToChannel($user);
    }

    /**
     * When a user's department changes, move them to the correct channel.
     */
    public function updated(User $user): void
    {
        if ($user->isDirty('department')) {
            $oldDept = $user->getOriginal('department');
            DepartmentChannelService::handleDepartmentChange($user, $oldDept);
        }
    }
}
