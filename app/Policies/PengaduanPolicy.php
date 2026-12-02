<?php

namespace App\Policies;

use App\Models\Pengaduan;
use App\Models\User;

class PengaduanPolicy
{
    /**
     * Determine whether the user can manage reports in the admin panel.
     */
    public function manage(User $user): bool
    {
        return in_array($user->role, ['superadmin', 'admin', 'petugas'], true);
    }

    /**
     * Determine whether the user can view a report receipt.
     * Guests may only view guest-submitted receipts when resolved via tracking code.
     */
    public function printResi(?User $user, Pengaduan $pengaduan): bool
    {
        if ($user && $this->manage($user)) {
            return true;
        }

        if ($user && $user->id === $pengaduan->user_id) {
            return true;
        }

        return $user === null && is_null($pengaduan->user_id);
    }

    /**
     * Determine whether the user can permanently delete a report.
     */
    public function forceDelete(User $user): bool
    {
        return $user->role === 'superadmin';
    }
}
