<?php

declare(strict_types=1);

namespace App\Filament\Resources\AlgorithmRecordResource\Pages;

use App\Filament\Actions\ToggleRegisterLayoutAction;
use App\Filament\Pages\ConceptEntityNumberCreateRecord;
use App\Filament\Resources\AlgorithmRecordResource;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;

class CreateAlgorithmRecord extends ConceptEntityNumberCreateRecord
{
    use HasDraftAutosave;

    protected static string $resource = AlgorithmRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ToggleRegisterLayoutAction::make(),
        ];
    }

    protected function afterCreate(): void
    {
        parent::afterCreate();

        $this->deleteDraft();
    }
}
