<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Osystem;
use Illuminate\Auth\Access\HandlesAuthorization;

class OsystemPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_osystem');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Osystem $osystem): bool
    {
        return $user->can('view_osystem');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_osystem');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Osystem $osystem): bool
    {
        return $user->can('update_osystem');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Osystem $osystem): bool
    {
        return $user->can('delete_osystem');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_osystem');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Osystem $osystem): bool
    {
        return $user->can('force_delete_osystem');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_osystem');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Osystem $osystem): bool
    {
        return $user->can('restore_osystem');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_osystem');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Osystem $osystem): bool
    {
        return $user->can('replicate_osystem');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_osystem');
    }
}
