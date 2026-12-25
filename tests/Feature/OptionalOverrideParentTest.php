<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #330: a parent whose keys are all optional is optional. */
final class OptionalOverrideParentTest extends ScratchAppTestCase
{
    public function test_an_optional_override_does_not_require_its_parent(): void
    {
        $this->write('Requests/Sample', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderOverrides(['meta.note?' => 'string', 'both.a?' => 'string', 'both.b' => 'string', 'ruled.a?' => 'string'])]
            class Sample extends \Illuminate\Foundation\Http\FormRequest
            {
                public function rules(): array { return ['ruled.a' => 'required|integer']; }
            }
            PHP);

        app(Generator::class)->generateFull();

        $output = $this->generated('requests/Sample');
        $this->assertStringContainsString("  meta?: {\n    note?: string;\n  };\n", $output);
        $this->assertStringContainsString("  both: {\n    a?: string;\n    b: string;\n  };\n", $output);
        $this->assertStringContainsString("  ruled?: {\n    a?: string;\n  };\n", $output);
    }
}
