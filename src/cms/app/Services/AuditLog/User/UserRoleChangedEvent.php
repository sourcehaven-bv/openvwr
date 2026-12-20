<?php

declare(strict_types=1);

namespace App\Services\AuditLog\User;

use App\Enums\Authorization\Role;
use App\Models\Organisation;
use App\Models\User;
use App\Services\AuditLog\AuditEvent;

class UserRoleChangedEvent implements AuditEvent
{
    public function __construct(
        public readonly User $user,
        public readonly Role $role,
        public readonly ?Organisation $organisation,
        public readonly bool $granted,
        public readonly ?User $actor,
    ) {
    }
}
