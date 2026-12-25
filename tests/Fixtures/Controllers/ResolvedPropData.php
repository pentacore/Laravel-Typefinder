<?php

declare(strict_types=1);

namespace Tests\Fixtures\Controllers;

use App\Http\Resources\PostResource;
use App\Http\Resources\UserResource;
use App\Models\Post;

/**
 * Builds a page's props outside the action (#289).
 */
final class ResolvedPropData
{
    /** @return array<string, mixed> */
    public static function for(Post $post): array
    {
        return [
            'post' => PostResource::make($post)->resolve(),
            'editor' => UserResource::make($post->user)->resolve(),
        ];
    }
}
