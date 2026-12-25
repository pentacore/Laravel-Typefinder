<?php

declare(strict_types=1);

namespace Tests\Fixtures\BareNames;

use Illuminate\Database\Eloquent\Model;
use Pentacore\Typefinder\Attributes\TypefinderOverrides;

#[TypefinderOverrides([
    'name' => 'PostStatus | null',
    'owner' => 'User',
    'parent' => 'BareOverrideModel | null',
    'version' => 1,
])]
class BareOverrideModel extends Model
{
    protected $table = 'tags';
}
