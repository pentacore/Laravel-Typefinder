<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #305: the `@property` tag says whether an attribute in several columns may be null. */
final class UnstoredFillableNullableTest extends ScratchAppTestCase
{
    public function test_an_unstored_attribute_is_nullable_as_its_property_tag_says(): void
    {
        Schema::create('scratch_plans', function (Blueprint $table): void {
            $table->integer('planned_minor');
            $table->integer('actual_minor')->nullable();
        });
        $this->write('Casts/AsMoney', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderCast('{ minor: number }')]
            class AsMoney implements \Illuminate\Contracts\Database\Eloquent\CastsAttributes
            {
                public function get($model, string $key, mixed $value, array $attributes) { return null; }
                public function set($model, string $key, mixed $value, array $attributes) { return []; }
            }
            PHP);
        $this->write('Models/Plan', sprintf(<<<'PHP'
            /**
             * @property object $planned
             * @property object|null $actual
             * @property ?string $note
             */
            class Plan extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_plans';
                protected $fillable = ['planned', 'actual', 'note'];
                protected $casts = ['planned' => \%1$s\Casts\AsMoney::class, 'actual' => \%1$s\Casts\AsMoney::class];
                public function setNoteAttribute(?string $note): void {}
            }
            PHP, $this->namespace));

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type PlanCreate = {
              planned: { minor: number };
              actual?: { minor: number } | null;
              note?: string | null;
            };

            export type PlanUpdate = {
              planned?: { minor: number };
              actual?: { minor: number } | null;
              note?: string | null;
            };
            TS, $this->generated('models/Plan'));
    }
}
