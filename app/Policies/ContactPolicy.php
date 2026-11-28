<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;
use App\Policies\Concerns\ExplicitDestructiveActions;
use Illuminate\Auth\Access\Response;

class ContactPolicy
{
    use ExplicitDestructiveActions;

    public function view(User $user, Contact $contact): bool
    {
        return $user->can('view_contacts');
    }

    public function update(User $user, Contact $contact): bool
    {
        return $user->can('edit_contacts');
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->can('delete_contacts');
    }

    public function create(User $user): Response
    {
        return Response::allow();
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_contacts');
    }
}
