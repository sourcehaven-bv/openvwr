<?php

declare(strict_types=1);

use App\Enums\Authorization\Role;
use App\Enums\Snapshot\SnapshotApprovalStatus;
use App\Filament\RelationManagers\SnapshotsRelationManager;
use App\Filament\Resources\AlgorithmRecordResource;
use App\Filament\Resources\AvgProcessorProcessingRecordResource;
use App\Filament\Resources\AvgResponsibleProcessingRecordResource;
use App\Filament\Resources\ContactPersonResource;
use App\Filament\Resources\ProcessorResource;
use App\Filament\Resources\ReceiverResource;
use App\Filament\Resources\ResponsibleResource;
use App\Filament\Resources\SnapshotResource;
use App\Filament\Resources\SnapshotResource\Pages\ViewSnapshot;
use App\Filament\Resources\SystemResource;
use App\Filament\Resources\WpgProcessingRecordResource;
use App\Filament\Resources\WpgProcessingRecordResource\Pages\ViewWpgProcessingRecord;
use App\Livewire\Snapshot\RelatedSnapshotSources;
use App\Models\Algorithm\AlgorithmRecord;
use App\Models\Avg\AvgProcessorProcessingRecord;
use App\Models\Avg\AvgResponsibleProcessingRecord;
use App\Models\ContactPerson;
use App\Models\Organisation;
use App\Models\Processor;
use App\Models\Receiver;
use App\Models\RelatedSnapshotSource;
use App\Models\Responsible;
use App\Models\Snapshot;
use App\Models\SnapshotApproval;
use App\Models\States\Snapshot\Approved;
use App\Models\States\Snapshot\Obsolete;
use App\Models\System;
use App\Models\User;
use App\Models\Wpg\WpgProcessingRecord;
use Illuminate\Database\Eloquent\Model;
use Tests\Helpers\Model\OrganisationTestHelper;
use Tests\Helpers\Model\UserTestHelper;

function createUserWithRole(Organisation $organisation, Role $role): User
{
    return User::factory()
        ->hasAttached($organisation)
        ->hasOrganisationRole($role, $organisation)
        ->withValidOtpRegistration()
        ->create();
}

/**
 * @param class-string<Model> $sourceClass
 */
function createInvitedSnapshot(
    Organisation $organisation,
    User $user,
    string $sourceClass,
    SnapshotApprovalStatus $status = SnapshotApprovalStatus::UNKNOWN,
): Snapshot {
    $snapshot = Snapshot::factory()
        ->recycle($organisation)
        ->for($sourceClass::factory()->recycle($organisation), 'snapshotSource')
        ->create(['state' => Approved::class]);
    SnapshotApproval::factory()->for($snapshot)->for($user, 'assignedTo')->create(['status' => $status]);

    return $snapshot;
}

function createOlderVersion(Snapshot $snapshot): Snapshot
{
    return Snapshot::factory()
        ->recycle($snapshot->organisation)
        ->for($snapshot->snapshotSource, 'snapshotSource')
        ->create(['state' => Obsolete::class]);
}

$coreEntities = [
    [AvgResponsibleProcessingRecordResource::class, AvgResponsibleProcessingRecord::class],
    [AvgProcessorProcessingRecordResource::class, AvgProcessorProcessingRecord::class],
    [WpgProcessingRecordResource::class, WpgProcessingRecord::class],
    [AlgorithmRecordResource::class, AlgorithmRecord::class],
];
$relatedSources = [
    [ResponsibleResource::class, Responsible::class],
    [ProcessorResource::class, Processor::class],
    [ReceiverResource::class, Receiver::class],
    [SystemResource::class, System::class],
    [ContactPersonResource::class, ContactPerson::class],
];

it('opens the record of an invited snapshot and no other record of that type', function (string $resource, string $model): void {
    $organisation = OrganisationTestHelper::create();
    $user = createUserWithRole($organisation, Role::MANDATE_HOLDER);
    $snapshot = createInvitedSnapshot($organisation, $user, $model);
    $unrelated = $model::factory()->recycle($organisation)->create();

    $this->withFilamentSession($user, $organisation);

    $this->get($resource::getUrl('view', ['record' => $snapshot->snapshotSource]))
        ->assertSuccessful()
        ->assertDontSee('href="' . $resource::getUrl() . '"', false);
    $this->get($resource::getUrl('view', ['record' => $unrelated]))->assertForbidden();
    $this->get($resource::getUrl())->assertForbidden();
    $this->get($resource::getUrl('edit', ['record' => $snapshot->snapshotSource]))->assertForbidden();
})->with($coreEntities);

