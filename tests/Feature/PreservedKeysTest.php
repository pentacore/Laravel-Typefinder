<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Resources\Attributes\PreserveKeys;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** A collection of a resource that preserves its keys (#341). */
final class PreservedKeysTest extends ScratchAppTestCase
{
    public function test_it_is_a_list_or_an_object(): void
    {
        $this->write('Resources/KeyedResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public $preserveKeys = true; public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/KeyedCollection', 'class __CLASS extends \Illuminate\Http\Resources\Json\ResourceCollection { public $preserveKeys = true; }');
        $this->write('Resources/PlainResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public $preserveKeys = false; public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/ListResource', <<<'PHP'
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                public function toArray($request): array
                {
                    return ['keyed' => KeyedResource::collection($this->a), 'plain' => PlainResource::collection($this->a)];
                }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(
            "  keyed: KeyedResource[] | Record<string, KeyedResource>;\n  plain: PlainResource[];",
            $this->generated('resources/ListResource'),
        );
        $this->assertStringContainsString(
            'export type KeyedCollection = KeyedResource[] | Record<string, KeyedResource>;',
            $this->generated('resources/KeyedCollection'),
        );
    }

    public function test_the_attribute_preserves_them_too(): void
    {
        if (! class_exists(PreserveKeys::class)) {
            $this->markTestSkipped('This Laravel has no PreserveKeys attribute.');
        }

        $this->write('Resources/KeyedResource', '#[\Illuminate\Http\Resources\Attributes\PreserveKeys] class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/ListResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray($r): array { return ["keyed" => KeyedResource::collection($this->a)]; } }');

        app(Generator::class)->generateFull();

        $this->assertStringContainsString('  keyed: KeyedResource[] | Record<string, KeyedResource>;', $this->generated('resources/ListResource'));
    }
}
