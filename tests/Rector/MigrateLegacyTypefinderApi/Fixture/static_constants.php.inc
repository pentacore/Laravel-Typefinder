<?php

namespace App\Models;

use Pentacore\Typefinder\Concerns\HasTypeOverrides;

class Page
{
    use HasTypeOverrides;

    public const META = '{ seo: string }';

    public function typeOverrides(): array
    {
        return ['meta' => static::META, 'both' => static::META.' | null'];
    }
}
?>
-----
<?php

namespace App\Models;

use Pentacore\Typefinder\Attributes\TypefinderOverrides;

#[TypefinderOverrides(['meta' => self::META, 'both' => self::META.' | null'])]
class Page
{
    public const META = '{ seo: string }';
}
?>
