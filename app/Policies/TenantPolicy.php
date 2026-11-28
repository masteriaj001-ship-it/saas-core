<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\Policies\Concerns\ExplicitDestructiveActions;

class TenantPolicy
{
    use ExplicitDestructiveActions;

    public function viewAny(User $user): bool
    {
        return $user->is_superadmin;
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->is_superadmin;
    }

    public function create(User $user): bool
    {
        return $user->is_superadmin;
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->is_superadmin;
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->is_superadmin;
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_superadmin;
    }
}
