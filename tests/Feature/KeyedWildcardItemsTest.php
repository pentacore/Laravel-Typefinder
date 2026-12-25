<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Requests\PutRowRequest;
use Pentacore\Typefinder\Extractors\RequestExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\NumericKeyRequest;
use Tests\TestCase;

/**
 * Issue #259: an `array` rule with `.*` rules accepts a map with string keys
 * as well as a list; a `@var` PHPDoc on the key says which one it is.
 */
final class KeyedWildcardItemsTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool, string}>
     */
    public static function fields(): iterable
    {
        yield '@var array<string, V> is a map' => [
            'values', false, "  values: Record<string, string | null>;\n",
        ];
        yield '@var list<V> is a list' => ['ids', false, "  ids: number[];\n"];
        yield '@var array<int, V> is a list' => ['names', false, "  names?: string[];\n"];
        yield 'array without @var is either' => [
            'cells', false, "  cells: (string | null)[] | Record<string, string | null>;\n",
        ];
        yield '@var array<V> without a key type is either' => [
            'codes', false, "  codes?: string[] | Record<string, string>;\n",
        ];
        yield 'list is a list' => ['positions', false, "  positions: number[];\n"];
        yield 'object items, @var array<string, V>, inline' => [
            'columns', false, "  columns: Record<string, {\n    label: string;\n  }>;\n",
        ];
        yield 'object items, @var array<string, V>, named' => [
            'columns', true, "  columns: Record<string, PutRowRequestColumns>;\n",
        ];
        yield 'object items without @var, inline' => [
            'rows', false, "  rows?: {\n    id: number;\n  }[] | Record<string, {\n    id: number;\n  }>;\n",
        ];
        yield 'object items without @var, named' => [
            'rows', true, "  rows?: PutRowRequestRows[] | Record<string, PutRowRequestRows>;\n",
        ];
        yield '@var array<string, V>|null is a map' => [
            'notes', false, "  notes?: Record<string, string> | null;\n",
        ];
        yield '@var ?array<string, V> is a map' => [
            'hints', false, "  hints?: Record<string, string> | null;\n",
        ];
        yield '@var null|list<V> is a list' => ['scores', false, "  scores?: number[] | null;\n"];
        yield '@var alias of a nullable map is a map' => [
            'labels', false, "  labels?: Record<string, string> | null;\n",
        ];
        yield '@var list<V>|array<string, V>|null is either' => [
            'totals', false, "  totals?: number[] | Record<string, number> | null;\n",
        ];
        yield 'no rule of its own is a list' => ['tags', false, "  tags?: string[];\n"];
    }

    #[DataProvider('fields')]
    public function test_wildcard_items_take_the_declared_container(string $field, bool $extractNested, string $expected): void
    {
        $request = new RequestExtractor()->extract(PutRowRequest::class);
        $output = new TypeScriptRenderer()->renderRequest($request, [], $extractNested);

        $this->assertStringContainsString($expected, $output, $field);
    }

    public function test_a_numeric_rule_key_takes_its_declared_container(): void
    {
        $request = new RequestExtractor()->extract(NumericKeyRequest::class);
        $output = new TypeScriptRenderer()->renderRequest($request, [], false);

        $this->assertStringContainsString('?: Record<string, string> | null;', $output);
    }
}
