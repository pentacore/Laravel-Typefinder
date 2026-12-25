<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** The type of a key documented as a bare collection, from the call that builds it (#412). */
final class DocumentedResourceListTest extends ScratchAppTestCase
{
    public function test_it_is_the_list_that_the_call_gives(): void
    {
        $this->write('Resources/KeyedResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public $preserveKeys = true; public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/PlainResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/DocResource', <<<'PHP'
            use Illuminate\Http\Resources\Json\AnonymousResourceCollection as Items;

            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                /** @return array{keyed: Items, loaded?: Items, both?: Items, either: Items, nullable: ?Items} */
                public function toArray($request): array
                {
                    return [
                        'keyed' => KeyedResource::collection($this->a),
                        'loaded' => $this->whenLoaded('posts', fn () => PlainResource::collection($this->posts)),
                        'both' => $this->whenLoaded('posts', fn () => KeyedResource::collection($this->posts)),
                        'either' => $this->when($request->x, PlainResource::collection($this->a), 'none'),
                        'nullable' => PlainResource::collection($this->a),
                    ];
                }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type DocResource = {
              keyed: KeyedResource[] | Record<string, KeyedResource>;
              loaded?: PlainResource[];
              both?: KeyedResource[] | Record<string, KeyedResource>;
              either: unknown[];
              nullable: PlainResource[] | null;
            };
            TS, $this->generated('resources/DocResource'));
    }
}
