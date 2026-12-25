<?php

declare(strict_types=1);

namespace Tests\Fixtures\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * One attribute stored in two columns (#302).
 *
 * @implements CastsAttributes<array<string, mixed>, array<string, mixed>>
 */
class AsMoney implements CastsAttributes
{
    public function __construct(private readonly string $minor, private readonly string $currency) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return ['minor' => $attributes[$this->minor], 'currency' => $attributes[$this->currency]];
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        return [$this->minor => $value['minor'], $this->currency => $value['currency']];
    }
}
