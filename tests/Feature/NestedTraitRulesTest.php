<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #323: rules in a trait of a trait, or in an aliased trait method. */
final class NestedTraitRulesTest extends ScratchAppTestCase
{
    public function test_tags_docs_and_branches_are_read_through_nested_and_aliased_traits(): void
    {
        $this->write('Requests/Concerns/Base', <<<'PHP'
            trait Base
            {
                protected function scopeRules(): array
                {
                    return [
                        /** @query */
                        'scope' => 'string',
                        /** @var array<string, string> */
                        'names' => 'array',
                        'names.*' => 'string',
                    ];
                }
            }
            PHP);
        $this->write('Requests/Concerns/Branches', <<<'PHP'
            trait Branches
            {
                public function branchRules(): array { return $this->user() ? ['a' => 'string'] : []; }
            }
            PHP);
        $this->write('Requests/Concerns/Outer', 'trait __CLASS { use Base; }');
        $this->write('Requests/Nested', 'class __CLASS extends \Illuminate\Foundation\Http\FormRequest { use Concerns\Outer; public function rules(): array { return $this->scopeRules(); } }');
        $this->write('Requests/Aliased', 'class __CLASS extends \Illuminate\Foundation\Http\FormRequest { use Concerns\Base { scopeRules as sr; } public function rules(): array { return $this->sr(); } }');
        $this->write('Requests/Branched', 'class __CLASS extends \Illuminate\Foundation\Http\FormRequest { use Concerns\Branches { branchRules as rules; } }');

        $regenResult = app(Generator::class)->generateFull();

        foreach (['Nested', 'Aliased'] as $name) {
            $output = $this->generated('requests/'.$name);
            $this->assertStringContainsString("export type {$name} = {\n  names?: Record<string, string>;\n};", $output);
            $this->assertStringContainsString("export type {$name}Query = {\n  scope?: string;\n};", $output);
        }

        $this->assertStringContainsString('Branched: rules() branches on request state ($this->user())', implode("\n", $regenResult->warnings));
    }
}
