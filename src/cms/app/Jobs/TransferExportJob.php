<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Components\Uuid\UuidInterface;
use App\Enums\Queue;
use App\Enums\RouteName;
use App\Facades\AuditLog;
use App\Models\Organisation;
use App\Models\User;
use App\Services\AuditLog\Transfer\TransferExportEvent;
use App\Services\AuditLog\Transfer\TransferFailureReason;
use App\Transfer\Export\BundleExporter;
use App\Transfer\TransferBundleStorage;
use App\Transfer\TransferEntityType;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;
use Throwable;

use function __;
use function basename;
use function count;
use function now;

class TransferExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private const int DOWNLOAD_VALID_DAYS = TransferBundleStorage::RETENTION_DAYS;

    /**
     * @param list<string> $recordIds
     * @param array<string, list<string>> $selectedRelated
     */
    public function __construct(
        public readonly TransferEntityType $recordType,
        public readonly array $recordIds,
        public readonly array $selectedRelated,
        public readonly UuidInterface $organisationId,
        public readonly UuidInterface $userId,
    ) {
        $this->onQueue(Queue::DEFAULT);
    }

    public function handle(BundleExporter $bundleExporter): void
    {
        $organisation = Organisation::query()->whereKey($this->organisationId)->firstOrFail();

        $path = $bundleExporter->export($this->recordType, $this->recordIds, $this->selectedRelated, $organisation);

        $user = User::query()->whereKey($this->userId)->first();

        AuditLog::register($this->auditEvent($user));

        if ($user === null) {
            return;
        }

        $downloadUrl = URL::temporarySignedRoute(
            RouteName::TRANSFER_EXPORT_DOWNLOAD->value,
            now()->addDays(self::DOWNLOAD_VALID_DAYS),
            [
                'filename' => basename($path),
                'user' => $this->userId->toString(),
            ],
        );

        Notification::make()
            ->title(__('transfer.export_ready'))
            ->body(__('transfer.export_ready_body', ['count' => count($this->recordIds)]))
            ->icon('heroicon-o-archive-box-arrow-down')
            ->success()
            ->actions([
                Action::make('download')
                    ->label(__('transfer.download'))
                    ->url($downloadUrl),
            ])
            ->sendToDatabase($user);
    }

    public function failed(?Throwable $exception): void
    {
        AuditLog::register($this->auditEvent(
            User::query()->whereKey($this->userId)->first(),
            TransferFailureReason::from($exception),
        ));
    }

    private function auditEvent(?User $user, ?string $failedReason = null): TransferExportEvent
    {
        return new TransferExportEvent(
            $user,
            $this->organisationId->toString(),
            $this->recordType,
            $this->recordIds,
            $this->selectedRelated,
            $failedReason,
        );
    }
}
