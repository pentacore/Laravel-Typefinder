<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as AuthUser;
use Pentacore\Typefinder\Extractors\ModelExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Resolvers\CastTypeResolver;
use Pentacore\Typefinder\Resolvers\ColumnTypeResolver;
use Tests\Fixtures\Models\AuthAccount;
use Tests\Fixtures\Models\HiddenFillable;
use Tests\Fixtures\Models\RelationEdgeCases;
use Tests\TestCase;

/** Hidden columns and relations, untyped and failing relations (#143, #149, #192, #264). */
final class ModelVisibilityAndRelationsTest extends TestCase
{
    /** @var list<string> */
    private array $warnings = [];

    public function test_an_untyped_method_that_builds_a_relation_is_typed(): void
    {
        $relations = collect($this->extractor()->extract(RelationEdgeCases::class)['relationships'])->keyBy('name');

        $this->assertSame('many', $relations['untyped']['type']);
        $this->assertSame(Tag::class, $relations['untyped']['related']);
        $this->assertArrayNotHasKey('notifications', $relations->all());
        $this->assertArrayNotHasKey('both', $relations->all());
    }

    public function test_a_relation_that_throws_is_reported(): void
    {
        $relations = collect($this->extractor()->extract(RelationEdgeCases::class)['relationships'])->keyBy('name');

        $this->assertArrayNotHasKey('broken', $relations->all());
        $this->assertArrayNotHasKey('declared_tags', $relations->all());
        $this->assertCount(2, $this->warnings);
        $this->assertStringContainsString(RelationEdgeCases::class.'::broken(): building the relation threw', $this->warnings[0]);
        $this->assertStringContainsString(RelationEdgeCases::class.'::declaredTags(): building the relation threw', $this->warnings[1]);
    }

    public function test_a_relation_that_throws_is_typed_from_its_return_doc(): void
    {
        $relations = collect($this->extractor()->extract(RelationEdgeCases::class)['relationships'])->keyBy('name');

        $this->assertSame('belongsTo', $relations['declared_owner']['type']);
        $this->assertSame(User::class, $relations['declared_owner']['related']);
        $this->assertSame(BelongsTo::class, $relations['declared_owner']['relationType']);
        $this->assertSame('declaredOwner', $relations['declared_owner']['method']);
        $this->assertSame('many', $relations['declared_base']['type']);
        $this->assertSame(AuthUser::class, $relations['declared_base']['related']);
    }

    public function test_a_relation_to_a_base_class_is_typed_as_the_generated_model_that_extends_it(): void
    {
        $extractor = $this->extractor();
        $model = $extractor->extract(RelationEdgeCases::class);
        $allModels = [$model, $extractor->extract(User::class), $extractor->extract(AuthAccount::class)];

        $output = new TypeScriptRenderer()->renderModelFile($model, [], $allModels, false, []);

        $this->assertStringContainsString('declared_owner?: User | null;', $output);
        $this->assertStringContainsString('declared_base?: AuthAccount[];', $output);
        $this->assertStringContainsString("import type { AuthAccount } from './AuthAccount';", $output);
    }

    public function test_a_hidden_relation_is_left_out(): void
    {
        $relations = collect($this->extractor()->extract(RelationEdgeCases::class)['relationships'])->keyBy('name');

        $this->assertArrayNotHasKey('secretOwner', $relations->all());
        $this->assertSame(User::class, $relations['owner']['related']);
    }

    public function test_a_relation_not_in_visible_is_left_out(): void
    {
        $model = new class extends RelationEdgeCases
        {
            protected $hidden = [];

            protected $visible = ['id', 'secretOwner'];
        };

        $relations = array_column($this->extractor()->extract($model::class)['relationships'], 'name');

        $this->assertSame(['secret_owner'], $relations);
    }

    public function test_a_hidden_fillable_column_stays_in_the_write_shapes(): void
    {
        $model = $this->extractor()->extract(HiddenFillable::class);

        $this->assertNotContains('password', array_column($model['columns'], 'name'));
        $this->assertContains('password', array_column($model['assignable_columns'], 'name'));
        $this->assertNotContains('remember_token', array_column($model['assignable_columns'], 'name'));

        $output = new TypeScriptRenderer()->renderModelFile($model, [], [$model], true, []);

        $this->assertMatchesRegularExpression('/export type HiddenFillableCreate = \{\n  name: string;\n  password: string;\n\};/', $output);
        $this->assertStringNotContainsString('remember_token', $output);
    }

    private function extractor(): ModelExtractor
    {
        return new ModelExtractor(new ColumnTypeResolver, new CastTypeResolver, function (string $message): void {
            $this->warnings[] = $message;
        });
    }
}
