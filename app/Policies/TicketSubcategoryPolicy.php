<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TicketSubcategory;
use Illuminate\Auth\Access\HandlesAuthorization;

class TicketSubcategoryPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_ticket::subcategory');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, TicketSubcategory $ticketSubcategory): bool
    {
        return $user->can('view_ticket::subcategory');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_ticket::subcategory');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, TicketSubcategory $ticketSubcategory): bool
    {
        return $user->can('update_ticket::subcategory');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, TicketSubcategory $ticketSubcategory): bool
    {
        return $user->can('delete_ticket::subcategory');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_ticket::subcategory');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, TicketSubcategory $ticketSubcategory): bool
    {
        return $user->can('force_delete_ticket::subcategory');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_ticket::subcategory');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, TicketSubcategory $ticketSubcategory): bool
    {
        return $user->can('restore_ticket::subcategory');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_ticket::subcategory');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, TicketSubcategory $ticketSubcategory): bool
    {
        return $user->can('replicate_ticket::subcategory');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_ticket::subcategory');
    }
}
