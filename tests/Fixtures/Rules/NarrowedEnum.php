<?php

declare(strict_types=1);

namespace Tests\Fixtures\Rules;

use Illuminate\Validation\Rules\Enum;

/** A custom rule Typefinder reads the type of, from its constructor argument. */
final class NarrowedEnum extends Enum {}
