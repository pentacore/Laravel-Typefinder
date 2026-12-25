<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Support;

use Illuminate\Http\Resources\Attributes\PreserveKeys;
use ReflectionClass;

/**
 * The type of a list of resources: `X[]`, or an object with the keys of the
 * collection when Laravel is told to preserve those (#341).
 */
final class ResourceList
{
    /**
     * @param  class-string  $resource  the resource of each item
     * @param  class-string  $keeper  the class whose `$preserveKeys` or `#[PreserveKeys]` counts: the resource
     *                                for `X::collection()`, else the collection class
     * @return array<string, mixed> a type node
     */
    public static function of(string $resource, string $keeper): array
    {
        $item = ['kind' => 'resource', 'fqcn' => $resource];
        $list = ['kind' => 'array', 'of' => $item];
        $class = new ReflectionClass($keeper);

        // Keys in order from 0 still give a list.
        return ($class->getDefaultProperties()['preserveKeys'] ?? false) === true || $class->getAttributes(PreserveKeys::class) !== []
            ? ['kind' => 'union', 'of' => [$list, ['kind' => 'record', 'of' => $item]]]
            : $list;
    }
}
