<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

final class HomeController
{
    public function __construct() {}

    public function __invoke(): mixed
    {
        return Inertia::render('Home', ['a' => 1]);
    }

    public function __call(string $name, array $arguments): mixed
    {
        return Inertia::render('Magic');
    }
}
?>
-----
<?php

namespace App\Http\Controllers;

use Pentacore\Typefinder\Attributes\TypefinderPage;
use Inertia\Inertia;

final class HomeController
{
    public function __construct() {}

    #[TypefinderPage(component: 'Home', props: ['a' => 'number'])]
    public function __invoke(): mixed
    {
        return Inertia::render('Home', ['a' => 1]);
    }

    public function __call(string $name, array $arguments): mixed
    {
        return Inertia::render('Magic');
    }
}
?>
