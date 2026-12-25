<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #321: a rule set of `Rule::anyOf()` may let null through. */
final class NullableAnyOfRuleTest extends ScratchAppTestCase
{
    public function test_a_nullable_rule_set_makes_the_field_nullable(): void
    {
        $this->write('Requests/Sample', $this->request(<<<'PHP'
            'x' => ['present', Rule::anyOf([['string'], ['nullable', 'integer']])],
            'y' => ['required', Rule::anyOf([['string'], ['nullable', 'integer']])],
            'z' => ['present', Rule::anyOf([['string'], ['integer']])],
            PHP));

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type Sample = {
              x: string | number | null;
              y: string | number;
              z: string | number;
            };
            TS, $this->generated('requests/Sample'));
    }
}
