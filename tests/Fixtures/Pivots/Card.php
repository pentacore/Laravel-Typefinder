<?php

declare(strict_types=1);

namespace Tests\Fixtures\Pivots;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Reads pivot columns its inverse, Board::cards(), does not (#269). */
final class Card extends Model
{
    protected $table = 'cards';

    public function boards(): BelongsToMany
    {
        return $this->belongsToMany(Board::class, 'board_card')
            ->withPivot(['position', 'pinned'])
            ->as('placement');
    }
}
