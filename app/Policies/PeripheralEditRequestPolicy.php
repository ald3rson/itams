<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PeripheralEditRequest;
use Illuminate\Auth\Access\HandlesAuthorization;

class PeripheralEditRequestPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_peripheral::edit::request');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PeripheralEditRequest $peripheralEditRequest): bool
    {
        return $user->can('view_peripheral::edit::request');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_peripheral::edit::request');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PeripheralEditRequest $peripheralEditRequest): bool
    {
        return $user->can('update_peripheral::edit::request');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PeripheralEditRequest $peripheralEditRequest): bool
    {
        return $user->can('delete_peripheral::edit::request');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_peripheral::edit::request');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, PeripheralEditRequest $peripheralEditRequest): bool
    {
        return $user->can('force_delete_peripheral::edit::request');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_peripheral::edit::request');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, PeripheralEditRequest $peripheralEditRequest): bool
    {
        return $user->can('restore_peripheral::edit::request');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_peripheral::edit::request');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, PeripheralEditRequest $peripheralEditRequest): bool
    {
        return $user->can('replicate_peripheral::edit::request');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_peripheral::edit::request');
    }
}
