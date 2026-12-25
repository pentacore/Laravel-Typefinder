<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Tests\Rector\SyncSharedPropsShape\Source\AppMiddleware;

class ShopMiddleware extends AppMiddleware
{
    public function share(Request $request): array
    {
        return [...parent::share($request), 'cart' => 'x', 'stats' => Inertia::optional(fn () => 'y')];
    }

    /**
     * @return array{countries: string}
     */
    public function shareOnce(Request $request): array
    {
        return [...parent::shareOnce($request), 'countries' => 'SE', 'later' => Inertia::defer(fn () => true)];
    }
}
?>
-----
<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Tests\Rector\SyncSharedPropsShape\Source\AppMiddleware;

class ShopMiddleware extends AppMiddleware
{
    /**
     * @typefinder-return array{
     *     cart: string,
     *     stats?: string,
     * }
     */
    public function share(Request $request): array
    {
        return [...parent::share($request), 'cart' => 'x', 'stats' => Inertia::optional(fn () => 'y')];
    }

    /**
     * @return array{countries: string, later?: bool}
     */
    public function shareOnce(Request $request): array
    {
        return [...parent::shareOnce($request), 'countries' => 'SE', 'later' => Inertia::defer(fn () => true)];
    }
}
?>
