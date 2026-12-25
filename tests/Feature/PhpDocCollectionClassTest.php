<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** A documented `ResourceCollection` class that has a type of its own (#336). */
final class PhpDocCollectionClassTest extends ScratchAppTestCase
{
    public function test_it_is_a_reference_to_that_type(): void
    {
        $this->write('Resources/EnvResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/EnvCollection', 'class __CLASS extends \Illuminate\Http\Resources\Json\ResourceCollection {}');
        $this->write('Resources/AppResource', <<<'PHP'
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                /** @return array{env: EnvCollection} */
                public function toArray($request): array
                {
                    return ['env' => new EnvCollection($this->env)];
                }
            }
            PHP);

        $warnings = app(Generator::class)->generateFull()->warnings;

        $this->assertStringContainsString("import type { EnvCollection } from './EnvCollection';", $this->generated('resources/AppResource'));
        $this->assertStringContainsString('  env: EnvCollection;', $this->generated('resources/AppResource'));
        $this->assertSame([], $warnings);
    }
}
