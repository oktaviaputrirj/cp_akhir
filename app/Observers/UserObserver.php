<?php

namespace App\Observers;

use App\Models\User;
use App\Models\Kelas;

class UserObserver
{
    /**
     * Handle the User "updated" event.
     * When a user of role 'asisten' becomes active, automatically assign
     * the first unassigned class (asisten_id is null) to this user.
     */
    public function updated(User $user)
    {
        // Only act when role is asisten and status changed to active
        if ($user->role === 'asisten' && $user->isAktif()) {
            // Find a class without an assigned asisten
            $kelas = Kelas::whereDoesntHave('asistens')->whereNull('asisten_id')->first();
            if ($kelas) {
                $kelas->asistens()->syncWithoutDetaching([$user->id]);
                $kelas->syncPrimaryAsisten();
            }
        }
    }
}
