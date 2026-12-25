<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Extractors\ModelExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Resolvers\CastTypeResolver;
use Pentacore\Typefinder\Resolvers\ColumnTypeResolver;
use Tests\Fixtures\Models\UnstoredFillable;
use Tests\TestCase;

/**
 * Issue #302: a fillable attribute that is no column (a value object cast
 * writes other columns) was dropped from the write shapes without a warning.
 */
final class UnstoredFillableTest extends TestCase
{
    /** @var list<string> */
    private array $warnings = [];

    public function test_attributes_the_model_can_write_are_in_the_write_shapes(): void
    {
        $output = $this->render();

        $this->assertStringContainsString(<<<'TS'
            export type UnstoredFillableCreate = {
              name: string;
              price: { minor: number; currency: string };
              amount: unknown;
              discount: number | null;
              nickname: string;
              alias: unknown;
            };
            TS, $output);
        $this->assertStringContainsString("  price?: { minor: number; currency: string };\n  amount?: unknown;\n", $output);
    }

    public function test_they_are_not_in_the_read_type(): void
    {
        $read = (string) strstr($this->render(), 'export type UnstoredFillableCreate', true);

        $this->assertStringNotContainsString('price', $read);
        $this->assertStringNotContainsString('nickname', $read);
    }

    public function test_untyped_and_unwritable_attributes_are_warned_about(): void
    {
        $this->render();

        $this->assertCount(4, $this->warnings);
        $this->assertStringContainsString("UnstoredFillable.amount: cast 'Tests\\Fixtures\\Casts\\AsMoney:amount_minor,amount_currency' has no TypeScript mapping", $this->warnings[0]);
        $this->assertStringContainsString('UnstoredFillable.alias: ', $this->warnings[1]);
        $this->assertStringContainsString('emitted as `unknown`', $this->warnings[1]);
        $this->assertStringContainsString('UnstoredFillable.legacy: fillable, but', $this->warnings[2]);
        $this->assertStringContainsString('UnstoredFillable.typo: fillable, but', $this->warnings[3]);
    }

    public function test_nothing_is_added_when_mass_assignment_is_not_respected_or_write_shapes_are_off(): void
    {
        config(['typefinder.models.respect_mass_assignment' => false]);
        $this->assertStringNotContainsString('price', $this->render());

        config(['typefinder.models.respect_mass_assignment' => true, 'typefinder.models.emit_write_shapes' => false]);
        $this->render();

        $this->assertSame([], $this->warnings);
    }

    private function render(): string
    {
        $model = new ModelExtractor(new ColumnTypeResolver, new CastTypeResolver, function (string $message): void {
            $this->warnings[] = $message;
        })->extract(UnstoredFillable::class);

        return new TypeScriptRenderer()->renderModelFile($model, [], [$model], true, []);
    }
}
