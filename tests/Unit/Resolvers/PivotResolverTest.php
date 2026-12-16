<?php

declare(strict_types=1);

namespace Tests\Unit\Resolvers;

use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Resolvers\PivotResolver;
use PHPUnit\Framework\TestCase;

final class PivotResolverTest extends TestCase
{
    public function test_type_name_is_the_studly_table_name_with_a_pivot_suffix(): void
    {
        $this->assertSame('RoleUserPivot', PivotResolver::typeName('role_user'));
        $this->assertSame('TaggablesPivot', PivotResolver::typeName('taggables'));
    }

    public function test_one_pivot_per_table_merges_columns_in_either_model_order(): void
    {
        $models = [
            $this->model([$this->relation('role_user', 'role_id', 'user_id')]),
            $this->model([
                $this->relation('role_user', 'user_id', 'role_id', withPivot: ['assigned_at'], withTimestamps: true),
                ['type' => 'many', 'name' => 'posts'],
            ]),
        ];
        $resolver = new PivotResolver;
        $pivots = $resolver->resolve($models);

        // The order only decides the columns' places, not what they are.
        $this->assertEquals(
            array_column($pivots[0]['columns'], null, 'name'),
            array_column($resolver->resolve(array_reverse($models))[0]['columns'], null, 'name'),
        );
        $this->assertSame([[
            'name' => 'RoleUserPivot',
            'columns' => [
                ['name' => 'role_id', 'type' => 'number'],
                ['name' => 'user_id', 'type' => 'number'],
                ['name' => 'assigned_at', 'type' => 'string', 'nullable' => true, 'optional' => true],
                ['name' => 'created_at', 'type' => 'string', 'nullable' => true, 'optional' => true],
                ['name' => 'updated_at', 'type' => 'string', 'nullable' => true, 'optional' => true],
            ],
            'withTimestamps' => true,
        ]], $pivots);
        $output = new TypeScriptRenderer()->renderPivot($pivots[0]);

        $this->assertStringContainsString('  assigned_at?: string | null;', $output);
        $this->assertStringContainsString('  created_at?: string | null;', $output);
        $this->assertSame(1, substr_count($output, 'updated_at?'));
        $this->assertStringContainsString('  user_id: number;', $output);
    }

    public function test_a_shared_column_can_have_different_casts_without_becoming_optional(): void
    {
        $plain = $this->relation('role_user', 'role_id', 'user_id');
        $plain['pivot']['columns'] = [['name' => 'flag', 'type' => 'number', 'nullable' => false]];
        $cast = $plain;
        $cast['pivot']['columns'] = [['name' => 'flag', 'type' => 'boolean', 'nullable' => true]];

        $models = [$this->model([$plain]), $this->model([$cast])];
        $resolver = new PivotResolver;
        $pivots = $resolver->resolve($models);
        $output = new TypeScriptRenderer()->renderPivot($pivots[0]);

        $this->assertSame($pivots, $resolver->resolve(array_reverse($models)));
        $this->assertStringContainsString('  flag: number | boolean | null;', $output);
    }

    public function test_a_morph_pivot_has_its_type_column(): void
    {
        $pivots = new PivotResolver()->resolve([
            $this->model([$this->relation('taggables', 'taggable_id', 'tag_id', morphType: 'taggable_type')]),
        ]);

        $this->assertSame(
            [['name' => 'taggable_id', 'type' => 'number'], ['name' => 'tag_id', 'type' => 'number'], ['name' => 'taggable_type', 'type' => 'string']],
            $pivots[0]['columns'],
        );
    }

    public function test_a_relation_without_pivot_details_yields_none(): void
    {
        $this->assertSame([], new PivotResolver()->resolve([$this->model([['type' => 'manyWithPivot', 'name' => 'roles']])]));
    }

    /**
     * @param  list<array<string, mixed>>  $relationships
     * @return array{relationships: list<array<string, mixed>>}
     */
    private function model(array $relationships): array
    {
        return ['relationships' => $relationships];
    }

    /**
     * @param  list<string>  $withPivot
     * @return array<string, mixed>
     */
    private function relation(string $table, string $foreignKey, string $relatedKey, array $withPivot = [], bool $withTimestamps = false, ?string $morphType = null): array
    {
        return ['type' => 'manyWithPivot', 'name' => 'x', 'pivot' => array_filter([
            'table' => $table,
            'foreignKey' => $foreignKey,
            'relatedKey' => $relatedKey,
            'morphType' => $morphType,
            'withPivot' => $withPivot,
            'withTimestamps' => $withTimestamps,
        ], static fn (mixed $value): bool => $value !== null)];
    }
}
