<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnionResources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ConditionalResource extends JsonResource
{
    /**
     * @typefinder-return array{key: string, title: string}|array{restricted: true}
     */
    public function toArray(Request $request): array
    {
        return $request->boolean('preview') ? ['key' => 'example', 'title' => 'Example'] : ['restricted' => true];
    }
}
