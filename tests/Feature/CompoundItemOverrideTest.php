<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #328: an override for the items of a list may be a union, an intersection or a function. */
final class CompoundItemOverrideTest extends ScratchAppTestCase
{
    public function test_a_compound_item_type_is_parenthesised(): void
    {
        $this->write('Requests/Sample', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderOverrides([
                'roles.*' => '"a"|"b"',
                'ids.*' => 'string & {}',
                'nested.*' => '{ a: 1 | 2 }',
                'piped.*' => "'a|b'",
                'calls.*' => '() => void',
                'deep.*.*' => '1|2',
            ])]
            class Sample extends \Illuminate\Foundation\Http\FormRequest
            {
                public function rules(): array { return ['states.*' => [\Illuminate\Validation\Rule::in(['x|y'])], 'kinds.*' => [\Illuminate\Validation\Rule::in(['x', 'y'])]]; }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type Sample = {
              states?: 'x|y'[];
              kinds?: ('x' | 'y')[];
              roles?: ("a"|"b")[];
              ids?: (string & {})[];
              nested?: { a: 1 | 2 }[];
              piped?: 'a|b'[];
              calls?: (() => void)[];
              deep?: (1|2)[][];
            };
            TS, $this->generated('requests/Sample'));
    }
}
