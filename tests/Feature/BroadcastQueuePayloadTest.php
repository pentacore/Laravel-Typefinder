<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** `$broadcastQueue` is not in the payload Laravel sends (#353). */
final class BroadcastQueuePayloadTest extends ScratchAppTestCase
{
    /** @return array{string, string} the generated types and the warnings */
    private function event(string $members): array
    {
        $this->write('Events/OrderEvent', "use Illuminate\\Broadcasting\\{Channel, PrivateChannel};\nclass __CLASS implements \\Illuminate\\Contracts\\Broadcasting\\ShouldBroadcast\n{\n{$members}\n}");

        $warnings = app(Generator::class)->generateFull()->warnings;

        return [$this->generated('broadcasting'), implode("\n", $warnings)];
    }

    public function test_it_is_left_out(): void
    {
        [$types] = $this->event('public string $broadcastQueue = "hi"; public string $msg; public function broadcastOn() { return new Channel("orders"); }');

        $this->assertStringContainsString("  'OrderEvent': { msg: string };", $types);
    }
}
