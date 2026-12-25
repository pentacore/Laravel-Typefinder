<?php

declare(strict_types=1);

namespace Tests\Fixtures\DanglingRequests;

use App\Models\LegacyModel;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Pentacore\Typefinder\Attributes\TypefinderOverrides;

/** References a `#[TypefinderIgnore]`d model (#300). */
#[TypefinderOverrides(['legacy' => LegacyModel::class.' | null', 'user' => User::class])]
class LegacyOverrideRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
