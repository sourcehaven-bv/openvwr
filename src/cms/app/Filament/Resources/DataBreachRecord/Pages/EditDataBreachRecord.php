<?php

declare(strict_types=1);

namespace App\Filament\Resources\DataBreachRecord\Pages;

use App\Filament\Actions\ToggleRegisterLayoutAction;
use App\Filament\Pages\ProcessingRecordEditRecord;
use App\Filament\Resources\DataBreachRecord\Pages\Concerns\HasDataBreachRecordWorkflowActions;
use App\Filament\Resources\DataBreachRecord\Pages\Contracts\RefreshesDataBreachRecordWorkflow;
use App\Filament\Resources\DataBreachRecordResource;
use App\Filament\Resources\Pages\Concerns\HasDraftAutosave;
use App\Models\DataBreachRecord;
use App\Services\Notification\DataBreachNotificationService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Illuminate\Support\Facades\App;
use Webmozart\Assert\Assert;

use function __;
use function sprintf;

class EditDataBreachRecord extends ProcessingRecordEditRecord implements RefreshesDataBreachRecordWorkflow
{
    use HasDraftAutosave;
    use HasDataBreachRecordWorkflowActions;

    protected static string $resource = DataBreachRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getDataBreachRecordWorkflowActions(),
            Action::make('ap_report')
                ->label(__('ap_report.action_label'))
                ->icon('heroicon-o-clipboard-document-list')
                ->url(function (): string {
                    $dataBreachRecord = $this->getRecord();
                    Assert::isInstanceOf($dataBreachRecord, DataBreachRecord::class);

                    return ApReportDataBreachRecord::getUrl([
                        'record' => $dataBreachRecord,
                        'tenant' => $dataBreachRecord->organisation,
                    ]);
                }),
            ToggleRegisterLayoutAction::make(),
            DeleteAction::make(),
        ];
    }

    public function getTitle(): string
    {
        $record = $this->getRecord();
        Assert::isInstanceOf($record, DataBreachRecord::class);

        return sprintf('%s (%s)', $record->name, $record->getNumber());
    }

    protected function beforeSave(): void
    {
        Assert::isArray($this->data);
        Assert::keyExists($this->data, 'ap_reported');

        if ($this->data['ap_reported'] === false) {
            return;
        }

        $dataBreachRecord = $this->record;
        Assert::isInstanceOf($dataBreachRecord, DataBreachRecord::class);

        if ($dataBreachRecord->ap_reported === true) {
            return;
        }

        /** @var DataBreachNotificationService $dataBreachNotificationService */
        $dataBreachNotificationService = App::get(DataBreachNotificationService::class);
        $dataBreachNotificationService->sendNotifications($dataBreachRecord);
    }

    protected function afterSave(): void
    {
        parent::afterSave();

        $this->deleteDraft();
    }
}
