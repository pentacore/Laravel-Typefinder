<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** A resource or a value of a relation that is loaded and empty is null (#337). */
final class NullableNestedResourceTest extends ScratchAppTestCase
{
    private function resource(string $doc): string
    {
        $this->write('Models/Writer', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "users"; }');
        $this->write('Models/Post', <<<'PHP'
            class __CLASS extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'posts';

                public function author(): \Illuminate\Database\Eloquent\Relations\BelongsTo
                {
                    return $this->belongsTo(Writer::class);
                }

                public function leadEditor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
                {
                    return $this->belongsTo(Writer::class);
                }

                public function writers(): \Illuminate\Database\Eloquent\Relations\HasMany
                {
                    return $this->hasMany(Writer::class);
                }
            }
            PHP);
        $this->write('Resources/WriterResource', 'class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray($r): array { return ["id" => 1]; } }');
        $this->write('Resources/ArticleResource', $doc.<<<'PHP'

            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource
            {
                public function toArray($request): array
                {
                    return [
                        'author' => new WriterResource($this->whenLoaded('author')),
                        'made' => WriterResource::make($this->whenLoaded('author')),
                        'direct' => new WriterResource($this->author),
                        'editor' => new WriterResource($this->leadEditor),
                        'value' => new WriterResource($this->owner()),
                        'name' => $this->whenLoaded('author', fn () => 'x'),
                        'total' => $this->whenLoaded('writers', fn () => 5),
                        'writers' => WriterResource::collection($this->whenLoaded('writers')),
                        'list' => $this->whenLoaded('writers', fn () => WriterResource::collection($this->writers)),
                    ];
                }
            }
            PHP);

        app(Generator::class)->generateFull();

        return $this->generated('resources/ArticleResource');
    }

    /** The `@mixin` model tells a relation to one model from one to many. */
    public function test_with_a_mixin_model(): void
    {
        $this->assertStringContainsString(<<<'TS'
            export type ArticleResource = {
              author?: WriterResource | null;
              made?: WriterResource | null;
              direct: WriterResource | null;
              editor: WriterResource | null;
              value: WriterResource;
              name?: string | null;
              total?: number;
              writers?: WriterResource[];
              list?: WriterResource[];
            };
            TS, $this->resource('/** @mixin \\'.$this->namespace.'\\Models\\Post */'));
    }

    public function test_without_a_mixin_model(): void
    {
        $this->assertStringContainsString(<<<'TS'
            export type ArticleResource = {
              author?: WriterResource | null;
              made?: WriterResource | null;
              direct: WriterResource;
              editor: WriterResource;
              value: WriterResource;
              name?: string | null;
              total?: number | null;
              writers?: WriterResource[];
              list?: WriterResource[];
            };
            TS, $this->resource(''));
    }
}
