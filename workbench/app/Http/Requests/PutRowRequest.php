<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An `array` rule with `.*` rules accepts a list or a map with string keys;
 * a `@var` PHPDoc on the key picks one (#259).
 *
 * @phpstan-type Labels array<string, string>|null
 */
class PutRowRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            /**
             * @var array<string, string|null>
             */
            'values' => ['required', 'array'],
            'values.*' => ['nullable', 'string'],

            /** @var list<int> */
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],

            /** @var array<int, string> */
            'names' => ['array'],
            'names.*' => ['string'],

            'cells' => ['required', 'array'],
            'cells.*' => ['nullable', 'string'],

            // A `@var` without a key type picks neither.
            /** @var array<string> */
            'codes' => ['array'],
            'codes.*' => ['string'],

            'positions' => ['required', 'array', 'list'],
            'positions.*' => ['integer'],

            /** @var array<string, array{label: string}> */
            'columns' => ['required', 'array'],
            'columns.*.label' => ['required', 'string'],

            'rows' => ['array'],
            'rows.*.id' => ['required', 'integer'],

            // `null` in the type leaves the container as it is (#296).
            /** @var array<string, string>|null */
            'notes' => ['nullable', 'array'],
            'notes.*' => ['string'],

            /** @var ?array<string, string> */
            'hints' => ['nullable', 'array'],
            'hints.*' => ['string'],

            /** @var null|list<int> */
            'scores' => ['nullable', 'array'],
            'scores.*' => ['integer'],

            /** @var Labels */
            'labels' => ['nullable', 'array'],
            'labels.*' => ['string'],

            // Members that disagree pick neither.
            /** @var list<int>|array<string, int>|null */
            'totals' => ['nullable', 'array'],
            'totals.*' => ['integer'],

            // No rule of its own: nothing says it may be a map.
            'tags.*' => ['string'],
        ];
    }
}
