<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Support\Collection;
use Inertia\Inertia;

final class KeyedController
{
    /**
     * @param  Collection<string, Post>  $bySlug
     * @param  Collection<int, Post>  $filtered
     * @param  \Illuminate\Database\Eloquent\Collection<int, Post>  $models
     */
    public function index(Collection $bySlug, Collection $filtered, \Illuminate\Database\Eloquent\Collection $models): mixed
    {
        return Inertia::render('Keyed', [
            'totals' => collect(['a' => 1, 'b' => 2]),
            'bySlug' => $bySlug,
            'filtered' => $filtered,
            'models' => $models,
            'numbers' => collect([1, 2]),
        ]);
    }
}
?>
-----
<?php

namespace App\Http\Controllers;

use Pentacore\Typefinder\Attributes\TypefinderPage;
use App\Models\Post;
use Illuminate\Support\Collection;
use Inertia\Inertia;

final class KeyedController
{
    /**
     * @param  Collection<string, Post>  $bySlug
     * @param  Collection<int, Post>  $filtered
     * @param  \Illuminate\Database\Eloquent\Collection<int, Post>  $models
     */
    #[TypefinderPage(component: 'Keyed', props: [
        'totals' => 'unknown',
        'bySlug' => 'unknown',
        'filtered' => Post::class . '[]',
        'models' => Post::class . '[]',
        'numbers' => 'number[]',
    ])]
    public function index(Collection $bySlug, Collection $filtered, \Illuminate\Database\Eloquent\Collection $models): mixed
    {
        return Inertia::render('Keyed', [
            'totals' => collect(['a' => 1, 'b' => 2]),
            'bySlug' => $bySlug,
            'filtered' => $filtered,
            'models' => $models,
            'numbers' => collect([1, 2]),
        ]);
    }
}
?>
