<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\Authorization\Permission;
use App\Facades\Authorization;
use Filament\Resources\Pages\ViewRecord;

abstract class InvitedViewRecord extends ViewRecord
{
    public static function authorizeResourceAccess(): void
    {
        // Filament 3 normally requires list access before checking the record.
        // ViewRecord still enforces the record policy on mount and hydration.
        if (!Authorization::hasPermission(Permission::SNAPSHOT_APPROVAL_UPDATE_PERSONAL)) {
            parent::authorizeResourceAccess();
        }
    }

    public function getBreadcrumbs(): array
    {
        return static::getResource()::canViewAny() ? parent::getBreadcrumbs() : [];
    }
}
