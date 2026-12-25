<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Inertia\Inertia;

abstract class BaseFixtureResource extends JsonResource {}

class FixtureCollection extends ResourceCollection {}

class ResourcePropsController
{
    public function show(User $user)
    {
        return Inertia::render('Users/Show', [
            'new' => new UserResource($user),
            'made' => UserResource::make($user),
            'lazy' => Inertia::optional(fn () => new UserResource($user)),
            'nullable' => $user->exists ? new UserResource($user) : null,
        ]);
    }

    public function unsure(User $user, BaseFixtureResource $base, JsonResource $any)
    {
        return Inertia::render('Users/Unsure', [
            'collection' => UserResource::collection([$user]),
            'own' => new FixtureCollection([$user]),
            'list' => [new UserResource($user)],
            'base' => $base,
            'any' => $any,
            'resolved' => UserResource::make($user)->resolve(),
        ]);
    }
}
?>
-----
<?php

namespace App\Http\Controllers;

use Pentacore\Typefinder\Attributes\TypefinderPage;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Inertia\Inertia;

abstract class BaseFixtureResource extends JsonResource {}

class FixtureCollection extends ResourceCollection {}

class ResourcePropsController
{
    #[TypefinderPage(component: 'Users/Show', props: [
        'new' => UserResource::class,
        'made' => UserResource::class,
        'lazy' => UserResource::class,
        'nullable' => UserResource::class . ' | null',
    ], optional: ['lazy'])]
    public function show(User $user)
    {
        return Inertia::render('Users/Show', [
            'new' => new UserResource($user),
            'made' => UserResource::make($user),
            'lazy' => Inertia::optional(fn () => new UserResource($user)),
            'nullable' => $user->exists ? new UserResource($user) : null,
        ]);
    }

    #[TypefinderPage(component: 'Users/Unsure', props: [
        'collection' => 'unknown',
        'own' => 'unknown',
        'list' => 'unknown',
        'base' => 'unknown',
        'any' => 'unknown',
        'resolved' => 'unknown',
    ])]
    public function unsure(User $user, BaseFixtureResource $base, JsonResource $any)
    {
        return Inertia::render('Users/Unsure', [
            'collection' => UserResource::collection([$user]),
            'own' => new FixtureCollection([$user]),
            'list' => [new UserResource($user)],
            'base' => $base,
            'any' => $any,
            'resolved' => UserResource::make($user)->resolve(),
        ]);
    }
}
?>
