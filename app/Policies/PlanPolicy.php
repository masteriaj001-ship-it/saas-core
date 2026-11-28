<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Modules\Plataforma\Models\Plan;
use App\Policies\Concerns\ExplicitDestructiveActions;

class PlanPolicy
{
    use ExplicitDestructiveActions;

    public function viewAny(User $user): bool
    {
        return $user->is_superadmin;
    }

    public function view(User $user, Plan $plan): bool
    {
        return $user->is_superadmin;
    }

    public function create(User $user): bool
    {
        return $user->is_superadmin;
    }

    public function update(User $user, Plan $plan): bool
    {
        return $user->is_superadmin;
    }

    public function delete(User $user, Plan $plan): bool
    {
        return $user->is_superadmin;
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_superadmin;
    }
}
