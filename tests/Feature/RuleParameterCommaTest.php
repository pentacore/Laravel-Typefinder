<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #322: a parameter in the array form of a rule is taken as it is. */
final class RuleParameterCommaTest extends ScratchAppTestCase
{
    public function test_a_value_with_a_comma_or_quote_is_one_value(): void
    {
        $this->write('Requests/Sample', $this->request(<<<'PHP'
            'x' => ['required', ['in', 'a,b', 'c', 'say "hi"']],
            'y' => ['required', ['array', 'a,b', 'c']],
            PHP));

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type Sample = {
              x: 'a,b' | 'c' | 'say "hi"';
              y: { 'a,b'?: unknown; c?: unknown };
            };
            TS, $this->generated('requests/Sample'));
    }
}
