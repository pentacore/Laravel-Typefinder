<?php

declare(strict_types=1);

namespace Tests\Fixtures\Rules;

use Illuminate\Validation\Rule;

/** Rules several requests share, from static helpers (#426). */
class SharedRules
{
    /** @return list<mixed> */
    public static function owned(?int $id): array
    {
        return ['integer', Rule::exists('categories', 'id')->where('blog_id', $id)];
    }

    /** @return array<string, mixed> */
    public static function fields(?int $id): array
    {
        return ['a' => static::owned($id)];
    }

    /** @return array<string, mixed> */
    public static function pick(?int $id): array
    {
        return $id !== null ? ['a' => 'string'] : [];
    }

    /** @return list<string> */
    public static function oneOf(string $values): array
    {
        return ['string', 'in:'.$values];
    }

    /** @param  array<mixed>  $arguments */
    public static function __callStatic(string $name, array $arguments): string
    {
        return $arguments[0] === null ? 'string' : 'integer';
    }
}
