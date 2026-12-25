<?php

declare(strict_types=1);

namespace Tests\Fixtures\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A custom rule configured by its constructor (#423). */
final readonly class FreeEmail implements ValidationRule
{
    public function __construct(public mixed $ignored) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void {}
}
