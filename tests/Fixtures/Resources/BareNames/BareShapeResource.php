<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resources\BareNames;

use App\Enums\PostTag as Label;
use App\Models\LegacyModel;
use Illuminate\Http\Resources\Json\JsonResource;
use Pentacore\Typefinder\Attributes\TypefinderResource;

/**
 * Shape strings that name generated types without `::class` (#297).
 *
 * The tags keep Pint from removing imports only the strings use.
 *
 * @see Label
 * @see LegacyModel
 */
#[TypefinderResource(shape: [
    'id' => 'number',
    'version' => 1,
    // Not imported here: the one generated class of that name.
    'status' => 'PostStatus | null',
    'history' => 'PostStatus[]',
    // Resolved through this file's imports.
    'label' => 'Label',
    'authors' => 'Record<string, User>',
    'author' => 'UserResource',
    'parent' => 'BareShapeResource | null',
    // Text and object keys are no names; `Money` is no generated type.
    'literal' => "'PostStatus'",
    'nested' => '{ PostStatus: string; User?: number }',
    'price' => 'Money',
    // `#[TypefinderIgnore]`d.
    'legacy' => 'LegacyModel',
])]
class BareShapeResource extends JsonResource {}
