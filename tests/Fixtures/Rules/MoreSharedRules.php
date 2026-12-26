<?php

declare(strict_types=1);

namespace Tests\Fixtures\Rules;

/** Inherits one helper of the shared rules and overrides another (#426). */
final class MoreSharedRules extends SharedRules
{
    public static function fields(?int $id): array
    {
        return self::pick($id);
    }
}