it('opens a related source of an invited snapshot and no other source', function (string $resource, string $model): void {
    $organisation = OrganisationTestHelper::create();
    $user = createUserWithRole($organisation, Role::MANDATE_HOLDER);
    $snapshot = createInvitedSnapshot($organisation, $user, AvgResponsibleProcessingRecord::class);
    $related = $model::factory()->recycle($organisation)->create();
    $unrelated = $model::factory()->recycle($organisation)->create();
    RelatedSnapshotSource::factory()->create([
        'snapshot_id' => $snapshot->id,
        'snapshot_source_id' => $related->id,
        'snapshot_source_type' => $related::class,
    ]);

    $this->withFilamentSession($user, $organisation);
    $relatedUrl = $resource::getUrl('view', ['record' => $related]);

    $this->createLivewireTestable(RelatedSnapshotSources::class, ['snapshot' => $snapshot])->assertSeeHtml($relatedUrl);
    $this->get($relatedUrl)->assertSuccessful();
    $this->get($resource::getUrl('view', ['record' => $unrelated]))->assertForbidden();
    $this->get($resource::getUrl())->assertForbidden();
})->with($relatedSources);

it('keeps the record open after signing', function (SnapshotApprovalStatus $status): void {
    $organisation = OrganisationTestHelper::create();
    $user = createUserWithRole($organisation, Role::MANDATE_HOLDER);
    $snapshot = createInvitedSnapshot($organisation, $user, WpgProcessingRecord::class, $status);

    $this->withFilamentSession($user, $organisation)
        ->get(WpgProcessingRecordResource::getUrl('view', ['record' => $snapshot->snapshotSource]))
        ->assertSuccessful();
})->with(SnapshotApprovalStatus::signed());

it('closes the record for a colleague who is not invited', function (): void {
    $organisation = OrganisationTestHelper::create();
    $snapshot = createInvitedSnapshot($organisation, createUserWithRole($organisation, Role::MANDATE_HOLDER), WpgProcessingRecord::class);

    $this->withFilamentSession(createUserWithRole($organisation, Role::MANDATE_HOLDER), $organisation)
        ->get(WpgProcessingRecordResource::getUrl('view', ['record' => $snapshot->snapshotSource]))
        ->assertForbidden();
});

it('closes the record when the user may not sign anymore', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = createUserWithRole($organisation, Role::MANDATE_HOLDER);
    $user->syncOrganisationRoles($organisation, Role::organisationRoles(), []);
    $snapshot = createInvitedSnapshot($organisation, $user, WpgProcessingRecord::class);

    $this->withFilamentSession($user, $organisation)
        ->get(WpgProcessingRecordResource::getUrl('view', ['record' => $snapshot->snapshotSource]))
        ->assertForbidden();
});

it('opens only the versions the mandate holder is invited to', function (SnapshotApprovalStatus $status): void {
    $organisation = OrganisationTestHelper::create();
    $user = createUserWithRole($organisation, Role::MANDATE_HOLDER);
    $invited = createInvitedSnapshot($organisation, $user, WpgProcessingRecord::class, $status);
    $olderVersion = createOlderVersion($invited);
    $otherRecord = createInvitedSnapshot($organisation, UserTestHelper::createForOrganisation($organisation), WpgProcessingRecord::class);

    $this->withFilamentSession($user, $organisation);

    $this->get(ViewSnapshot::getUrl(['record' => $invited]))->assertSuccessful();
    $this->get(SnapshotResource::getUrl('compare', ['record' => $invited]))->assertForbidden();
    $this->get(ViewSnapshot::getUrl(['record' => $olderVersion]))->assertForbidden();
    $this->get(ViewSnapshot::getUrl(['record' => $otherRecord]))->assertForbidden();
})->with([SnapshotApprovalStatus::UNKNOWN, ...SnapshotApprovalStatus::signed()]);

it('keeps all versions open for a role that may view all versions', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = createUserWithRole($organisation, Role::COUNSELOR);
    $snapshot = Snapshot::factory()->recycle($organisation)->create();

    $this->withFilamentSession($user, $organisation)
        ->get(ViewSnapshot::getUrl(['record' => $snapshot]))
        ->assertSuccessful();
});

it('lists all versions on the record but links only the invited one', function (): void {
    $organisation = OrganisationTestHelper::create();
    $user = createUserWithRole($organisation, Role::MANDATE_HOLDER);
    $invited = createInvitedSnapshot($organisation, $user, WpgProcessingRecord::class);
    $olderVersion = createOlderVersion($invited);

    $this->withFilamentSession($user, $organisation);
    expect(SnapshotsRelationManager::canViewForRecord($invited->snapshotSource, ViewWpgProcessingRecord::class))
        ->toBeTrue();

    $this->createLivewireTestable(SnapshotsRelationManager::class, [
        'ownerRecord' => $invited->snapshotSource,
        'pageClass' => ViewWpgProcessingRecord::class,
    ])
        ->assertCanSeeTableRecords([$invited, $olderVersion])
        ->assertSeeHtml(ViewSnapshot::getUrl(['record' => $invited]))
        ->assertDontSeeHtml(ViewSnapshot::getUrl(['record' => $olderVersion]));
});
