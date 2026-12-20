<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Authorization\Permission;
use App\Facades\Authorization;
use App\Models\Builders\SnapshotApprovalBuilder;
use App\Models\Snapshot;
use App\Models\User;

class SnapshotPolicy extends BasePolicy
{
    public function view(?User $user = null, ?Snapshot $snapshot = null): bool
    {
        if (Authorization::hasPermission(Permission::SNAPSHOT_VIEW)) {
            return true;
        }

        if ($snapshot === null) {
            return false;
        }

        return $this->isInvitedToSign($user, static function (SnapshotApprovalBuilder $query) use ($snapshot): void {
            $query->whereBelongsTo($snapshot);
        });
    }
}
