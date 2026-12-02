<?php

declare(strict_types=1);

namespace Tests\Fixtures\Broadcasting;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Pentacore\Typefinder\Attributes\TypefinderBroadcast;

/** A channel type the attribute does not know. */
#[TypefinderBroadcast(channels: ['audit' => 'secret'])]
class InvalidChannelTypeEvent implements ShouldBroadcast
{
    public function broadcastOn(): Channel
    {
        return new Channel('audit');
    }
}
