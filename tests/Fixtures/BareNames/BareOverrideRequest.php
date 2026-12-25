<?php

declare(strict_types=1);

namespace Tests\Fixtures\BareNames;

use Illuminate\Foundation\Http\FormRequest;
use Pentacore\Typefinder\Attributes\TypefinderOverrides;

/** `File` is the browser's, though a model in this namespace has that name. */
#[TypefinderOverrides([
    'status' => 'PostStatus | null',
    'meta.tags' => 'PostTag[]',
    'avatar' => 'File | null',
])]
class BareOverrideRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['status' => ['required']];
    }
}
