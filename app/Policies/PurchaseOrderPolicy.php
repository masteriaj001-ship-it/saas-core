<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Modules\Inventario\Models\PurchaseOrder;
use App\Policies\Concerns\ExplicitDestructiveActions;

class PurchaseOrderPolicy
{
    use ExplicitDestructiveActions;

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['owner', 'editor', 'viewer']);
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->hasRole(['owner', 'editor', 'viewer']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['owner', 'editor']);
    }

    public function update(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->hasRole(['owner', 'editor']);
    }

    public function delete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->hasRole(['owner']);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('owner');
    }
}
