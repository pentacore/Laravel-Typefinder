<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Resolvers;

/**
 * Derives the pivot types from the `belongsToMany` / `morphToMany` relations
 * of the extracted models: one per pivot table.
 */
final class PivotResolver
{
    /**
     * The type name of a pivot table: `role_user` is `RoleUserPivot`,
     * `main.role_user` is `MainRoleUserPivot`.
     */
    public static function typeName(string $table): string
    {
        $name = str_replace(' ', '', ucwords((string) preg_replace('/[^\pL\pN]+/u', ' ', $table))).'Pivot';

        // An identifier cannot start with a digit.
        return ctype_digit($name[0]) ? '_'.$name : $name;
    }

    /**
     * Keep columns from every relation over a shared table. A field present
     * in only some relations is optional, not necessarily nullable.
     *
     * @param  list<array{relationships?: list<array<string, mixed>>}>  $allModels
     * @return list<array{name: string, columns: list<array{name: string, type: mixed, nullable?: bool, optional?: bool}>, withTimestamps: bool}>
     */
    public function resolve(array $allModels): array
    {
        $tables = [];

        foreach ($allModels as $allModel) {
            foreach ($allModel['relationships'] ?? [] as $rel) {
                if ($rel['type'] === 'manyWithPivot' && isset($rel['pivot'])) {
                    $tables[$rel['pivot']['table']][] = $rel['pivot'];
                }
            }
        }

        $pivots = [];
        foreach ($tables as $table => $relations) {
            $pivots[] = [
                'name' => self::typeName($table),
                'columns' => count($relations) === 1
                    ? $this->columns($relations[0])
                    : $this->mergeColumns($relations),
                'withTimestamps' => array_any($relations, $this->addsTimestamps(...)),
            ];
        }

        return $pivots;
    }

    /**
     * The columns a relation reads that its table's pivot type has as
     * optional, because another relation over the table does not read them.
     *
     * @param  array<string, mixed>  $pivot  the relation's pivot details
     * @param  list<array{relationships?: list<array<string, mixed>>}>  $allModels
     * @return list<string>
     */
    public function optionalColumnsReadBy(array $pivot, array $allModels): array
    {
        $optional = [];
        foreach ($this->resolve($allModels) as $resolved) {
            if ($resolved['name'] === self::typeName((string) $pivot['table'])) {
                $optional = array_column(array_filter($resolved['columns'], static fn (array $column): bool => $column['optional'] ?? false), 'name');
            }
        }

        $read = array_column($this->columns($pivot), 'name');
        if ($this->addsTimestamps($pivot)) {
            $read = [...$read, 'created_at', 'updated_at'];
        }

        return array_values(array_unique(array_intersect($read, $optional)));
    }

    /**
     * Whether `created_at` / `updated_at` come on top of the pivot's columns.
     * The columns read from a relation have its timestamps already, by the
     * names `withTimestamps()` was given (#313).
     *
     * @param  array<string, mixed>  $pivot
     */
    private function addsTimestamps(array $pivot): bool
    {
        return ! isset($pivot['columns']) && ($pivot['withTimestamps'] ?? false);
    }

    /**
     * @param  list<array<string, mixed>>  $relations
     * @return list<array{name: string, type: mixed, nullable?: bool, optional?: bool}>
     */
    private function mergeColumns(array $relations): array
    {
        $merged = [];
        $types = [];
        $occurrences = [];

        foreach ($relations as $relation) {
            $columns = array_column($this->columns($relation), null, 'name');
            if ($this->addsTimestamps($relation)) {
                foreach (['created_at', 'updated_at'] as $timestamp) {
                    $columns[$timestamp] ??= ['name' => $timestamp, 'type' => 'string', 'nullable' => true];
                }
            }

            foreach ($columns as $name => $column) {
                $merged[$name] ??= ['name' => $name, 'type' => $column['type']];
                if (isset($column['nullable'])) {
                    $merged[$name]['nullable'] = ($merged[$name]['nullable'] ?? false) || $column['nullable'];
                }

                $types[$name][serialize($column['type'])] = $column['type'];
                $occurrences[$name] = ($occurrences[$name] ?? 0) + 1;
            }
        }

        // Models are read in a fixed order, so the first relation that reads
        // a column decides its place; keys stay first, as on one relation.
        foreach ($merged as $name => &$column) {
            if (count($types[$name]) > 1) {
                ksort($types[$name]);
                $column['type'] = ['anyOf' => array_values($types[$name])];
            }

            if ($occurrences[$name] < count($relations)) {
                $column['optional'] = true;
            }
        }

        unset($column);

        return array_values($merged);
    }

    /**
     * @param  array<string, mixed>  $pivot
     * @return list<array{name: string, type: mixed, nullable?: bool}>
     */
    private function columns(array $pivot): array
    {
        if (isset($pivot['columns'])) {
            return $pivot['columns'];
        }

        // No typed columns (a relation not read from a model): keys are
        // numbers, the other columns nullable strings.
        $columns = [
            ['name' => $pivot['foreignKey'], 'type' => 'number'],
            ['name' => $pivot['relatedKey'], 'type' => 'number'],
        ];

        if (isset($pivot['morphType'])) {
            $columns[] = ['name' => $pivot['morphType'], 'type' => 'string'];
        }

        foreach ($pivot['withPivot'] as $name) {
            $columns[] = ['name' => $name, 'type' => 'string', 'nullable' => true];
        }

        return $columns;
    }
}
