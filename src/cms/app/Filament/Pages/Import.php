<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\Authorization\Permission;
use App\Events\StaticWebsite\BuildEvent;
use App\Facades\Authentication;
use App\Facades\Authorization;
use App\Import\ImportFailedException;
use App\Import\ZipImporter;
use App\Rules\Virusscanner;
use App\Services\BuildContextService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Log;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Webmozart\Assert\Assert;

use function __;
use function app;

class Import extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'import-archive';
    protected static ?int $navigationSort = 3;

    /**
     * Superseded by ImportMapping, which handles archives and spreadsheets in
     * one place. Kept reachable so existing links and tests keep working.
     */
    protected static bool $shouldRegisterNavigation = false;
    protected string $view = 'filament.pages.import';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-plus';

    /** @var ?array<TemporaryUploadedFile> $files */
    public ?array $files;

    /** @param array<string, mixed> $parameters */
    public static function canAccess(array $parameters = []): bool
    {
        return Authorization::hasPermission(Permission::CORE_ENTITY_IMPORT);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('files')
                ->required()
                ->label(__('import.files'))
                ->acceptedFileTypes([
                    'application/zip',
                    'application/x-zip-compressed',
                ])
                ->rules([
                    app()->get(Virusscanner::class),
                ])
                ->storeFiles(false)
                ->multiple(),
        ]);
    }

    public function submit(BuildContextService $buildContextService, ZipImporter $zipImporter): void
    {
        $form = $this->getSchema('form');
        $formState = $form?->getState();
        Assert::isArray($formState);
        Assert::keyExists($formState, 'files');
        Assert::isArray($formState['files']);
        Assert::allIsInstanceOf($formState['files'], TemporaryUploadedFile::class);

        Log::info('Import started');
        $buildContextService->disableBuild();

        try {
            $zipImporter->importFiles($formState['files'], Authentication::user()->id, Authentication::organisation()->id->toString());
        } catch (ImportFailedException $exception) {
            Log::error('Import failed', ['message' => $exception->getMessage()]);

            Notification::make()
                ->title(__('import.failed'))
                ->icon('heroicon-o-document-plus')
                ->danger()
                ->send();
        }

        Log::info('Import success');

        $buildContextService->enableBuild();

        Log::debug('build event triggered by organisation observer');
        BuildEvent::dispatch();

        Notification::make()
            ->title(__('import.upload_success'))
            ->body(__('import.upload_success_body'))
            ->icon('heroicon-o-document-plus')
            ->success()
            ->send();

        $form->fill();
    }
}
