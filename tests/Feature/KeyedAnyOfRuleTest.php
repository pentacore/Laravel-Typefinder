<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #320: a keyed rule set of `Rule::anyOf()` validates the keys of the value. */
final class KeyedAnyOfRuleTest extends ScratchAppTestCase
{
    public function test_a_keyed_rule_set_is_an_object(): void
    {
        $this->write('Requests/Sample', $this->request(<<<'PHP'
            'contact' => ['required', Rule::anyOf([['email' => 'email'], ['age' => 'integer|required', 'tags' => 'array', 'tags.*' => 'string', 'home.city' => 'required|nullable|string']])],
            'either' => ['required', Rule::anyOf([['string'], ['rows.*.id' => 'required|integer']])],
            PHP));

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type Sample = {
              contact: { email?: string } | { age: number; tags?: string[] | Record<string, string>; home: { city: string | null } };
              either: string | { rows?: { id: number }[] };
            };
            TS, $this->generated('requests/Sample'));
    }
}
