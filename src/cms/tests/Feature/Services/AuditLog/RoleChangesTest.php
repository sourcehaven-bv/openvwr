<?php

declare(strict_types=1);

use App\Enums\Authorization\Role;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use MinVWS\AuditLogger\Events\Logging\AccountChangeLogEvent;
use Tests\Helpers\AuditLogTestHelper;

it('records only committed role changes and preserves roles outside the managed set', function (): void {
    $audit = AuditLogTestHelper::capture();
    $admin = User::factory()->create();
    $user = User::factory()->create();
    $organisation = Organisation::factory()->create();
    $this->actingAs($admin);

    DB::beginTransaction();
    $user->assignGlobalRole(Role::FUNCTIONAL_MANAGER);
    DB::rollBack();
    expect($audit->records(AccountChangeLogEvent::EVENTCODE_ROLES))->toBeEmpty();

    $user->assignGlobalRole(Role::FUNCTIONAL_MANAGER);
    $user->syncGlobalRoles([Role::FUNCTIONAL_MANAGER]);
    $user->syncGlobalRoles([]);
    $user->assignOrganisationRole(Role::COUNSELOR, $organisation);
    $user->syncOrganisationRoles($organisation, [Role::MANDATE_HOLDER], [Role::MANDATE_HOLDER]);
    $user->syncOrganisationRoles($organisation, [Role::MANDATE_HOLDER], []);

    $changes = $audit->records(AccountChangeLogEvent::EVENTCODE_ROLES);
    expect($changes)->toHaveCount(5)
        ->and($changes[0]['data']['organisation_id'])->toBeNull()
        ->and($changes[1]['data']['action'])->toBe('revoked')
        ->and($changes[3]['data']['action'])->toBe('granted')
        ->and($changes[4]['user_id'])->toBe($admin->getAuditId())
        ->and($changes[4]['target_id'])->toBe($user->getAuditId())
        ->and($changes[4]['data'])->toBe([
            'target_user_id' => $user->getAuditId(),
            'role' => Role::MANDATE_HOLDER->value,
            'organisation_id' => $organisation->id->toString(),
            'action' => 'revoked',
        ])
        ->and($user->organisationRoles()->pluck('role')->all())->toBe([Role::COUNSELOR]);
});
