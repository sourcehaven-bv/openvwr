<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Models\Organisation;
use App\Models\SnapshotApproval;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Builder<SnapshotApproval>
 */
class SnapshotApprovalBuilder extends Builder
{
    public function approved(): self
    {
        return $this->where('status', SnapshotApprovalStatus::APPROVED);
    }

    public function assignedTo(User $user): self
    {
        return $this->where('assigned_to', $user->id);
    }

    public function whereSnapshotInvolves(Model $snapshotSource): self
    {
        return $this->whereHas('snapshot', static function (SnapshotBuilder $query) use ($snapshotSource): void {
            $query->where(static function (SnapshotBuilder $query) use ($snapshotSource): void {
                $query->whereMorphedTo('snapshotSource', $snapshotSource)
                    ->orWhereHas('relatedSnapshotSources', static function (Builder $query) use ($snapshotSource): void {
                        $query->whereMorphedTo('snapshotSource', $snapshotSource);
                    });
            });
        });
    }

    public function notified(): self
    {
        return $this->whereNotNull('notified_at');
    }

    public function notNotified(): self
    {
        return $this->whereNull('notified_at');
    }

    public function signed(): self
    {
        return $this->whereIn('status', SnapshotApprovalStatus::signed());
    }

    public function unsigned(): self
    {
        return $this->whereIn('status', SnapshotApprovalStatus::unsigned());
    }

    public function whereSnapshotOrganisation(Organisation $organisation): self
    {
        return $this->whereRelation('snapshot', static function (SnapshotBuilder $snapshotBuilder) use ($organisation): void {
            $snapshotBuilder->whereOrganisation($organisation);
        });
    }
}
