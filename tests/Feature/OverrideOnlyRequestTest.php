<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #325: a request typed from its overrides alone, next to one with documented containers. */
final class OverrideOnlyRequestTest extends ScratchAppTestCase
{
    public function test_it_takes_nothing_from_the_request_before_it(): void
    {
        $this->write('Requests/First', <<<'PHP'
            class First extends \Illuminate\Foundation\Http\FormRequest
            {
                public function rules(): array
                {
                    return [
                        /** @var array<string, array{sku: string}> */
                        'items' => ['required', 'array'],
                        'items.*.sku' => ['required', 'string'],
                    ];
                }
            }
            PHP);
        $this->write('Requests/Second', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderOverrides(['items.*.sku' => 'string'])]
            class Second extends \Illuminate\Foundation\Http\FormRequest
            {
                public function rules(): array { throw new \RuntimeException('no'); }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString("  items?: {\n    sku: string;\n  }[];\n", $this->generated('requests/Second'));
    }
}
