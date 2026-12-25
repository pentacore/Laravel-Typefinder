<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PHP turns the array key '0' into an int.
 */
final class NumericKeyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @var array<string, string>|null */
            '0' => ['nullable', 'array'],
            '0.*' => ['string'],
        ];
    }
}
