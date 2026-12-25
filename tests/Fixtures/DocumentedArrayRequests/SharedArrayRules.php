<?php

declare(strict_types=1);

namespace Tests\Fixtures\DocumentedArrayRequests;

use App\Enums\PostStatus as Status;

/**
 * The `@var` class name is imported here, not in the request.
 */
trait SharedArrayRules
{
    /** @return array<string, mixed> */
    protected function sharedRules(): array
    {
        return [
            /** @var list<Status> */
            'statuses' => ['required', 'array'],
        ];
    }
}
