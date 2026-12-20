<?php

declare(strict_types=1);

namespace App\Filament\Resources\SystemResource\Pages;

use App\Filament\Pages\InvitedViewRecord;
use App\Filament\Resources\SystemResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;

class ViewSystem extends InvitedViewRecord
{
    protected static string $resource = SystemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
