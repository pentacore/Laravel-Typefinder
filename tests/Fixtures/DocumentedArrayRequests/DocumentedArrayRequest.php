<?php

declare(strict_types=1);

namespace Tests\Fixtures\DocumentedArrayRequests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * `array` rules whose items only the `@var` PHPDoc describes (#290).
 *
 * @phpstan-type Cell array{x: int, label?: string}
 * @phpstan-type Cells array<string, Cell>
 */
class DocumentedArrayRequest extends FormRequest
{
    use SharedArrayRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /**
             * @var array<string, array<string, string>>
             */
            'values' => ['sometimes', 'array'],

            /** @var array<string, int>|null */
            'counts' => ['present', 'nullable', 'array'],

            /** @var ?list<int> */
            'notNull' => ['required', 'array'],

            /** @var array{from: string, to?: string} */
            'range' => ['required', 'array'],

            /** @var Cells */
            'cells' => ['required', 'array'],

            /** @var string[] */
            'either' => ['required', 'array'],

            /** @var array<string> */
            'listed' => ['required', 'list'],

            /** @var list<int>|array<string, int> */
            'both' => ['required', 'array'],

            /** @var array<string, bool> */
            'flags' => ['required', 'array', 'confirmed'],

            'parent' => ['required', 'array'],
            /** @var array<string, int> */
            'parent.child' => ['required', 'array'],

            'items' => ['required', 'list'],
            /** @var array<string, float> */
            'items.*' => ['array'],

            /** @var array */
            'plain' => ['required', 'array'],

            /** @var string */
            'wrong' => ['required', 'array'],

            /** @var array<string, int> */
            'text' => ['required', 'string'],

            /** @var array<string, int> */
            'keyed' => ['required', 'array:a,b'],

            /** @var array<string, callable> */
            'callbacks' => ['required', 'array'],

            ...$this->sharedRules(),
        ];
    }
}
