<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DepartmentChannelService
{
    /**
     * Provision channels for all distinct departments and clinics.
     * Safe to call repeatedly — idempotent.
     */
    public static function provisionAll(): array
    {
        $created = [];

        // --- 1. Department Channels ---
        $departments = User::whereNotNull('department')
            ->where('department', '!=', '')
            ->select('department')
            ->distinct()
            ->pluck('department');

        foreach ($departments as $dept) {
            $channel = self::ensureDepartmentChannel($dept);
            if ($channel->wasRecentlyCreated) {
                $created[] = "Dept: {$dept}";
            }
            self::syncDepartmentMembers($channel, $dept);
        }

        // --- 2. Clinic Channels ---
        $clinics = Clinic::all();
        foreach ($clinics as $clinic) {
            $channel = self::ensureClinicChannel($clinic);
            if ($channel->wasRecentlyCreated) {
                $created[] = "Clinic: {$clinic->name}";
            }
            self::syncClinicMembers($channel, $clinic);
        }

        return $created;
    }

    /**
     * Create or find a department channel.
     */
    public static function ensureDepartmentChannel(string $department): ChatConversation
    {
        return ChatConversation::firstOrCreate(
            ['type' => 'channel', 'department' => $department],
            ['name' => "📢 {$department}", 'created_by' => 1]
        );
    }

    /**
     * Create or find a clinic channel.
     */
    public static function ensureClinicChannel(Clinic $clinic): ChatConversation
    {
        return ChatConversation::firstOrCreate(
            ['type' => 'channel', 'department' => "clinic:{$clinic->id}"],
            ['name' => "🏥 {$clinic->name}", 'created_by' => 1]
        );
    }

    /**
     * Sync members for a department channel.
     */
    public static function syncDepartmentMembers(ChatConversation $channel, string $department): void
    {
        $userIds = User::where('department', $department)->pluck('id')->toArray();
        $adminIds = User::whereIn('role', ['Admin', 'admin', 'Super Admin', 'super admin'])->pluck('id')->toArray();

        $allIds = array_unique(array_merge($userIds, $adminIds));

        foreach ($allIds as $uid) {
            if (!$channel->participants()->where('user_id', $uid)->exists()) {
                $isAdmin = in_array($uid, $adminIds) && !in_array($uid, $userIds);
                $channel->participants()->attach($uid, ['is_admin_observer' => $isAdmin]);
            }
        }
    }

    /**
     * Sync members for a clinic channel.
     */
    public static function syncClinicMembers(ChatConversation $channel, Clinic $clinic): void
    {
        // Add clinic users (doctors, nurses assigned to clinic)
        $clinicUserIds = $clinic->users()->pluck('users.id')->toArray();
        $adminIds = User::whereIn('role', ['Admin', 'admin', 'Super Admin', 'super admin'])->pluck('id')->toArray();
        // Add reception staff
        $receptionIds = User::whereIn('role', ['Reception', 'Receptionist', 'reception', 'receptionist'])->pluck('id')->toArray();

        $allIds = array_unique(array_merge($clinicUserIds, $adminIds, $receptionIds));

        foreach ($allIds as $uid) {
            if (!$channel->participants()->where('user_id', $uid)->exists()) {
                $isAdmin = in_array($uid, $adminIds) && !in_array($uid, $clinicUserIds);
                $channel->participants()->attach($uid, ['is_admin_observer' => $isAdmin]);
            }
        }
    }

    /**
     * Add a single user to their department channel.
     */
    public static function addUserToChannel(User $user): void
    {
        if (empty($user->department)) return;

        $channel = self::ensureDepartmentChannel($user->department);
        $isAdmin = in_array(strtolower($user->role ?? ''), ['admin', 'super admin']);

        if (!$channel->participants()->where('user_id', $user->id)->exists()) {
            $channel->participants()->attach($user->id, ['is_admin_observer' => $isAdmin]);
        }
    }

    /**
     * Move user from old department channel to new one.
     */
    public static function handleDepartmentChange(User $user, ?string $oldDepartment): void
    {
        // Remove from old channel
        if ($oldDepartment) {
            $oldChannel = ChatConversation::where('type', 'channel')
                ->where('department', $oldDepartment)
                ->first();
            if ($oldChannel) {
                $oldChannel->participants()->detach($user->id);
            }
        }

        // Add to new channel
        self::addUserToChannel($user);
    }
}
