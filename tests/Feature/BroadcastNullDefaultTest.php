<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** An event property that is null until the constructor sets it (#352). */
final class BroadcastNullDefaultTest extends ScratchAppTestCase
{
    /** @return array{string, string} the generated types and the warnings */
    private function event(string $members): array
    {
        $this->write('Events/OrderEvent', "use Illuminate\\Broadcasting\\{Channel, PrivateChannel};\nclass __CLASS implements \\Illuminate\\Contracts\\Broadcasting\\ShouldBroadcast\n{\n{$members}\n}");

        $warnings = app(Generator::class)->generateFull()->warnings;

        return [$this->generated('broadcasting'), implode("\n", $warnings)];
    }

    public function test_it_is_a_placeholder_in_a_channel(): void
    {
        [$types] = $this->event('public $orderId; public ?int $teamId = null; public function broadcastOn() { return [new PrivateChannel("orders.".$this->orderId), new PrivateChannel("teams.{$this->teamId}")]; } public function broadcastAs(): string { return "saved.".$this->orderId; } public function broadcastWith(): array { return []; }');

        $this->assertStringContainsString("  'orders.{orderId}': { ", $types);
        $this->assertStringContainsString("  'teams.{teamId}': { ", $types);
        $this->assertStringContainsString("  'saved.{orderId}': ", $types);
        $this->assertStringNotContainsString("'orders.'", $types);
    }

    public function test_a_channel_used_when_it_is_null_is_kept(): void
    {
        [$types] = $this->event('public ?int $teamId = null; public function broadcastOn() { return $this->teamId === null ? new Channel("everyone") : new PrivateChannel("teams.".$this->teamId); }');

        $this->assertStringContainsString("  'everyone': { ", $types);
        $this->assertStringContainsString("  'teams.{teamId}': { ", $types);
    }

    public function test_its_value_in_the_payload_has_its_declared_type(): void
    {
        [$types, $warnings] = $this->event('public ?string $note = null; protected ?\DateTimeImmutable $at = null; public $orderId; public function broadcastOn() { return new Channel("orders"); } public function broadcastWith(): array { return ["note" => $this->note, "at" => $this->at, "nothing" => null, "id" => $this->orderId, "called" => $this->note?->foo(), "n" => 1]; }');

        $this->assertStringContainsString('{ note: string | null; at: string | null; nothing: null; id: unknown; called: unknown; n: number }', $types);
        $this->assertStringContainsString('payload key "id" is typed unknown', $warnings);
        $this->assertStringContainsString('payload key "called" is typed unknown', $warnings);
        $this->assertStringNotContainsString('"note"', $warnings);
    }
}
