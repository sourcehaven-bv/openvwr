<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\Authorization\Permission;
use App\Enums\Import\ImportTarget;
use App\Events\StaticWebsite\BuildEvent;
use App\Facades\Authentication;
use App\Facades\Authorization;
use App\Filament\NavigationGroups\NavigationGroup;
use App\Import\ImportFailedException;
use App\Import\Mapping\ArchiveInspector;
use App\Import\Mapping\DateFormatDetector;
use App\Import\Mapping\DryRunner;
use App\Import\Mapping\DryRunResult;
use App\Import\Mapping\EditableMapping;
use App\Import\Mapping\MappedRecordWriter;
use App\Import\Mapping\MappingAnalyser;
use App\Import\Mapping\MappingProfile;
use App\Import\Mapping\MappingProfileRepository;
use App\Import\Mapping\RecordGrouping;
use App\Import\Mapping\SheetReader;
use App\Import\Mapping\SheetStore;
use App\Import\Mapping\TargetOptions;
use App\Import\Mapping\TransformResolver;
use App\Import\Mapping\UnknownMappingTargetException;
use App\Import\ZipImporter;
use App\Rules\Virusscanner;
use App\Services\BuildContextService;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Webmozart\Assert\Assert;

use function __;
use function abort;
use function abort_unless;
use function app;
use function array_keys;
use function array_sum;
use function in_array;
use function is_string;

/**
 * One import screen for two kinds of file.
 *
 * An OpenVWR export (zip) is inspected and handed to the existing importer. A
 * spreadsheet goes through analyse -> review -> dry-run -> apply, with the
 * mapping edited on screen. See docs/import_mapping_design.md.
 *
 * Everything the browser may not change is #[Locked]; the mapping itself and
 * the profile name are the only state the screen edits.
 */
