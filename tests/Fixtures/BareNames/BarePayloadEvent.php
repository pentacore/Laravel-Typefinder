<?php

declare(strict_types=1);

namespace Tests\Fixtures\BareNames;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Pentacore\Typefinder\Attributes\TypefinderBroadcast;

#[TypefinderBroadcast(payload: [
    'status' => 'PostStatus | null',
    'user' => 'UserResource',
    'version' => 1,
])]
class BarePayloadEvent implements ShouldBroadcast
{
    public function broadcastOn(): Channel
    {
        return new Channel('bare');
    }
}
