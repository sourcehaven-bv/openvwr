<?php

declare(strict_types=1);

namespace App\Observers;

use App\Enums\Authorization\Role;
use App\Models\OrganisationUser;

class OrganisationUserObserver
{
    public function deleted(OrganisationUser $organisationUser): void
    {
        $organisationUser->user->syncOrganisationRoles($organisationUser->organisation, Role::organisationRoles(), []);
    }
}
