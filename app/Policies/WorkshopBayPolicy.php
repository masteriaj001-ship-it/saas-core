<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Modules\Talleres\Models\WorkshopBay;
use App\Policies\Concerns\ExplicitDestructiveActions;

class WorkshopBayPolicy
{
    use ExplicitDestructiveActions;

    public function viewAny(User $user): bool
    {
        return $user->hasRole(['owner', 'editor', 'viewer']);
    }

    public function view(User $user, WorkshopBay $bay): bool
    {
        return $user->hasRole(['owner', 'editor', 'viewer']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(['owner', 'editor']);
    }

    public function update(User $user, WorkshopBay $bay): bool
    {
        return $user->hasRole(['owner', 'editor']);
    }

    public function delete(User $user, WorkshopBay $bay): bool
    {
        return $user->hasRole(['owner']);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('owner');
    }
}
