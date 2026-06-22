<?php

namespace App\Policies;

use App\Models\Equipment;
use App\Models\User;

class EquipmentPolicy
{
    /**
     * Admin and technicians can view any equipment.
     * Officers can only view equipment in their own office.
     */
    public function viewAny(User $user): bool
    {
        return true; // filtered at query level in controller
    }

    public function view(User $user, Equipment $equipment): bool
    {
        if ($user->isAdmin() || $user->isTechnician()) {
            return true;
        }

        // Officer can only view equipment in their own office
        return $user->isOfficer() && $user->office_id === $equipment->office_id;
    }

    /**
     * Only admins and technicians can register equipment.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isTechnician();
    }

    /**
     * Only admins and technicians can update equipment.
     */
    public function update(User $user, Equipment $equipment): bool
    {
        return $user->isAdmin() || $user->isTechnician();
    }

    /**
     * Only admins can delete equipment.
     */
    public function delete(User $user, Equipment $equipment): bool
    {
        return $user->isAdmin();
    }
}