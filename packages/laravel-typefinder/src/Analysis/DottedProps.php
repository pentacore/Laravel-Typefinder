<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Analysis;

/**
 * Inertia unpacks a prop whose key has dots into an object, as `Arr::set()`
 * does: `'auth.user' => …` is `props.auth.user` in the page (#348).
 */
final class DottedProps
{
    /**
     * The fields with every dotted name turned into nested `object` nodes. An
     * object is optional when all its fields are.
     *
     * @param  list<array{name: string, type: array<string, mixed>, optional: bool}>  $fields
     * @return list<array{name: string, type: array<string, mixed>, optional: bool}>
     */
    public static function nest(array $fields): array
    {
        $nested = [];

        foreach ($fields as $field) {
            $segments = explode('.', $field['name']);
            $name = array_shift($segments);

            foreach (array_reverse($segments) as $segment) {
                $field['type'] = ['kind' => 'object', 'fields' => [['name' => $segment, 'type' => $field['type'], 'optional' => $field['optional']]], 'open' => false];
            }

            $nested = self::add($nested, ['name' => $name] + $field, $segments !== []);
        }

        return array_values($nested);
    }

    /**
     * @param  array<string, array{name: string, type: array<string, mixed>, optional: bool}>  $fields  by name
     * @param  array{name: string, type: array<string, mixed>, optional: bool}  $field
     * @param  bool  $dotted  the field sets a key inside the prop, not the prop
     * @return array<string, array{name: string, type: array<string, mixed>, optional: bool}>
     */
    private static function add(array $fields, array $field, bool $dotted): array
    {
        $existing = $fields[$field['name']] ?? null;

        if ($existing === null) {
            $fields[$field['name']] = $field;

            return $fields;
        }

        $fields[$field['name']] = [
            'name' => $field['name'],
            'type' => self::merge($existing['type'], $field['type'], $dotted),
            'optional' => $existing['optional'] && $field['optional'],
        ];

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $existing
     * @param  array<string, mixed>  $type
     * @return array<string, mixed>
     */
    private static function merge(array $existing, array $type, bool $dotted): array
    {
        if ($existing['kind'] === 'object' && $type['kind'] === 'object') {
            $fields = array_column($existing['fields'], null, 'name');
            foreach ($type['fields'] as $field) {
                $fields = self::add($fields, $field, $dotted);
            }

            return ['kind' => 'object', 'fields' => array_values($fields), 'open' => $existing['open'] || $type['open']];
        }

        if (! $dotted) {
            return $type;
        }

        // A key set inside a prop of another type: `unknown` stays so.
        return $existing === ['kind' => 'ts', 'ts' => 'unknown'] ? $existing : ['kind' => 'intersection', 'of' => [$existing, $type]];
    }
}
