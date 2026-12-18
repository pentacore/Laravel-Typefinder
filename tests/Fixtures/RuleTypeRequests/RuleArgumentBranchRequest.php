<?php

declare(strict_types=1);

namespace Tests\Fixtures\RuleTypeRequests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Issue #277: branches on request state that only configure a rule object
 * cannot change the type, so they do not warn.
 */
final class RuleArgumentBranchRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'day' => [
                'required',
                'date',
                Rule::unique('things', 'day')->where('kind', is_string($this->input('kind')) ? $this->input('kind') : null),
            ],
            'kind' => ['required', 'string', Rule::exists('kinds', $this->has('slug') ? 'slug' : 'id')],
            'code' => ['required', 'string', new Unique('codes')->ignore($this->route('code') ?: null)],
        ];
    }
}
