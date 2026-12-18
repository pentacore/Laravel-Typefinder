<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resources\PhpDoc;

use App\Http\Resources\PostResource;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Issue #276: a key documented as a bare resource collection takes its
 * element from the `X::collection()` call that builds it, or from the
 * collection's generic argument.
 */
class CollectionKeysResource extends JsonResource
{
    /**
     * @return array{id: int, posts?: AnonymousResourceCollection, users: AnonymousResourceCollection<UserResource>, keyed: AnonymousResourceCollection<int, PostResource>, nested: array{posts: AnonymousResourceCollection}, other: AnonymousResourceCollection}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => 1,
            'posts' => PostResource::collection($this->whenLoaded('posts')),
            'users' => UserResource::collection([]),
            'keyed' => PostResource::collection([]),
            'nested' => ['posts' => PostResource::collection([])],
            'other' => $this->resource->other,
        ];
    }
}
