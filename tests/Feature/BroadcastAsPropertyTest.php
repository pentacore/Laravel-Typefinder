<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** A `broadcastAs()` that reads a property (#351). */
final class BroadcastAsPropertyTest extends ScratchAppTestCase
{
    /** @return array{string, string} the generated types and the warnings */
    private function event(string $members): array
    {
        $this->write('Events/OrderEvent', "use Illuminate\\Broadcasting\\{Channel, PrivateChannel};\nclass __CLASS implements \\Illuminate\\Contracts\\Broadcasting\\ShouldBroadcast\n{\n{$members}\n}");

        $warnings = app(Generator::class)->generateFull()->warnings;

        return [$this->generated('broadcasting'), implode("\n", $warnings)];
    }

    public function test_the_property_is_a_placeholder(): void
    {
        [$types, $warnings] = $this->event('public function __construct(public string $kind, public int $id) {} public function broadcastOn() { return new Channel("orders"); } public function broadcastAs(): string { return "order.".$this->kind.".".$this->id; }');

        $this->assertStringContainsString("  'order.{kind}.{id}': { kind: string; id: number };", $types);
        $this->assertSame('', $warnings);
    }

    public function test_one_that_cannot_run_is_reported(): void
    {
        [$types, $warnings] = $this->event('public function __construct(public \DateTime $at) {} public function broadcastOn() { return new Channel("orders"); } public function broadcastAs(): string { return "order.".$this->at->format("Y"); }');

        $this->assertStringContainsString("  'OrderEvent': { at: string };", $types);
        $this->assertStringContainsString('OrderEvent: broadcastAs() cannot be evaluated', $warnings);
    }
}
