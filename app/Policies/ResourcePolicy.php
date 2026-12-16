<?php

namespace App\Policies;

use App\Models\User;

/**
 * Every Filament resource is guarded by `<resource>.<action>` permissions (contract section 6).
 * superadmin passes through Gate::before in AppServiceProvider.
 */
abstract class ResourcePolicy
{
    /** Permission prefix, e.g. "announcements". */
    protected string $resource;

    /** Resources that grant privileges (users, roles) are never delegated to non-superadmins. */
    protected bool $superadminOnly = false;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'view');
    }

    public function view(User $user, $model = null): bool
    {
        return $this->allows($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, $model = null): bool
    {
        return $this->allows($user, 'update');
    }

    public function delete(User $user, $model = null): bool
    {
        return $this->allows($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allows($user, 'delete');
    }

    private function allows(User $user, string $action): bool
    {
        return $user->is_active
            && (! $this->superadminOnly || $user->hasRole('superadmin'))
            && $user->can("{$this->resource}.$action");
    }
}
