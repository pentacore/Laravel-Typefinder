<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ScratchAppTestCase;

/** #324: a branch on request state through a `switch` or a local variable. */
final class IndirectRequestStateTest extends ScratchAppTestCase
{
    #[DataProvider('bodies')]
    public function test_an_indirect_branch_is_reported(string $body, ?string $read): void
    {
        $this->write('Requests/Indirect', "use Illuminate\Validation\Rule;\nclass __CLASS extends \Illuminate\Foundation\Http\FormRequest { public function rules(): array { {$body} } }");

        $warnings = implode("\n", app(Generator::class)->generateFull()->warnings);

        if ($read === null) {
            $this->assertStringNotContainsString('request state', $warnings);
        } else {
            $this->assertStringContainsString(sprintf('rules() branches on request state (%s)', $read), $warnings);
        }
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function bodies(): iterable
    {
        yield 'local variable' => ['$isUpdate = $this->isMethod("PUT"); $rules = []; if ($isUpdate) { $rules["id"] = "integer"; } return $rules;', '$this->isMethod()'];
        yield 'variable of a variable' => ['$user = $this->user(); $admin = $user?->admin; return $admin ? ["a" => "string"] : [];', '$this->user()'];
        yield 'switch' => ['switch ($this->method()) { case "PUT": return ["a" => "string"]; default: return []; }', '$this->method()'];
        yield 'case' => ['switch (true) { case $this->isMethod("PUT"): return ["a" => "string"]; default: return []; }', '$this->isMethod()'];
        yield 'variable without state' => ['$short = strlen("a") < 2; return $short ? ["a" => "string"] : [];', null];
        yield 'variable that only holds a rule' => ['$unique = Rule::unique("t")->ignore($this->route("x")); return $unique ? ["a" => $unique] : [];', null];
        yield 'variable that is assigned itself' => ['$a = 1; $a = $a + 1; return $a ? ["a" => "string"] : [];', null];
    }
}
