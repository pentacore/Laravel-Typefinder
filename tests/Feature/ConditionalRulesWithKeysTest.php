<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #327: the branches of `Rule::when()` on a field with rules for its keys. */
final class ConditionalRulesWithKeysTest extends ScratchAppTestCase
{
    public function test_a_scalar_branch_stays_next_to_the_keys(): void
    {
        $this->write('Requests/Sample', $this->request(<<<'PHP'
            'wh' => ['required', Rule::when(false, ['array'], ['string'])],
            'wh.name' => ['required', 'string'],
            'list' => ['required', Rule::when(false, ['array'], ['integer'])],
            'list.*.id' => ['required', 'integer'],
            'tags' => ['required', Rule::when(false, ['list'], ['boolean'])],
            'tags.*' => ['string'],
            'keys' => ['required', Rule::when(true, ['array:a,b'])],
            'keys.a' => ['required', 'string'],
            'gone' => ['required', Rule::when(true, ['array'], ['prohibited'])],
            'gone.a' => ['required', 'string'],
            PHP));

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type Sample = {
              wh: { name: string } | string;
              list: { id: number }[] | Record<string, { id: number }> | number;
              tags: string[] | boolean;
              keys: {
                a: string;
                b?: unknown;
              };
              gone: {
                a: string;
              };
            };
            TS, $this->generated('requests/Sample'));
    }
}
