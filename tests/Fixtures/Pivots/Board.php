<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pivots;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** The inverse of Card::boards(), reading no pivot columns (#269). */
final class Board extends Model
{
    protected $table = 'boards';

    public function cards(): BelongsToMany
    {
        return $this->belongsToMany(Card::class, 'board_card');
    }
}
