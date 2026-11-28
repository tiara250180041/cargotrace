<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

/**
 * Authorization rules for shipments (enforced on the server for web + API):
 *  - customer:  can only view their own shipments (read-only)
 *  - operator:  create / update / add tracking, but not on terminal (DELIVERED/CANCELLED) shipments
 *  - admin:     everything, including delete and editing terminal shipments
 */
class ShipmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active; // list queries are scoped with Shipment::visibleTo()
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $user->isStaff() || $shipment->customer_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Shipment $shipment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isOperator() && ! $shipment->current_status->isTerminal();
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }

    public function addTracking(User $user, Shipment $shipment): bool
    {
        return $user->isStaff();
    }

    public function manageExceptions(User $user, Shipment $shipment): bool
    {
        return $user->isStaff();
    }
}
