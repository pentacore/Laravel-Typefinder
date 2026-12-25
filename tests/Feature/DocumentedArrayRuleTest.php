<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use Pentacore\Typefinder\Extractors\RequestExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Support\GeneratedClasses;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\DocumentedArrayRequests\DocumentedArrayRequest;
use Tests\TestCase;

/**
 * Issue #290: the `@var` PHPDoc of an `array` rule with no rules below it
 * types the field.
 */
final class DocumentedArrayRuleTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function fields(): iterable
    {
        yield 'nested map' => ['values?: Record<string, Record<string, string>>;'];
        yield 'null in the @var and nullable' => ['counts: Record<string, number> | null;'];
        yield 'null in the @var only' => ['notNull: number[];'];
        yield 'array shape' => ['range: { from: string; to?: string };'];
        yield 'alias' => ['cells: Record<string, { x: number; label?: string }>;'];
        yield 'V[] is a list or a map' => ['either: string[] | Record<string, string>;'];
        yield 'array<V> with the list rule is a list' => ['listed: string[];'];
        yield 'union of array types' => ['both: number[] | Record<string, number>;'];
        yield 'confirmed key' => ['flags: Record<string, boolean>;'];
        yield 'confirmation copy' => ['flags_confirmation: Record<string, boolean>;'];
        yield 'nested key' => ['child: Record<string, number>;'];
        yield 'wildcard key' => ['items: Record<string, number>[];'];
        yield 'bare array says nothing' => ['plain: unknown[] | Record<string, unknown>;'];
        yield 'a type that is no array is ignored' => ['wrong: unknown[] | Record<string, unknown>;'];
        yield 'another rule wins' => ['text: string;'];
        yield 'array:keys wins' => ['keyed: { a?: unknown; b?: unknown };'];
        yield 'class imported in the trait' => ['statuses: PostStatus[];'];
        yield 'the enum is imported' => ["import type { PostStatus } from '../enums';"];
        yield 'an inexpressible part' => ['callbacks: Record<string, unknown>;'];
    }

    #[DataProvider('fields')]
    public function test_the_var_types_a_bare_array_rule(string $expected): void
    {
        $output = new TypeScriptRenderer()->renderRequest(
            $this->extractor()->extract(DocumentedArrayRequest::class),
            [['name' => 'PostStatus', 'fqcn' => PostStatus::class]],
        );

        $this->assertStringContainsString($expected, $output);
    }

    public function test_only_the_inexpressible_type_warns(): void
    {
        $this->assertSame(
            ['DocumentedArrayRequest: @var PHPDoc: "callbacks" has unsupported type callable — emitted as unknown'],
            $this->extractor()->extract(DocumentedArrayRequest::class)['warnings'] ?? [],
        );
    }

    private function extractor(): RequestExtractor
    {
        return new RequestExtractor(new GeneratedClasses([], [PostStatus::class], []));
    }
}
