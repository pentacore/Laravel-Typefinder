<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resources\Collections;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/** Issue #279: extra top-level keys documented on with(). */
final class MetaCollection extends ResourceCollection
{
    public $collects = WidgetResource::class;

    /**
     * @return array{meta: array{points: float, next_key: string|null}, top?: WidgetResource}
     */
    public function with(Request $request): array
    {
        return ['meta' => ['points' => 1.0, 'next_key' => null]];
    }
}
