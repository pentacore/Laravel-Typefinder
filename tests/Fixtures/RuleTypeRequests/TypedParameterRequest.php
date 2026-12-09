<?php

declare(strict_types=1);

namespace Tests\Fixtures\RuleTypeRequests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Issue #258: `rules()` passes a value read from the user or the route to a
 * typed parameter, as the Laravel starter kits' `ProfileUpdateRequest` does.
 */
final class TypedParameterRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return $this->rulesFor($this->user()->id, $this->route('post')->id);
    }

    /**
     * @return array<string, list<string>>
     */
    private function rulesFor(?int $userId, ?int $postId): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$userId],
            'title' => ['required', 'string', 'unique:posts,title,'.$postId],
        ];
    }
}
