<?php

declare(strict_types=1);

namespace Tests\Fixtures\Broadcasting;

use App\Models\Post;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/** A model constructor property in channel names (#251). */
class ModelChannelEvent implements ShouldBroadcast
{
    public function __construct(public Post $post) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('posts'),
            new PrivateChannel('posts.'.$this->post->id),
            new PrivateChannel('posts.key.'.$this->post->getKey()),
        ];
    }
}
