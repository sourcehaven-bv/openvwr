<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactPersonResource\Pages;

use App\Filament\Pages\InvitedViewRecord;
use App\Filament\Resources\ContactPersonResource;

class ViewContactPerson extends InvitedViewRecord
{
    protected static string $resource = ContactPersonResource::class;
}
