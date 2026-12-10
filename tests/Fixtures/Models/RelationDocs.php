<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;
use Pentacore\Typefinder\Resolvers\RelationDocType;

/** `@return` tags {@see RelationDocType} reads, or declines (#264). */
abstract class RelationDocs extends Model
{
    /** @return BelongsTo<User, $this> */
    abstract public function imported(): BelongsTo;

    /** @phpstan-return HasMany<Tag, $this> */
    abstract public function qualified(): HasMany;

    abstract public function undocumented(): HasMany;

    abstract public function notGeneric(): HasMany;

    /** @return MorphTo<Model, $this> */
    abstract public function subject(): MorphTo;

    /** @return MorphToMany<Tag, $this> */
    abstract public function pivot(): MorphToMany;

    /** @return BelongsTo<\stdClass, $this> */
    abstract public function notAModel(): BelongsTo;

    /** @return Collection<int, Tag> */
    abstract public function notARelation(): HasMany;
}
