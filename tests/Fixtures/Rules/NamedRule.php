<?php

declare(strict_types=1);

namespace Tests\Fixtures\Rules;

use Closure;
use Illuminate\Contracts\Validation\ParameterizedRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A custom rule Typefinder reads as the rule its argument names (Laravel 13+). */
final readonly class NamedRule implements ParameterizedRule, ValidationRule
{
    public function __construct(private string $name) {}

    /** @return list<string> */
    public function toArray(): array
    {
        return [$this->name];
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void {}
}
