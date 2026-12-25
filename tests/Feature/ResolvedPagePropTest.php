<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Resources\PostResource;
use App\Http\Resources\UserResource;
use App\Models\Post;
use App\Models\User;
use Pentacore\Typefinder\Analysis\PageMerger;
use Pentacore\Typefinder\Extractors\ControllerExtractor;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Support\GeneratedClasses;
use RuntimeException;
use Tests\Fixtures\Controllers\ResolvedPropController;
use Tests\TestCase;

/**
 * A page prop the action passes as a resource's `->resolve()` array reaches
 * the page with no wrapper, so it is typed as the resource itself (#287).
 */
final class ResolvedPagePropTest extends TestCase
{
    /** @var array<string, array{component: string, props: array<string, string>, optional: list<string>, resolved: list<string>, source: string}> */
    private array $pages = [];

    protected function setUp(): void
    {
        parent::setUp();

        $extractor = new ControllerExtractor(new GeneratedClasses([User::class, Post::class], [], [UserResource::class, PostResource::class]));

        foreach ($extractor->extract(ResolvedPropController::class) as $page) {
            $this->pages[$page['component']] = $page;
        }
    }

    public function test_props_passed_as_resolve_arrays_are_found(): void
    {
        $this->assertSame(['post', 'editor', 'pick', 'later', 'closure'], $this->pages['Resolved/Show']['resolved']);
    }

    public function test_a_prop_not_resolved_in_every_render_is_not_resolved(): void
    {
        $this->assertSame([], $this->pages['Resolved/Mixed']['resolved']);
    }

    public function test_resolved_props_are_not_wrapped(): void
    {
        $output = $this->render([$this->pages['Resolved/Show']]);

        $this->assertStringContainsString(
            "'Resolved/Show': { post: PostResource; editor: UserResource|null; pick: PostResource|null; later?: PostResource; closure?: PostResource; wrapped: WrappedResource<PostResource>; notResolved: WrappedResource<PostResource>|null };",
            $output,
        );
    }

    public function test_a_prop_resolved_in_a_helper_is_declared_with_resolved(): void
    {
        $page = $this->pages['Resolved/Helper'];

        $this->assertSame(['post'], $page['resolved']);
        $this->assertStringContainsString(
            "'Resolved/Helper': { post: PostResource; editor?: WrappedResource<UserResource>|null };",
            $this->render([$page]),
        );
    }

    public function test_merged_actions_keep_a_prop_they_all_resolve_unwrapped(): void
    {
        $show = $this->pages['Resolved/Show'];
        $other = ['component' => 'Resolved/Show', 'props' => ['post' => $show['props']['post']], 'optional' => [], 'resolved' => ['post'], 'source' => 'Other::show'];

        $output = $this->render(PageMerger::merge([$show, $other]));

        $this->assertStringContainsString("'Resolved/Show': { post: PostResource;", $output);
    }

    public function test_merged_actions_that_resolve_a_prop_in_only_one_conflict(): void
    {
        $show = $this->pages['Resolved/Show'];
        $other = ['component' => 'Resolved/Show', 'props' => ['post' => $show['props']['post']], 'optional' => [], 'resolved' => [], 'source' => 'Other::show'];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Resolved/Show.post');

        PageMerger::merge([$show, $other]);
    }

    /**
     * @param  list<array>  $pages
     */
    private function render(array $pages): string
    {
        return new TypeScriptRenderer()->renderPages(
            $pages,
            [['name' => 'User', 'fqcn' => User::class], ['name' => 'Post', 'fqcn' => Post::class]],
            [],
            [['name' => 'UserResource', 'fqcn' => UserResource::class], ['name' => 'PostResource', 'fqcn' => PostResource::class]],
            ['kind' => 'object', 'fields' => [], 'open' => false],
        );
    }
}
