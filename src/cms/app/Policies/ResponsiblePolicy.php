<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Authorization\Permission;
use App\Facades\Authorization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ResponsiblePolicy extends BasePolicy
{
    public function view(?User $user = null, ?Model $record = null): bool
    {
        return Authorization::hasPermission(Permission::RESPONSIBLE_VIEW)
            || $this->isInvitedToSignSnapshotOf($user, $record);
    }

    public function create(): bool
    {
        return Authorization::hasPermission(Permission::RESPONSIBLE_CREATE);
    }

    public function update(): bool
    {
        return Authorization::hasPermission(Permission::RESPONSIBLE_UPDATE);
    }

    public function delete(): bool
    {
        return Authorization::hasPermission(Permission::RESPONSIBLE_DELETE);
    }
}
