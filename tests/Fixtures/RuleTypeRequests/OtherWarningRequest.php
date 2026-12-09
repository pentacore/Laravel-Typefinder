<?php

declare(strict_types=1);

namespace Tests\Fixtures\RuleTypeRequests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Issue #258: with no user, only reading a property or an offset of null is
 * let through; any other warning still fails `rules()`.
 */
final class OtherWarningRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $names = $this->names();

        return $this->rulesFor($this->user()->id, $names['first']);
    }

    /**
     * @return array<string, string>
     */
    private function names(): array
    {
        return [];
    }

    /**
     * @return array<string, list<string>>
     */
    private function rulesFor(?int $userId, ?string $name): array
    {
        return ['name' => ['required', 'string', 'not_in:'.$name, 'unique:users,name,'.$userId]];
    }
}
