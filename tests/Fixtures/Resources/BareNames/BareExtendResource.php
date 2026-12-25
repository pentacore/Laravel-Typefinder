<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resources\BareNames;

use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;
use Pentacore\Typefinder\Attributes\TypefinderResource;

#[TypefinderResource(model: User::class, extend: ['status' => 'PostStatus | null'])]
class BareExtendResource extends JsonResource {}
