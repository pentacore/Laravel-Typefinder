<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostTag;
use App\Http\Resources\UserResource;
use App\Models\User;
use Pentacore\Typefinder\Extractors\BroadcastExtractor;
use Pentacore\Typefinder\Extractors\ModelExtractor;
use Pentacore\Typefinder\Extractors\RequestExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Resolvers\CastTypeResolver;
use Pentacore\Typefinder\Resolvers\ColumnTypeResolver;
use Pentacore\Typefinder\Support\GeneratedClasses;
use Tests\Fixtures\BareNames\BareOverrideModel;
use Tests\Fixtures\BareNames\BareOverrideRequest;
use Tests\Fixtures\BareNames\BarePayloadEvent;
use Tests\Fixtures\BareNames\File;
use Tests\TestCase;

/**
 * Issue #299: a bare model, enum or resource name in a
 * `#[TypefinderOverrides]` or `#[TypefinderBroadcast]` type string is
 * imported like a class-string.
 */
final class BareAttributeNamesTest extends TestCase
{
    private const array ENUMS = [
        ['name' => 'PostStatus', 'fqcn' => PostStatus::class],
        ['name' => 'PostTag', 'fqcn' => PostTag::class],
    ];

    private const array MODELS = [['name' => 'User', 'fqcn' => User::class]];

    private const array RESOURCES = [['name' => 'UserResource', 'fqcn' => UserResource::class]];

    public function test_model_overrides_import_bare_names(): void
    {
        $model = new ModelExtractor(new ColumnTypeResolver, new CastTypeResolver, classes: $this->classes())
            ->extract(BareOverrideModel::class);
        $output = new TypeScriptRenderer()->renderModelFile($model, self::ENUMS, [$model, ...self::MODELS], true, []);

        $this->assertStringContainsString("import type { PostStatus } from '../enums';", $output);
        $this->assertStringContainsString("import type { User } from './User';", $output);
        $this->assertStringNotContainsString("from './BareOverrideModel'", $output);
        $this->assertStringContainsString("  name: PostStatus | null;\n", $output);
        $this->assertStringContainsString("  owner: User;\n", $output);
        $this->assertStringContainsString("  parent: BareOverrideModel | null;\n", $output);
        $this->assertStringContainsString("  version: 1;\n", $output);
    }

    public function test_request_overrides_import_bare_names_and_keep_the_browser_file(): void
    {
        $request = new RequestExtractor($this->classes())->extract(BareOverrideRequest::class);
        $output = new TypeScriptRenderer()->renderRequest($request, self::ENUMS);

        $this->assertStringContainsString("import type { PostStatus, PostTag } from '../enums';", $output);
        $this->assertStringContainsString('status: PostStatus | null;', $output);
        $this->assertStringContainsString('tags: PostTag[];', $output);
        $this->assertStringContainsString('avatar: File | null;', $output);
        $this->assertStringNotContainsString("from '../models'", $output);
    }

    public function test_broadcast_payloads_import_bare_names(): void
    {
        $event = new BroadcastExtractor(classes: $this->classes())->extract(BarePayloadEvent::class);
        $output = new TypeScriptRenderer()->renderBroadcasting([$event], self::MODELS, self::ENUMS, self::RESOURCES);

        $this->assertStringContainsString("import type { PostStatus } from './enums';", $output);
        $this->assertStringContainsString("import type { UserResource } from './resources';", $output);
        $this->assertStringContainsString('{ status: PostStatus | null; user: UserResource; version: 1 }', $output);
    }

    private function classes(): GeneratedClasses
    {
        return new GeneratedClasses(
            [User::class, File::class, BareOverrideModel::class],
            [PostStatus::class, PostTag::class],
            [UserResource::class],
        );
    }
}
