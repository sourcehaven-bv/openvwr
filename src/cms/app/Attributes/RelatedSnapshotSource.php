<?php

declare(strict_types=1);

namespace App\Attributes;

use App\Models\Contracts\SnapshotSource;
use Attribute;

#[Attribute(Attribute::IS_REPEATABLE | Attribute::TARGET_METHOD)]
class RelatedSnapshotSource
{
    /**
     * @param class-string<SnapshotSource> $snapshotSourceClass
     */
    public function __construct(public readonly string $snapshotSourceClass)
    {
    }
}
