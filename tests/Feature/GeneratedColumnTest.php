<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #312: the database computes a generated column and refuses a value for it. */
final class GeneratedColumnTest extends ScratchAppTestCase
{
    public function test_a_generated_column_is_only_in_the_read_type(): void
    {
        Schema::create('scratch_people', function (Blueprint $table): void {
            $table->string('first');
            $table->string('stored')->storedAs("first || ' x'")->nullable();
            $table->string('virtual')->virtualAs("first || ' y'")->nullable();
        });
        $this->write('Models/Person', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_people"; protected $guarded = []; }');

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type Person = {
              first: string;
              stored: string | null;
              virtual: string | null;
            };

            export type PersonCreate = {
              first: string;
            };

            export type PersonUpdate = {
              first?: string;
            };
            TS, $this->generated('models/Person'));
    }
}
