<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

final class NotFoundController
{
    public function show(): mixed
    {
        return Inertia::render('404', ['a' => 1]);
    }
}
?>
-----
<?php

namespace App\Http\Controllers;

use Pentacore\Typefinder\Attributes\TypefinderPage;
use Inertia\Inertia;

final class NotFoundController
{
    #[TypefinderPage(component: '404', props: ['a' => 'number'])]
    public function show(): mixed
    {
        return Inertia::render('404', ['a' => 1]);
    }
}
?>
