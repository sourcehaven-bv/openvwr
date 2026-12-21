<?php

declare(strict_types=1);

namespace App\Filament\Resources\AvgResponsibleProcessingRecordResource\Pages;

use App\Filament\Actions\ToggleRegisterLayoutAction;
use App\Filament\Pages\ConceptEntityNumberCreateRecord;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;

class CreateAvgResponsibleProcessingRecord extends ConceptEntityNumberCreateRecord
{
    use HasDraftAutosave;

    protected static string $resource = AvgResponsibleProcessingRecordResource::class;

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
