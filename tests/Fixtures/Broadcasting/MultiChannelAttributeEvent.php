<?php

declare(strict_types=1);

namespace Tests\Fixtures\Broadcasting;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Pentacore\Typefinder\Attributes\TypefinderBroadcast;
use RuntimeException;

/** Every channel declared on the attribute (#251). */
#[TypefinderBroadcast(
    channels: ['admin.attempts' => 'private', 'admin.attempts.{attempt}' => 'private', 'lobby' => 'presence'],
)]
class MultiChannelAttributeEvent implements ShouldBroadcast
{
    public function broadcastOn(): Channel
    {
        throw new RuntimeException('broadcastOn cannot be evaluated statically');
    }
}
