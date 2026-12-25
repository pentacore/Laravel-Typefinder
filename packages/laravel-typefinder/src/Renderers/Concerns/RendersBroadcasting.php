<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Renderers\Concerns;

use Pentacore\Typefinder\Renderers\TypeScriptRenderer;

/**
 * Broadcasting type rendering — emits the four maps
 * (`BroadcastPublicChannels`, `BroadcastPrivateChannels`,
 * `BroadcastPresenceChannels`, `BroadcastEvents`) grouped by channel
 * visibility with per-channel event payload records.
 *
 * Mixed into {@see TypeScriptRenderer};
 * relies on the host class's `resolveClassString` for payload
 * class-string resolution and `FILE_HEADER`.
 */
trait RendersBroadcasting
{
    /**
     * Render the consolidated broadcasting.d.ts content.
     *
     * @param  list<array{event_class: string, broadcast_name: string, channels: list<array{type: string, name: string}>, payload: array<string, string>}>  $events
     * @param  list<array>  $allModels
     * @param  list<array>  $allEnums
     */
    public function renderBroadcasting(array $events, array $allModels, array $allEnums, array $allResources = []): string
    {
        return $this->withoutNameClashes(fn (): string => $this->renderBroadcastTypes($events, $allModels, $allEnums, $allResources));
    }

    /**
     * @param  list<array{event_class: string, broadcast_name: string, channels: list<array{type: string, name: string}>, payload: array<string, string>}>  $events
     * @param  list<array>  $allModels
     * @param  list<array>  $allEnums
     * @param  list<array>  $allResources
     */
    private function renderBroadcastTypes(array $events, array $allModels, array $allEnums, array $allResources): string
    {
        $imports = [];

        $byType = ['public' => [], 'private' => [], 'encrypted' => [], 'presence' => []];
        $flatEvents = [];

        usort($events, fn (array $a, array $b): int => strcmp((string) $a['broadcast_name'], (string) $b['broadcast_name']));

        foreach ($events as $event) {
            $payloadStr = $this->renderPayloadRecord($event['payload'], $allModels, $allEnums, $allResources, $imports);
            $eventKey = self::stringLiteral((string) $event['broadcast_name']);
            $flatEvents[] = sprintf('  %s: %s;', $eventKey, $payloadStr);

            foreach ($event['channels'] as $channel) {
                $byType[$channel['type']][$channel['name']][] = sprintf('%s: %s', $eventKey, $payloadStr);
            }
        }

        $sections = [];
        $sections[] = $this->renderChannelMap('BroadcastPublicChannels', $byType['public']);
        $sections[] = $this->renderChannelMap('BroadcastPrivateChannels', $byType['private']);
        // Only there when an event uses one: Echo joins these with `encryptedPrivate()`.
        if ($byType['encrypted'] !== []) {
            $sections[] = $this->renderChannelMap('BroadcastEncryptedPrivateChannels', $byType['encrypted']);
        }

        $sections[] = $this->renderChannelMap('BroadcastPresenceChannels', $byType['presence']);
        $sections[] = "export type BroadcastEvents = {\n".implode("\n", $flatEvents)."\n};\n";

        $output = self::FILE_HEADER."\n".self::importBlock($imports);

        return $output.implode("\n", $sections);
    }

    /**
     * @param  array<string, list<string>>  $entries
     */
    protected function renderChannelMap(string $typeName, array $entries): string
    {
        if ($entries === []) {
            return "export type {$typeName} = Record<string, never>;\n";
        }

        ksort($entries, SORT_STRING);

        $lines = [];
        foreach ($entries as $channelName => $eventBodies) {
            $lines[] = sprintf('  %s: { ', self::stringLiteral((string) $channelName)).implode('; ', $eventBodies).' };';
        }

        return "export type {$typeName} = {\n".implode("\n", $lines)."\n};\n";
    }

    /**
     * @param  array<string, string>  $payload
     * @param  list<array>  $allModels
     * @param  list<array>  $allEnums
     * @param  list<string>  $imports
     */
    protected function renderPayloadRecord(array $payload, array $allModels, array $allEnums, array $allResources, array &$imports): string
    {
        if ($payload === []) {
            return 'Record<string, never>';
        }

        $parts = [];
        foreach ($payload as $name => $type) {
            $resolved = $this->resolveClassString((string) $type, '', $allModels, $allEnums, $allResources, $imports);
            $parts[] = sprintf('%s: %s', self::memberKey((string) $name), $resolved);
        }

        return '{ '.implode('; ', $parts).' }';
    }
}
