<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** `extend` on a key the model type has (#335). */
final class ResourceExtendColumnTest extends ScratchAppTestCase
{
    public function test_it_replaces_the_key(): void
    {
        $this->write('Models/Post', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "posts"; }');
        $this->write('Resources/PostResource', str_replace('__NS', $this->namespace, <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderResource(model: \__NS\Models\Post::class, omit: ['created_at'], extend: ['id' => 'string', 'title?' => 'number', 'extra' => 'boolean'])]
            class __CLASS extends \Illuminate\Http\Resources\Json\JsonResource {}
            PHP));

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(
            "Omit<Post, 'created_at' | 'id' | 'title'> & { id: string; title?: number; extra: boolean };",
            $this->generated('resources/PostResource'),
        );
    }
}
