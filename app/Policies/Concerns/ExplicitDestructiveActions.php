<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

trait ExplicitDestructiveActions
{
    protected function canAccessSuperadminPanel(User $user): bool
    {
        return $user->is_superadmin
            && Filament::getCurrentPanel()?->getId() === 'superadmin';
    }

    /**
     * Check if the user can soft-delete a single record.
     * Override in policy for resource-specific logic.
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->can('delete_'.strtolower(class_basename($model)));
    }

    /**
     * Check if the user can soft-delete records in bulk.
     *
     * Default implementation denies bulk delete. Policies should override this
     * method for role-based allowlists or resource-type-specific permissions.
     * The permission pattern follows: 'delete_{resource_type}'
     * e.g., 'delete_invoices', 'delete_transactions', 'delete_users'.
     *
     * @return bool True if the user can bulk-delete, false by default
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Check if the user can restore a single record from trash.
     * Override in policy for resource-specific logic.
     */
    public function restore(User $user, Model $model): bool
    {
        return false;
    }

    /**
     * Check if the user can restore records in bulk.
     *
     * Default: deny bulk restore. Override in policy for role-based allowlists.
     */
    public function restoreAny(User $user): bool
    {
        return false;
    }

    /**
     * Check if the user can force-delete a single record (bypasses soft delete).
     * Only superadmin can force-delete by default.
     */
    public function forceDelete(User $user, Model $model): bool
    {
        return $user->is_superadmin;
    }

    /**
     * Check if the user can force-delete records in bulk.
     * Only superadmin can force-delete by default.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->is_superadmin;
    }
}
