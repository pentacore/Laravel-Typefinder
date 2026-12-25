<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #329: Laravel builds a form request through the container. */
final class RequestConstructorTest extends ScratchAppTestCase
{
    public function test_a_request_with_constructor_dependencies_is_typed(): void
    {
        $this->write('Support/Clock', 'class __CLASS { public function rule(): string { return "integer"; } }');
        $this->write('Support/Clocked', 'interface __CLASS {}');
        $this->write('Requests/Injected', sprintf('class __CLASS extends \Illuminate\Foundation\Http\FormRequest { public function __construct(private \%s\Support\Clock $clock) { parent::__construct(); } public function rules(): array { return ["a" => ["required", $this->clock->rule()]]; } public function passedValidation(): void { throw new \Exception; } protected function failedValidation($validator): void { throw new \Exception("validated"); } }', $this->namespace));
        $unbound = 'class __CLASS extends \Illuminate\Foundation\Http\FormRequest { public function __construct(\%s\Support\Clocked $clock) { parent::__construct(); } public function rules(): array { return ["a" => "string"]; } }';
        $this->write('Requests/Unbound', sprintf($unbound, $this->namespace));
        $this->write('Requests/Declared', "#[\Pentacore\Typefinder\Attributes\TypefinderOverrides(['a' => 'number'])]\n".sprintf($unbound, $this->namespace));

        $warnings = implode("\n", app(Generator::class)->generateFull()->warnings);

        $this->assertStringContainsString("  a: number;\n", $this->generated('requests/Injected'));
        $this->assertStringContainsString("  a: number;\n", $this->generated('requests/Declared'));
        $this->assertStringContainsString('Requests\Unbound', $warnings);
        $this->assertStringNotContainsString('Requests\Injected', $warnings);
    }
}
