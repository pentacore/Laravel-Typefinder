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
     * The type name of a pivot table: `role_user` is `RoleUserPivot`.
     */
    public static function typeName(string $table): string
    {
        return str_replace(' ', '', ucwords(str_replace('_', ' ', $table))).'Pivot';
    }

    /**
     * One pivot per table, with the columns of every relation over it: a
     * column only some of them read is optional (#269). The first relation
     * that reads a column decides its type and place.
     *
     * @param  list<array{relationships?: list<array<string, mixed>>}>  $allModels
     * @return list<array{name: string, columns: list<array{name: string, type: mixed, nullable?: bool, optional?: true}>, withTimestamps: bool}>
     */
    public function resolve(array $allModels): array
    {
        /** @var array<string, list<array<string, mixed>>> $byTable */
        $byTable = [];

        foreach ($allModels as $allModel) {
            foreach ($allModel['relationships'] ?? [] as $rel) {
                if ($rel['type'] === 'manyWithPivot' && isset($rel['pivot'])) {
                    $byTable[$rel['pivot']['table']][] = $rel['pivot'];
                }
            }
        }

        $pivots = [];
        foreach ($byTable as $table => $relationPivots) {
            $columns = [];
            $readBy = [];
            foreach ($relationPivots as $relationPivot) {
                foreach ($this->columns($relationPivot) as $column) {
                    $columns[$column['name']] ??= $column;
                    $readBy[$column['name']] = ($readBy[$column['name']] ?? 0) + 1;
                }
            }

            foreach ($readBy as $name => $count) {
                if ($count < count($relationPivots)) {
                    $columns[$name]['optional'] = true;
                }
            }

            $pivots[] = [
                'name' => self::typeName((string) $table),
                'columns' => array_values($columns),
                'withTimestamps' => array_any($relationPivots, static fn (array $relationPivot): bool => (bool) $relationPivot['withTimestamps']),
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

        return array_values(array_intersect(array_column($this->columns($pivot), 'name'), $optional));
    }

    /**
     * A relation's pivot columns: typed at extraction, or, for a relation not
     * read from a model, keys as numbers and the other columns nullable strings.
     *
     * @param  array<string, mixed>  $pivot
     * @return list<array{name: string, type: mixed, nullable?: bool}>
     */
    private function columns(array $pivot): array
    {
        if (isset($pivot['columns'])) {
            return $pivot['columns'];
        }

        $columns = [
            ['name' => $pivot['foreignKey'], 'type' => 'number'],
            ['name' => $pivot['relatedKey'], 'type' => 'number'],
        ];

        if (isset($pivot['morphType'])) {
            $columns[] = ['name' => $pivot['morphType'], 'type' => 'string'];
        }

        foreach ($pivot['withPivot'] as $col) {
            $columns[] = ['name' => $col, 'type' => 'string', 'nullable' => true];
        }

        return $columns;
    }
}
