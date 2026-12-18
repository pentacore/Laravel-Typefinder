<?php

declare(strict_types=1);

namespace Tests\Fixtures\RuleTypeRequests;

use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Branches on request state in a rule's arguments that do change the type:
 * the values of `in`, the cases an enum rule keeps, the keys a merge adds.
 */
final class RuleNarrowingBranchRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'size' => ['required', Rule::in($this->has('big') ? ['l', 'xl'] : ['s', 'm'])],
            'status' => ['required', Rule::enum(PostStatus::class)->only($this->user() ? [PostStatus::Draft] : [PostStatus::Published])],
        ], $this->isMethod('PATCH') ? ['note' => ['sometimes', 'string']] : []);
    }
}
