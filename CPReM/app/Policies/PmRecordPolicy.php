<?php

namespace App\Policies;

use App\Models\PmRecord;
use App\Models\User;

class PmRecordPolicy
{
    /**
     * Admins bypass all checks.
     */
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /**
     * Any authenticated user can view PM records.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Any authenticated user can view a single PM record.
     */
    public function view(User $user, PmRecord $pmRecord): bool
    {
        return true;
    }

    /**
     * Only technicians (and admins) can submit PM records.
     */
    public function create(User $user): bool
    {
        return $user->isTechnician();
    }

    /**
     * Only the technician who performed the PM (or admins) can update it.
     */
    public function update(User $user, PmRecord $pmRecord): bool
    {
        return $user->isTechnician() && $user->id === $pmRecord->performed_by_id;
    }

    /**
     * Officers and admins can acknowledge PM records.
     */
    public function acknowledge(User $user, PmRecord $pmRecord): bool
    {
        return $user->isOfficer() || $user->isTechnician();
    }

    /**
     * Only admins can delete PM records (handled by before()).
     */
    public function delete(User $user, PmRecord $pmRecord): bool
    {
        return false;
    }
}