<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\HasDatabaseNotifications;

/** Relations without a return type, that throw, or that are hidden (#143, #149, #264). */
class RelationEdgeCases extends Model
{
    // Untyped relation methods in vendor code are not probed.
    use HasDatabaseNotifications;

    protected $table = 'tags';

    protected $hidden = ['secretOwner'];

    /** @phpstan-ignore missingType.return */
    public function untyped()
    {
        return $this->hasMany(Tag::class);
    }

    public function broken(): HasMany
    {
        return $this->hasMany((string) config('typefinder.no_such_model_class'));
    }

    /**
     * Throws on a blank model, like Passport's Token::user(); typed from the doc.
     *
     * @return BelongsTo<User, $this>
     */
    public function declaredOwner(): BelongsTo
    {
        return $this->belongsTo((string) config('typefinder.no_such_model_class'));
    }

    /** @return HasMany<\Illuminate\Foundation\Auth\User, $this> */
    public function declaredBase(): HasMany
    {
        return $this->hasMany((string) config('typefinder.no_such_model_class'));
    }

    /**
     * A pivot comes from the relation object, not the doc: still reported.
     *
     * @return BelongsToMany<Tag, $this>
     */
    public function declaredTags(): BelongsToMany
    {
        return $this->belongsToMany((string) config('typefinder.no_such_model_class'));
    }

    public function secretOwner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** An intersection type is never a relation. */
    public function both(): \Countable&\IteratorAggregate
    {
        throw new \LogicException('must not be called');
    }

    /** Untyped, but not a relation: never called. */
    public function shout(): never
    {
        throw new \LogicException('must not be called');
    }
}
