<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Authorization\Permission;
use App\Facades\Authorization;
use App\Models\Builders\SnapshotApprovalBuilder;
use App\Models\Contracts\SnapshotSource;
use App\Models\SnapshotApproval;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * @codeCoverageIgnore
 */
abstract class BasePolicy
{
    public function view(): bool
    {
        return false;
    }

    public function viewAny(): bool
    {
        return $this->view();
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return $this->delete();
    }

    public function forceDelete(): bool
    {
        return $this->delete();
    }

    public function forceDeleteAny(): bool
    {
        return $this->delete();
    }

    public function restore(): bool
    {
        return false;
    }

    public function restoreAny(): bool
    {
        return $this->restore();
    }

    final protected function isInvitedToSignSnapshotOf(?User $user, ?Model $record): bool
    {
        if (!$record instanceof SnapshotSource) {
            return false;
        }

        return $this->isInvitedToSign($user, static function (SnapshotApprovalBuilder $query) use ($record): void {
            $query->whereSnapshotInvolves($record);
        });
    }

    /**
     * @param Closure(SnapshotApprovalBuilder): void $constraint
     */
    final protected function isInvitedToSign(?User $user, Closure $constraint): bool
    {
        if ($user === null || !Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_UPDATE_PERSONAL)) {
            return false;
        }

        $query = SnapshotApproval::query()->assignedTo($user);
        $constraint($query);

        return $query->toBase()->exists();
    }
}
