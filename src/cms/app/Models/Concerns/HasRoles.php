<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Enums\Authorization\Role;
use App\Facades\AuditLog;
use App\Models\Organisation;
use App\Models\OrganisationUserRole;
use App\Models\User;
use App\Models\UserGlobalRole;
use App\Services\AuditLog\User\UserRoleChangedEvent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Webmozart\Assert\Assert;

use function array_filter;
use function in_array;

trait HasRoles
{
    final public function assignGlobalRole(Role $role): static
    {
        $globalRole = UserGlobalRole::firstOrCreate([
            'user_id' => $this->id,
            'role' => $role->value,
        ]);

        if ($globalRole->wasRecentlyCreated) {
            $this->registerRoleChange($role, null, true);
        }

        return $this;
    }

    final public function assignOrganisationRole(Role $role, Organisation $organisation): static
    {
        $organisationRole = OrganisationUserRole::firstOrCreate([
            'organisation_id' => $organisation->id,
            'user_id' => $this->id,
            'role' => $role->value,
        ]);

        if ($organisationRole->wasRecentlyCreated) {
            $this->registerRoleChange($role, $organisation, true);
        }

        return $this;
    }

    /**
     * Sets the user's global roles to $selectedRoles.
     *
     * @param array<Role> $selectedRoles
     */
    final public function syncGlobalRoles(array $selectedRoles): static
    {
        DB::transaction(function () use ($selectedRoles): void {
            /** @var array<Role> $currentRoles */
            $currentRoles = UserGlobalRole::query()
                ->where('user_id', $this->id)
                ->pluck('role')
                ->all();

            $revokedRoles = array_filter(
                $currentRoles,
                static fn (Role $role): bool => !in_array($role, $selectedRoles, true),
            );

            UserGlobalRole::query()
                ->where('user_id', $this->id)
                ->whereIn('role', $revokedRoles)
                ->delete();

            foreach ($revokedRoles as $revokedRole) {
                $this->registerRoleChange($revokedRole, null, false);
            }

            foreach ($selectedRoles as $selectedRole) {
                $this->assignGlobalRole($selectedRole);
            }
        });

        return $this;
    }

    /**
     * Sets the user's roles in the organisation to $selectedRoles, limited to the roles in $manageableRoles.
     *
     * @param array<Role> $manageableRoles
     * @param array<Role> $selectedRoles
     */
    final public function syncOrganisationRoles(
        Organisation $organisation,
        array $manageableRoles,
        array $selectedRoles,
    ): static {
        DB::transaction(function () use ($organisation, $manageableRoles, $selectedRoles): void {
            /** @var array<Role> $currentRoles */
            $currentRoles = OrganisationUserRole::query()
                ->where('organisation_id', $organisation->id)
                ->where('user_id', $this->id)
                ->pluck('role')
                ->all();

            $revokedRoles = array_filter(
                $currentRoles,
                static fn (Role $role): bool => in_array($role, $manageableRoles, true)
                    && !in_array($role, $selectedRoles, true),
            );

            OrganisationUserRole::query()
                ->where('organisation_id', $organisation->id)
                ->where('user_id', $this->id)
                ->whereIn('role', $revokedRoles)
                ->delete();

            foreach ($revokedRoles as $revokedRole) {
                $this->registerRoleChange($revokedRole, $organisation, false);
            }

            foreach ($selectedRoles as $selectedRole) {
                $this->assignOrganisationRole($selectedRole, $organisation);
            }
        });

        return $this;
    }

    /**
     * Registers the audit log entry once the surrounding transaction is committed.
     */
    private function registerRoleChange(Role $role, ?Organisation $organisation, bool $granted): void
    {
        Assert::isInstanceOf($this, User::class);

        $event = new UserRoleChangedEvent($this, $role, $organisation, $granted, Auth::user());

        DB::afterCommit(static function () use ($event): void {
            AuditLog::register($event);
        });
    }
}
