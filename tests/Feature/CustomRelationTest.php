<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #317: a relation class of the app or a package, outside the hierarchy of Laravel. */
final class CustomRelationTest extends ScratchAppTestCase
{
    public function test_a_custom_relation_is_unknown_with_a_warning(): void
    {
        Schema::create('scratch_nodes', function (Blueprint $table): void {
            $table->integer('id');
        });
        $this->write('Support/Ancestors', <<<'PHP'
            class Ancestors extends \Illuminate\Database\Eloquent\Relations\Relation
            {
                public function addConstraints(): void {}
                public function addEagerConstraints(array $models): void {}
                public function initRelation(array $models, $relation): array { return $models; }
                public function match(array $models, \Illuminate\Database\Eloquent\Collection $results, $relation): array { return $models; }
                public function getResults(): mixed { return null; }
            }
            PHP);
        $relation = sprintf('public function %%s(): \%1$s\Support\Ancestors { return new \%1$s\Support\Ancestors($this->newQuery(), $this); }', $this->namespace);
        $this->write('Models/Node', "#[\Pentacore\Typefinder\Attributes\TypefinderOverrides(['declared' => 'Node[]'])]\nclass __CLASS extends \Illuminate\Database\Eloquent\Model { protected \$table = 'scratch_nodes'; ".sprintf($relation, 'ancestors').' '.sprintf($relation, 'declared').' }');

        $regenResult = app(Generator::class)->generateFull();

        $output = $this->generated('models/Node');
        $this->assertStringContainsString("  ancestors?: unknown;\n", $output);
        $this->assertStringContainsString("  declared?: Node[];\n", $output);
        $warnings = implode("\n", $regenResult->warnings);
        $this->assertStringContainsString('Node::ancestors(): ', $warnings);
        $this->assertStringNotContainsString('Node::declared()', $warnings);
    }
}
