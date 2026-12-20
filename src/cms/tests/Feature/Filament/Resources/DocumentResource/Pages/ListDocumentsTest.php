<?php

declare(strict_types=1);

use App\Filament\Resources\DocumentResource\Pages\ListDocuments;
use App\Models\Document;
use Filament\Tables\Filters\SelectFilter;
use Tests\Helpers\Model\OrganisationTestHelper;

it('loads the list page', function (): void {
    $organisation = OrganisationTestHelper::create();
    $document = Document::factory()
        ->recycle($organisation)
        ->count(5)
        ->create();

    $this->asFilamentOrganisationUser($organisation)
        ->createLivewireTestable(ListDocuments::class)
        ->assertTableFilterExists('type', static fn (SelectFilter $filter): bool => $filter->getRelationshipQuery()?->count() === 5)
        ->assertCanSeeTableRecords($document);
});
