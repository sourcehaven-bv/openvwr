<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReceiverResource\Pages;

use App\Filament\Pages\InvitedViewRecord;
use App\Filament\Resources\ReceiverResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;

class ViewReceiver extends InvitedViewRecord
{
    protected static string $resource = ReceiverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
