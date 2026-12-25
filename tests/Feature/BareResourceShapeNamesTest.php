<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Enums\PostTag;
use App\Http\Resources\UserResource;
use App\Models\LegacyModel;
use App\Models\User;
use Pentacore\Typefinder\Extractors\ResourceExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Tests\Fixtures\Resources\BareNames\BareExtendResource;
use Tests\Fixtures\Resources\BareNames\BareShapeResource;
use Tests\TestCase;

/**
 * Issue #297: a bare model, enum or resource name in a
 * `#[TypefinderResource]` shape string is imported like a class-string.
 */
final class BareResourceShapeNamesTest extends TestCase
{
    /** @var list<string> */
    private array $warnings = [];

    public function test_bare_names_in_a_shape_are_imported(): void
    {
        $output = $this->render(BareShapeResource::class);

        $this->assertStringContainsString("import type { PostStatus, PostTag } from '../enums';", $output);
        $this->assertStringContainsString("import type { User } from '../models';", $output);
        $this->assertStringContainsString("import type { UserResource } from './UserResource';", $output);
        $this->assertStringContainsString("  status: PostStatus | null;\n  history: PostStatus[];\n  label: PostTag;\n", $output);
        $this->assertStringContainsString("  authors: Record<string, User>;\n  author: UserResource;\n", $output);
    }

    public function test_a_resource_that_names_itself_is_not_imported(): void
    {
        $output = $this->render(BareShapeResource::class);

        $this->assertStringContainsString("  parent: BareShapeResource | null;\n", $output);
        $this->assertStringNotContainsString("from './BareShapeResource'", $output);
    }

    public function test_quoted_text_object_keys_and_other_names_are_kept(): void
    {
        $output = $this->render(BareShapeResource::class);

        $this->assertStringContainsString("  literal: 'PostStatus';\n", $output);
        $this->assertStringContainsString("  nested: { PostStatus: string; User?: number };\n", $output);
        $this->assertStringContainsString("  price: Money;\n", $output);
        $this->assertStringContainsString("  version: 1;\n", $output);
    }

    public function test_a_bare_name_with_no_generated_type_is_unknown_with_a_warning(): void
    {
        $output = $this->render(BareShapeResource::class);

        $this->assertStringContainsString("  legacy: unknown;\n", $output);
        $this->assertCount(1, $this->warnings);
        $this->assertStringContainsString(LegacyModel::class.', which gets no generated type', $this->warnings[0]);
    }

    public function test_bare_names_in_extend_are_imported(): void
    {
        $output = $this->render(BareExtendResource::class);

        $this->assertStringContainsString("import type { PostStatus } from '../enums';", $output);
        $this->assertStringContainsString('User & { status: PostStatus | null }', $output);
    }

    /**
     * @param  class-string  $resource
     */
    private function render(string $resource): string
    {
        $extraction = new ResourceExtractor(
            modelClasses: [User::class],
            enumClasses: [PostStatus::class, PostTag::class],
            resourceClasses: [UserResource::class, $resource],
        )->extract($resource);

        $typeScriptRenderer = new TypeScriptRenderer;
        $typeScriptRenderer->onWarn(function (string $message): void {
            $this->warnings[] = $message;
        });

        $entry = static fn (string $class): array => ['name' => class_basename($class), 'fqcn' => $class];

        return $typeScriptRenderer->renderResource(
            $extraction,
            [$entry(User::class)],
            [$entry(PostStatus::class), $entry(PostTag::class)],
            [$entry(UserResource::class), $entry($resource)],
        );
    }
}
