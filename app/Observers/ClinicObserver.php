<?php

namespace App\Observers;

use App\Models\Clinic;
use App\Services\DepartmentChannelService;

class ClinicObserver
{
    /**
     * When a new clinic is created, auto-create a channel for it.
     */
    public function created(Clinic $clinic): void
    {
        $channel = DepartmentChannelService::ensureClinicChannel($clinic);
        DepartmentChannelService::syncClinicMembers($channel, $clinic);
    }
}
