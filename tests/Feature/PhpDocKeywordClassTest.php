<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** A class whose name is also a PHPDoc keyword (#342). */
final class PhpDocKeywordClassTest extends ScratchAppTestCase
{
    public function test_an_imported_class_wins_over_the_keyword(): void
    {
        $this->write('Models/Resource', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "posts"; }');
        $this->write('Enums/Scalar', 'enum __CLASS: string { case A = "a"; }');
        $this->write('Resources/ThingResource', str_replace('__NS', $this->namespace, <<<'PHP'
            use __NS\Enums\Scalar;
            use __NS\Models\Resource;

            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                /** @return array{r: Resource, rs: list<Resource>, s: value-of<Scalar>, k: scalar, d: Double} */
                public function toArray($request): array
                {
                    return ['r' => $this->r, 'rs' => $this->rs, 's' => $this->s, 'k' => $this->k, 'd' => $this->d];
                }
            }
            PHP));

        $warnings = app(Generator::class)->generateFull()->warnings;

        $this->assertStringContainsString(
            "  r: Resource;\n  rs: Resource[];\n  s: Scalar;\n  k: string | number | boolean;\n  d: number;",
            $this->generated('resources/ThingResource'),
        );
        $this->assertSame([], $warnings);
    }
}