class ImportMapping extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'import';
    protected static ?int $navigationSort = 3;
    protected string $view = 'filament.pages.import-mapping';
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';

    public const STEP_UPLOAD = 'upload';
    public const STEP_ARCHIVE = 'archive';
    public const STEP_REVIEW = 'review';
    public const STEP_RESULT = 'result';

    private const EMPTY_RESULT = [
        'archive' => [],
        'fits' => 0,
        'issues' => [],
        'imported' => 0,
        'skipped' => 0,
        'failures' => [],
        'entities' => ['new' => [], 'fuzzy' => [], 'ambiguous' => [], 'unresolved' => []],
    ];

    #[Locked]
    public string $step = self::STEP_UPLOAD;

    /** @var ?array<TemporaryUploadedFile> $files */
    public ?array $files;

    public string $target = ImportTarget::DataBreachRecord->value;

    /** @var array<int, string> */
    #[Locked]
    public array $headers = [];

    /**
     * The rows are kept server-side under this key rather than in the
     * component: a sheet of a few thousand rows would otherwise travel with
     * every change to a dropdown.
     */
    #[Locked]
    public ?string $sheetKey = null;

    /**
     * Per source column: target and confidence, plus for yes/no columns feeding
     * a date field the date a "yes" stands for.
     *
     * @var array<string, array<string, string>>
     */
    public array $mapping = [];

    /**
     * What the dry-run found and, after apply, what was written.
     *
     * @var array{archive: array<string, int>, fits: int, issues: array<int, array{row: int, reason: string}>, imported: int, skipped: int, failures: array<int, array{row: int, reason: string}>, entities: array<string, array<string, mixed>>}
     */
    #[Locked]
    public array $result = self::EMPTY_RESULT;

    public ?string $profileName = null;

    #[Locked]
    public ?string $recognisedProfile = null;

    /**
     * The source column whose repeated value marks the rows of one record;
     * empty when every row is a record. Proposed by RecordGrouping, chosen by
     * the user.
     */
    public string $groupBy = '';

    private ?EditableMapping $review = null;

    public function mount(): void
    {
        $this->files = null;
    }

    /** @param array<string, mixed> $parameters */
    public static function canAccess(array $parameters = []): bool
    {
        return Authorization::hasPermission(Permission::CORE_ENTITY_IMPORT);
    }

    public static function getNavigationGroup(): ?string
    {
        return __(NavigationGroup::FUNCTIONAL_MANAGEMENT->value);
    }

    public function getTitle(): string
    {
        return __('import_mapping.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('target')
                ->label(__('import_mapping.target'))
                ->helperText(__('import_mapping.target_help'))
                ->options(ImportTarget::options())
                ->in(array_keys(ImportTarget::options()))
                ->required(),
            FileUpload::make('files')
                ->required()
                ->label(__('import_mapping.file_any'))
                ->acceptedFileTypes([
                    'text/csv',
                    'text/plain',
                    'application/csv',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/zip',
                    'application/x-zip-compressed',
                ])
                ->maxSize(Config::integer('import.mapping.max_upload_kb'))
                ->rules([app()->get(Virusscanner::class)])
                ->storeFiles(false)
                ->live()
                // Once a file is there the next step is never in doubt, so it
                // does not need a button of its own.
                ->afterStateUpdated(function (): void {
                    $this->analyse(
                        app(SheetReader::class),
                        app(MappingAnalyser::class),
                        app(MappingProfileRepository::class),
                    );
                }),
        ]);
    }

    /**
     * Step 1 -> 2: read the file and, for a spreadsheet, propose a mapping.
     */
    public function analyse(SheetReader $sheetReader, MappingAnalyser $analyser, MappingProfileRepository $repository): void
    {
        abort_unless(static::canAccess(), 403);

        $file = $this->validatedUpload();

        try {
            // The file itself says which route it belongs to, so the user does
            // not have to know the difference.
            if (Str::lower(File::extension($file->getClientOriginalName())) === 'zip') {
                $this->inspectArchive($file, app(ArchiveInspector::class));

                return;
            }

            $this->analyseSheet($file, $sheetReader, $analyser, $repository);
        } catch (ImportFailedException $exception) {
            $this->failed(__('import_mapping.read_failed'), $exception->getMessage());
        }
    }

    /**
     * Runs the field rules -- accepted types and the virus scan -- before the
     * file is opened, so nothing is parsed that has not passed them.
     */
    private function validatedUpload(): TemporaryUploadedFile
    {
        $state = $this->getSchema('form')?->getState();
        Assert::isArray($state);

        // The field is required and accepts a single file, so validation
        // guarantees exactly one.
        $file = $state['files'] ?? null;
        Assert::isInstanceOf($file, TemporaryUploadedFile::class);

        return $file;
    }

    /**
     * Reads what the archive holds without importing, so the user can confirm.
     *
     * @throws ImportFailedException
     */
    private function inspectArchive(TemporaryUploadedFile $file, ArchiveInspector $inspector): void
    {
        $contents = $inspector->inspect((string) $file->get());
        $this->result = ['archive' => $contents] + self::EMPTY_RESULT;

        if ($contents === []) {
            Notification::make()
                ->title(__('import_mapping.archive_empty'))
                ->warning()
                ->send();

            return;
        }

        $this->step = self::STEP_ARCHIVE;
    }

    /**
     * @throws ImportFailedException
     */
    private function analyseSheet(
        TemporaryUploadedFile $file,
        SheetReader $sheetReader,
        MappingAnalyser $analyser,
        MappingProfileRepository $repository,
    ): void {
        $sheet = $sheetReader->read($file->getClientOriginalName(), (string) $file->get());

        // The importer tolerates an empty sheet (a zip may hold one); a person
        // uploading one by hand is better told than shown an empty review.
        if ($sheet->rows === []) {
            throw new ImportFailedException(__('import_mapping.error.no_rows'));
        }

        $this->headers = $sheet->headers;
        $this->setRows($sheet->rows);
        $this->mapping = $this->proposal($sheet->rows, $analyser, $repository);
        $this->step = self::STEP_REVIEW;
    }

    /**
     * The mapping for the chosen register: from a saved profile when the
     * layout is known, from the analyser otherwise. Sets the recognised
     * profile and the grouping column on the way.
     *
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<string, array<string, string>>
     */
    private function proposal(array $rows, MappingAnalyser $analyser, MappingProfileRepository $repository): array
    {
        $target = $this->importTarget();
        $saved = $repository->findByFingerprint(
            MappingProfile::fingerprint($this->headers),
            Authentication::organisation()->id,
        );
        $recognised = $saved !== null && $saved->target === $target->modelClass();

        $profile = $recognised ? $saved->toMappingProfile() : $analyser->analyse($target, $this->headers, $rows);
        $identity = $recognised ? $profile->identity : app(RecordGrouping::class)->detect($this->headers, $rows);

        $this->recognisedProfile = $recognised ? $saved->name : null;
        $this->groupBy = $identity ?? '';
        $this->review = null;

        return EditableMapping::fromProfile($this->headers, $profile);
    }

    /**
     * The register can still be changed on the review screen: a sheet dropped
     * before the register was chosen was analysed for the wrong one, and the
     * mapping is then proposed afresh for the right one.
     */
    public function updatedTarget(): void
    {
        if ($this->step !== self::STEP_REVIEW) {
            return;
        }

        abort_unless(static::canAccess(), 403);

        $rows = $this->review()->rows();

        if ($rows === []) {
            $this->restart();
            $this->failed(__('import_mapping.read_failed'), __('import_mapping.session_expired'));

            return;
        }

        $this->result = self::EMPTY_RESULT;
        $this->mapping = $this->proposal($rows, app(MappingAnalyser::class), app(MappingProfileRepository::class));
    }

    /**
     * Hands the archive to the existing importer, which knows how to build the
     * registers it contains, snapshots and all.
     */
    public function applyArchive(BuildContextService $buildContextService, ZipImporter $zipImporter): void
    {
        abort_unless(static::canAccess(), 403);

        $file = $this->validatedUpload();

        $buildContextService->disableBuild();

        try {
            $zipImporter->importFiles([$file], Authentication::user()->id, Authentication::organisation()->id->toString());
        } catch (ImportFailedException $exception) {
            Log::warning('archive import failed', ['message' => $exception->getMessage()]);
            $this->failed(__('import.failed'), __('import_mapping.import_failed'));

            return;
        } finally {
            $buildContextService->enableBuild();
        }

        BuildEvent::dispatch();

        $this->step = self::STEP_RESULT;
        $registers = $this->result['archive'];
        $this->result = ['imported' => array_sum($registers)] + self::EMPTY_RESULT;

        Log::info('Import applied', ['route' => 'archive', 'registers' => $registers]);

        Notification::make()
            ->title(__('import.upload_success'))
            ->body(__('import.upload_success_body'))
            ->success()
            ->send();
    }

    /**
     * Step 2 -> 3: check the mapping against every row, without saving.
     */
    public function dryRun(DryRunner $dryRunner): void
    {
        abort_unless(static::canAccess(), 403);

        $result = $this->runDry($dryRunner);

        if ($result === null) {
            return;
        }

        Notification::make()
            ->title(__('import_mapping.dry_run_done', [
                'fits' => $result->fitCount(),
                'issues' => $result->issueCount(),
            ]))
            ->info()
            ->send();
    }

    /**
     * Step 3: import the rows that fit, leaving the problem rows behind.
     */
    public function apply(DryRunner $dryRunner, MappedRecordWriter $writer, MappingProfileRepository $repository): void
    {
        abort_unless(static::canAccess(), 403);

        $result = $this->runDry($dryRunner);

        if ($result === null) {
            return;
        }

        $target = $this->importTarget();
        $profile = $this->review()->toProfile();
        $written = $writer->write($target, $profile, $result, Authentication::organisation()->id);

        $this->result = [
            'imported' => $written->imported,
            'skipped' => $written->skipped,
            'failures' => $written->failures,
            'entities' => $written->entityReport(),
        ] + $this->result;

        if (is_string($this->profileName) && $this->profileName !== '') {
            $repository->store(
                $this->profileName,
                $profile,
                $this->headers,
                Authentication::organisation()->id,
                Authentication::user()->id,
            );
        }

        Log::info('Import applied', [
            'route' => 'sheet',
            'target' => $target->value,
            'imported' => $written->imported,
            'skipped' => $written->skipped,
            'failed' => $written->failureCount(),
            'issues' => $result->issueCount(),
        ]);

        $this->step = self::STEP_RESULT;

        $clean = $written->failureCount() === 0;

        Notification::make()
            ->title($clean
                ? __('import_mapping.applied', ['count' => $written->imported])
                : __('import_mapping.applied_with_failures', [
                    'count' => $written->imported,
                    'failed' => $written->failureCount(),
                ]))
            ->status($clean ? 'success' : 'warning')
            ->send();
    }

    /**
     * The dry-run both steps start with. Null when the sheet is no longer
     * available; the user has been sent back to the start in that case.
     */
    private function runDry(DryRunner $dryRunner): ?DryRunResult
    {
        $rows = $this->review()->rows();

        if ($rows === []) {
            $this->restart();
            $this->failed(__('import_mapping.read_failed'), __('import_mapping.session_expired'));

            return null;
        }

        $problem = $this->review()->problem();

        if ($problem !== null) {
            $this->failed(__('import_mapping.review_heading'), $problem);

            return null;
        }

        try {
            $profile = $this->review()->toProfile();
        } catch (UnknownMappingTargetException) {
            // The screen only offers allowed targets, so this did not come from
            // the screen.
            abort(403);
        }

        $result = $dryRunner->run($profile, $rows);

        $issues = [];
        foreach ($result->issues as $issue) {
            $issues[] = ['row' => $issue->rowNumber, 'reason' => $issue->reason];
        }

        $this->result = ['fits' => $result->fitCount(), 'issues' => $issues] + self::EMPTY_RESULT;

        return $result;
    }

    public function restart(): void
    {
        app(SheetStore::class)->forget($this->sheetKey);

        $this->step = self::STEP_UPLOAD;
        $this->headers = [];
        $this->sheetKey = null;
        $this->review = null;
        $this->mapping = [];
        $this->result = self::EMPTY_RESULT;
        $this->recognisedProfile = null;
        $this->profileName = null;
        $this->files = null;
        $this->groupBy = '';

        // Refill rather than clear: $target is required, so it must keep a value.
        $this->getSchema('form')?->fill(['target' => $this->target]);
    }

    /**
     * The mapping as the review screen works with it.
     */
    public function review(): EditableMapping
    {
        $target = $this->importTarget();

        // The grouping column is chosen from the sheet's own columns, so
        // anything else did not come from the screen.
        $identity = $this->groupBy === '' ? null : $this->groupBy;
        abort_unless($identity === null || in_array($identity, $this->headers, true), 403);

        return $this->review ??= new EditableMapping(
            $target,
            $this->headers,
            $this->mapping,
            app(SheetStore::class)->rows($this->sheetKey),
            $this->recognisedProfile !== null,
            new TargetOptions($target),
            app(TransformResolver::class),
            app(DateFormatDetector::class),
            $identity,
        );
    }

    /**
     * Keeps the rows for the rest of the session, bound to the user who
     * uploaded them. Also the way tests put a page at the review step.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function setRows(array $rows): void
    {
        $this->sheetKey = app(SheetStore::class)->put($rows);
        $this->review = null;
    }

    /**
     * Resolves the selected register, rejecting anything not in the registry.
     */
    private function importTarget(): ImportTarget
    {
        $target = ImportTarget::tryFrom($this->target);

        if ($target === null || !$target->enabled()) {
            abort(403);
        }

        return $target;
    }

    private function failed(string $title, string $body): void
    {
        Notification::make()
            ->title($title)
            ->body($body)
            ->danger()
            ->send();
    }
}
