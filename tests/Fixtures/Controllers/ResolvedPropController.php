<?php

declare(strict_types=1);

namespace Tests\Fixtures\Controllers;

use App\Http\Resources\PostResource;
use App\Http\Resources\UserResource;
use App\Models\Post;
use Inertia\Inertia;
use Pentacore\Typefinder\Attributes\TypefinderPage;

/**
 * Props passed as a resource's `->resolve()` array reach the page with no
 * wrapper (#287). Only parsed, never run.
 */
class ResolvedPropController
{
    #[TypefinderPage('Resolved/Show', [
        'post' => 'PostResource',
        'editor' => UserResource::class.'|null',
        'pick' => 'PostResource|null',
        'later' => 'PostResource',
        'closure' => 'PostResource',
        'wrapped' => 'PostResource',
        'notResolved' => 'PostResource|null',
    ], optional: ['later', 'closure'])]
    public function show(Post $post, bool $flag): mixed
    {
        return Inertia::render('Resolved/Show', [
            'post' => PostResource::make($post)->resolve(),
            'editor' => $flag ? new UserResource($post->user)->resolve() : null,
            'pick' => match (true) {
                $flag => PostResource::make($post)->resolve(),
                default => null,
            },
            'later' => Inertia::optional(fn (): array => PostResource::make($post)->resolve()),
            'closure' => fn (): array => PostResource::make($post)->resolve(),
            'wrapped' => PostResource::make($post),
            'notResolved' => $flag ? PostResource::make($post) : null,
        ]);
    }

    #[TypefinderPage('Resolved/Mixed', ['post' => 'PostResource'])]
    public function mixed(Post $post, bool $flag): mixed
    {
        if ($flag) {
            return Inertia::render('Resolved/Mixed', ['post' => PostResource::make($post)->resolve()]);
        }

        return Inertia::render('Resolved/Mixed', ['post' => PostResource::make($post)]);
    }

    /** The helper resolves both; only `post` is declared so (#289). */
    #[TypefinderPage('Resolved/Helper', ['post' => 'PostResource', 'editor' => 'UserResource|null'], optional: ['editor'], resolved: ['post', 'missing'])]
    public function helper(Post $post): mixed
    {
        return Inertia::render('Resolved/Helper', ResolvedPropData::for($post));
    }
}
