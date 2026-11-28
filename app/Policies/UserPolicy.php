<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ExplicitDestructiveActions;

class UserPolicy
{
    use ExplicitDestructiveActions;

    public function viewAny(User $user): bool
    {
        return $user->is_superadmin;
    }

    public function view(User $user, User $record): bool
    {
        return $user->is_superadmin;
    }

    public function create(User $user): bool
    {
        return $user->is_superadmin;
    }

    public function update(User $user, User $record): bool
    {
        return $user->is_superadmin;
    }

    public function delete(User $user, User $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
