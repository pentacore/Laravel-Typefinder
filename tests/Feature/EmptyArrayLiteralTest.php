<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** An empty array in a literal `toArray()` is `[]` in the JSON (#340). */
final class EmptyArrayLiteralTest extends ScratchAppTestCase
{
    public function test_it_is_an_empty_array(): void
    {
        $this->write('Resources/TagResource', <<<'PHP'
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                public function toArray($request): array
                {
                    return ['tags' => [], 'nested' => ['a' => 1], 'maybe' => $this->when($request->x, ['a' => 1], [])];
                }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(
            "  tags: never[];\n  nested: { a: number };\n  maybe: { a: number } | never[];",
            $this->generated('resources/TagResource'),
        );
    }
}
