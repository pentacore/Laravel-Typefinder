<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** The wrapping of a resource page prop whose response has extra keys, or a union of shapes (#338). */
final class ResourcePropWithTest extends ScratchAppTestCase
{
    private function pages(string $resource): string
    {
        $this->write('Resources/BareResource', $resource);
        $this->write('Controllers/PageController', str_replace('__NS', $this->namespace, <<<'PHP'
            class __CLASS
            {
                #[\Pentacore\Typefinder\Attributes\TypefinderPage('Home', props: ['bare' => \__NS\Resources\BareResource::class, 'maybe' => \__NS\Resources\BareResource::class.' | null'])]
                public function show() {}
            }
            PHP));

        app(Generator::class)->generateFull();

        return $this->generated('pages');
    }

    /** Laravel wraps in `data` when there is extra data and no wrapper. */
    public function test_with_wraps_a_resource_that_has_no_wrapper(): void
    {
        $pages = $this->pages(<<<'PHP'
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                public static $wrap = null;

                public function toArray($request): array { return ['id' => 1, 'data' => 2]; }

                /** @return array{meta: array{version: int}} */
                public function with($request): array { return ['meta' => ['version' => 1]]; }
            }
            PHP);

        $this->assertStringContainsString("import type { BareResourceWith } from './resources/BareResource';", $pages);
        $this->assertStringContainsString('bare: WrappedResource<BareResource> & BareResourceWith;', $pages);
        $this->assertStringContainsString('maybe: (WrappedResource<BareResource> & BareResourceWith) | null }', $pages);
    }

    public function test_an_undocumented_with_still_wraps(): void
    {
        $pages = $this->pages(<<<'PHP'
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                public static $wrap = null;

                public $with = ['meta' => 1];

                public function toArray($request): array { return ['id' => 1]; }
            }
            PHP);

        $this->assertStringContainsString('bare: WrappedResource<BareResource>;', $pages);
    }

    public function test_a_union_of_shapes_that_all_have_the_key_is_not_wrapped(): void
    {
        $pages = $this->pages(<<<'PHP'
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                /** @return array{data: int}|array{data: string, more: bool} */
                public function toArray($request): array { return $request->x ? ['data' => 1] : ['data' => 'a', 'more' => true]; }
            }
            PHP);

        $this->assertStringContainsString('bare: BareResource;', $pages);
    }

    public function test_a_union_of_shapes_of_which_one_lacks_the_key_is_wrapped(): void
    {
        $pages = $this->pages(<<<'PHP'
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                /** @return array{data: int}|array{more: bool} */
                public function toArray($request): array { return $request->x ? ['data' => 1] : ['more' => true]; }
            }
            PHP);

        $this->assertStringContainsString('bare: WrappedResource<BareResource>;', $pages);
    }
}
