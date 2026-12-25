<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** A collection with the `toArray()` that `make:resource --collection` writes (#339). */
final class StubCollectionTest extends ScratchAppTestCase
{
    private function collection(string $body): string
    {
        $this->write('Resources/WriterResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/BaseCollection', 'abstract class __CLASS extends \Illuminate\Http\Resources\Json\ResourceCollection { public function toArray(\Illuminate\Http\Request $request): array { return parent::toArray($request); } }');
        $this->write('Resources/WriterCollection', $body);

        app(Generator::class)->generateFull();

        return $this->tree()['resources/WriterCollection.d.ts'] ?? '';
    }

    public function test_it_is_a_list_of_the_resource_it_collects(): void
    {
        $this->assertStringContainsString(
            'export type WriterCollection = WriterResource[];',
            $this->collection(<<<'PHP'
                class __CLASS extends \Illuminate\Http\Resources\Json\ResourceCollection
                {
                    /**
                     * Transform the resource collection into an array.
                     *
                     * @return array<int|string, mixed>
                     */
                    public function toArray(\Illuminate\Http\Request $request): array
                    {
                        return parent::toArray($request);
                    }
                }
                PHP),
        );
    }

    public function test_so_is_one_that_inherits_it(): void
    {
        $this->assertStringContainsString(
            'export type WriterCollection = WriterResource[];',
            $this->collection('class __CLASS extends BaseCollection {}'),
        );
    }

    public function test_another_body_is_not(): void
    {
        $this->assertStringNotContainsString(
            'WriterResource[]',
            $this->collection('class __CLASS extends \Illuminate\Http\Resources\Json\ResourceCollection { public function toArray(\Illuminate\Http\Request $request): array { return array_reverse(parent::toArray($request)); } }'),
        );
    }
}
