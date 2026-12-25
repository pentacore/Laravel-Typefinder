<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\PostgresConnection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #316: a pivot column is typed as the same column of a model is. */
final class PivotColumnTypesTest extends ScratchAppTestCase
{
    public function test_an_unrecognised_pivot_column_type_is_reported(): void
    {
        Schema::create('scratch_dog_trick', function (Blueprint $table): void {
            $table->integer('dog_id');
            $table->integer('trick_id');
        });
        DB::statement('alter table scratch_dog_trick add column shape cube');
        $this->write('Models/Trick', 'class __CLASS extends \Illuminate\Database\Eloquent\Model {}');
        $this->write('Models/Dog', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { public function tricks() { return $this->belongsToMany(Trick::class, "scratch_dog_trick")->withPivot("shape"); } }');

        $regenResult = app(Generator::class)->generateFull();

        $this->assertStringContainsString("  shape: unknown;\n", $this->generated('models/ScratchDogTrickPivot'));
        $this->assertStringContainsString("scratch_dog_trick.shape: column type 'cube' not recognised", implode("\n", $regenResult->warnings));
    }

    public function test_a_postgres_enum_is_a_string_on_a_pivot(): void
    {
        $this->write('Models/Trick', 'class __CLASS extends \Illuminate\Database\Eloquent\Model {}');
        $this->write('Models/Dog', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $connection = "pg"; public function tricks() { return $this->belongsToMany(Trick::class, "dog_trick")->withPivot("mood"); } }');

        $column = static fn (string $name, string $type): array => ['name' => $name, 'type_name' => $type, 'type' => $type, 'nullable' => false, 'default' => null];
        $builder = Mockery::mock(Builder::class);
        $connection = new class($builder) extends PostgresConnection
        {
            public function __construct(private readonly Builder $builder)
            {
                parent::__construct(static fn (): null => null, 'pg', '', ['name' => 'pg', 'driver' => 'pgsql']);
            }

            public function getSchemaBuilder(): Builder
            {
                return $this->builder;
            }
        };
        $builder->shouldReceive('getConnection')->andReturn($connection);
        $builder->shouldReceive('getTypes')->andReturn([['name' => 'mood', 'type' => 'enum']]);
        $builder->shouldReceive('getColumns')->andReturnUsing(static fn (string $table): array => $table === 'dog_trick'
            ? [$column('dog_id', 'int4'), $column('trick_id', 'int4'), $column('mood', 'mood')]
            : [$column('id', 'int4')]);
        DB::extend('pg', static fn (): PostgresConnection => $connection);
        config(['database.connections.pg' => ['driver' => 'pg']]);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString("  mood: string;\n", $this->generated('models/DogTrickPivot'));
    }
}
