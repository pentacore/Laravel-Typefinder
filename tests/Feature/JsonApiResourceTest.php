<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** The type of a `JsonApiResource` (#334). */
final class JsonApiResourceTest extends ScratchAppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(JsonApiResource::class)) {
            $this->markTestSkipped('This Laravel has no JSON:API resources.');
        }

        $this->write('Models/Post', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "posts"; }');
    }

    /** Its response is a JSON:API document, not the model's columns. */
    public function test_it_is_not_typed_as_the_model_it_is_named_after(): void
    {
        $this->write('Resources/PostResource', 'class __CLASS extends \Illuminate\Http\Resources\JsonApi\JsonApiResource { public $attributes = ["title"]; }');

        $warnings = implode("\n", app(Generator::class)->generateFull()->warnings);

        $this->assertArrayNotHasKey('resources/PostResource.d.ts', $this->tree());
        $this->assertStringContainsString('JSON:API', $warnings);
        $this->assertStringContainsString('PostResource', $warnings);
    }

    public function test_a_declared_shape_is_its_type(): void
    {
        $this->write('Resources/PostResource', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderResource(shape: ['id' => 'string', 'type' => "'posts'"])]
            class __CLASS extends \Illuminate\Http\Resources\JsonApi\JsonApiResource {}
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString("  id: string;\n  type: 'posts';", $this->generated('resources/PostResource'));
    }
}
