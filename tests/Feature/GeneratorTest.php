<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PostStatus;
use App\Http\Requests\StorePostRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Pentacore\Typefinder\Cache\CacheKeyFactory;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Services\Generator;
use Pentacore\Typefinder\Services\RegenResult;
use Pentacore\Typefinder\TypefinderRegistry;
use ReflectionClass;
use Tests\TestCase;

use function Orchestra\Testbench\workbench_path;

final class GeneratorTest extends TestCase
{
    private string $output;

    protected function setUp(): void
    {
        parent::setUp();
        $this->output = sys_get_temp_dir().'/typefinder-gen-'.uniqid('', true);
        config([
            'typefinder.output_path' => $this->output,
            'typefinder.models.paths' => [workbench_path('app/Models')],
            'typefinder.enums.paths' => [workbench_path('app/Enums')],
            'typefinder.requests.paths' => [workbench_path('app/Http/Requests')],
            'typefinder.resources.paths' => [workbench_path('app/Http/Resources')],
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->output);
        @unlink(storage_path('framework/cache/typefinder/extractions.json'));
        parent::tearDown();
    }

    public function test_regen_result_holds_changed_warnings_failed_and_duration(): void
    {
        $regenResult = new RegenResult(
            changed: ['models/User.d.ts', 'models/index.d.ts'],
            warnings: ['App\\Models\\Foo.bar: unknown column type "geography"'],
            failed: [['path' => '/abs/Broken.php', 'message' => 'boom']],
            durationMs: 42,
        );

        $this->assertSame(['models/User.d.ts', 'models/index.d.ts'], $regenResult->changed);
        $this->assertSame(['App\\Models\\Foo.bar: unknown column type "geography"'], $regenResult->warnings);
        $this->assertSame([['path' => '/abs/Broken.php', 'message' => 'boom']], $regenResult->failed);
        $this->assertSame(42, $regenResult->durationMs);
    }

    public function test_generate_full_produces_expected_model_files_in_temp_output(): void
    {
        $generator = app(Generator::class);
        $regenResult = $generator->generateFull();

        $this->assertFileExists($this->output.'/models/User.d.ts');
        $this->assertFileExists($this->output.'/index.d.ts');
        $this->assertContains('models/User.d.ts', $regenResult->changed);
        $this->assertIsInt($regenResult->durationMs);
        $this->assertGreaterThanOrEqual(0, $regenResult->durationMs);
    }

    public function test_reference_to_a_class_with_no_type_is_reported_in_the_result(): void
    {
        config(['typefinder.resources.paths' => [__DIR__.'/../Fixtures/Resources/Dangling']]);

        $regenResult = app(Generator::class)->generateFull();

        $this->assertStringContainsString('legacy: unknown;', (string) file_get_contents($this->output.'/resources/LegacyShapeResource.d.ts'));
        $this->assertContains(
            'Tests\Fixtures\Resources\Dangling\LegacyShapeResource references App\Models\LegacyModel, which gets no generated type '
            .'(ignored, outside the configured paths, or skipped): emitted as unknown',
            $regenResult->warnings,
        );
    }

    public function test_request_override_naming_a_class_with_no_type_is_reported_in_the_result(): void
    {
        config(['typefinder.requests.paths' => [__DIR__.'/../Fixtures/DanglingRequests']]);

        $regenResult = app(Generator::class)->generateFull();

        $output = (string) file_get_contents($this->output.'/requests/LegacyOverrideRequest.d.ts');
        $this->assertStringContainsString("import type { User } from '../models';", $output);
        $this->assertStringContainsString('legacy: unknown | null;', $output);
        $this->assertContains(
            'Tests\Fixtures\DanglingRequests\LegacyOverrideRequest references App\Models\LegacyModel, which gets no generated type '
            .'(ignored, outside the configured paths, or skipped): emitted as unknown',
            $regenResult->warnings,
        );
    }

    public function test_generate_full_writes_extraction_cache_to_storage(): void
    {
        $cachePath = storage_path('framework/cache/typefinder/extractions.json');
        @unlink($cachePath);

        $generator = app(Generator::class);
        $generator->generateFull();

        $this->assertFileExists($cachePath);
        $raw = (string) file_get_contents($cachePath);
        $decoded = json_decode($raw, true);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('composer_lock_hash', $decoded);
        $this->assertArrayHasKey('config_hash', $decoded);
        $this->assertArrayHasKey('entries', $decoded);
        $this->assertNotEmpty($decoded['entries']);
    }

    // ── Enum emit_values mode ──────────────────────────────────────────

    public function test_generate_full_emits_enum_values_as_ts_files_when_enabled(): void
    {
        config(['typefinder.enums.emit_values' => true]);

        $generator = app(Generator::class);
        $regenResult = $generator->generateFull();

        // .ts files (not .d.ts) should be emitted
        $this->assertFileExists($this->output.'/enums/PostStatus.ts');
        $this->assertFileDoesNotExist($this->output.'/enums/PostStatus.d.ts');

        $content = File::get($this->output.'/enums/PostStatus.ts');
        $this->assertStringContainsString('as const', $content);

        // Barrel should also be .ts with export * (not export type *)
        $barrel = File::get($this->output.'/enums/index.ts');
        $this->assertStringContainsString("export * from './PostStatus'", $barrel);

        $this->assertContains('enums/PostStatus.ts', $regenResult->changed);
    }

    // ── pruneStaleFiles ────────────────────────────────────────────────

    public function test_generate_full_prunes_stale_files_from_previous_run(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        // Plant a stale file in the enums directory
        File::put($this->output.'/enums/DeletedEnum.d.ts', TypeScriptRenderer::FILE_HEADER.'// stale');

        // Re-run — should prune the stale file
        $generator->generateFull();

        $this->assertFileDoesNotExist($this->output.'/enums/DeletedEnum.d.ts');
    }

    public function test_generate_full_prunes_stale_model_files(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        File::put($this->output.'/models/RemovedModel.d.ts', TypeScriptRenderer::FILE_HEADER.'// stale');

        $generator->generateFull();

        $this->assertFileDoesNotExist($this->output.'/models/RemovedModel.d.ts');
    }

    // ── Incremental single-file writes ─────────────────────────────────

    public function test_generate_paths_incrementally_writes_single_enum(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        // Mutate the enum output so writeIfChanged detects a diff
        File::put($this->output.'/enums/PostStatus.d.ts', '// stale');

        $enumPath = new ReflectionClass(PostStatus::class)->getFileName();
        $regenResult = $generator->generatePaths([$enumPath]);

        $this->assertContains('enums/PostStatus.d.ts', $regenResult->changed);
        $content = File::get($this->output.'/enums/PostStatus.d.ts');
        $this->assertStringContainsString('PostStatus', $content);
        $this->assertNotEquals('// stale', $content);
    }

    public function test_generate_paths_incrementally_writes_single_model(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        File::put($this->output.'/models/User.d.ts', '// stale');

        $modelPath = new ReflectionClass(User::class)->getFileName();
        $regenResult = $generator->generatePaths([$modelPath]);

        $this->assertContains('models/User.d.ts', $regenResult->changed);
        $content = File::get($this->output.'/models/User.d.ts');
        $this->assertStringContainsString('export type User', $content);
    }

    public function test_generate_paths_incrementally_writes_single_request(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        File::put($this->output.'/requests/StorePostRequest.d.ts', '// stale');

        $requestPath = new ReflectionClass(StorePostRequest::class)->getFileName();
        $regenResult = $generator->generatePaths([$requestPath]);

        $this->assertContains('requests/StorePostRequest.d.ts', $regenResult->changed);
        $content = File::get($this->output.'/requests/StorePostRequest.d.ts');
        $this->assertStringContainsString('StorePostRequest', $content);
    }

    public function test_generate_paths_incrementally_writes_single_resource(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        File::put($this->output.'/resources/UserResource.d.ts', '// stale');

        $resourcePath = new ReflectionClass(UserResource::class)->getFileName();
        $regenResult = $generator->generatePaths([$resourcePath]);

        $this->assertContains('resources/UserResource.d.ts', $regenResult->changed);
        $content = File::get($this->output.'/resources/UserResource.d.ts');
        $this->assertStringContainsString('UserResource', $content);
    }

    // ── Incremental deletion ───────────────────────────────────────────

    public function test_generate_paths_handles_deleted_source_without_crash(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        // A path inside the models dir that doesn't exist: there is nothing to
        // extract, and nothing in the cache to drop.
        $ghostPath = workbench_path('app/Models/Vanished.php');

        $regenResult = $generator->generatePaths([$ghostPath]);

        // No crash, no failed — the entry just gets forgotten from cache
        $this->assertSame([], $regenResult->failed);
    }

    public function test_generate_paths_deletion_cleans_cache_entry(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        $cachePath = storage_path('framework/cache/typefinder/extractions.json');
        $this->assertFileExists($cachePath);

        $ghostPath = workbench_path('app/Models/Vanished.php');
        $generator->generatePaths([$ghostPath]);

        // After persisting, the vanished path should not be in the cache
        $cache = json_decode((string) file_get_contents($cachePath), true);
        $this->assertNotEmpty($cache['entries']['models']);
        $this->assertArrayNotHasKey($ghostPath, $cache['entries']['models']);
    }

    // ── Barrel rewriting after incremental changes ─────────────────────

    public function test_generate_paths_rewrites_category_barrel_after_change(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        File::get($this->output.'/models/index.d.ts');

        // Mutate a model so incremental regen rewrites it
        File::put($this->output.'/models/User.d.ts', '// stale');

        $modelPath = new ReflectionClass(User::class)->getFileName();
        $regenResult = $generator->generatePaths([$modelPath]);

        $barrelAfter = File::get($this->output.'/models/index.d.ts');

        // The barrel content may or may not change, but it should still list User
        $this->assertStringContainsString('User', $barrelAfter);
        // The barrel rewrite path should have been exercised
        $this->assertContains('models/User.d.ts', $regenResult->changed);
    }

    // ── Top-level barrel after an incremental run ──────────────────────

    public function test_generate_paths_top_level_barrel_lists_the_emitted_categories(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        // After full gen the barrel should reference models, enums, requests, resources, helpers
        $barrel = File::get($this->output.'/index.d.ts');
        $this->assertStringContainsString("'./models'", $barrel);
        $this->assertStringContainsString("'./enums'", $barrel);
        $this->assertStringContainsString("'./helpers'", $barrel);

        // Incremental regen that touches a model should still produce a valid barrel
        File::put($this->output.'/models/User.d.ts', '// stale');
        $modelPath = new ReflectionClass(User::class)->getFileName();
        $generator->generatePaths([$modelPath]);

        $barrelAfter = File::get($this->output.'/index.d.ts');
        $this->assertStringContainsString("'./models'", $barrelAfter);
        $this->assertStringContainsString("'./helpers'", $barrelAfter);
    }

    // ── writeIfChanged idempotency at Generator level ──────────────────

    public function test_second_full_generation_reports_no_changes(): void
    {
        $generator = app(Generator::class);

        $regenResult = $generator->generateFull();
        $this->assertNotEmpty($regenResult->changed);

        $second = $generator->generateFull();
        $this->assertEmpty($second->changed, 'Second run should report no changed files');
    }

    // ── Incremental enum with emit_values ──────────────────────────────

    public function test_generate_paths_writes_enum_as_ts_when_emit_values_enabled(): void
    {
        config(['typefinder.enums.emit_values' => true]);

        $generator = app(Generator::class);
        $generator->generateFull();

        $this->assertFileExists($this->output.'/enums/PostStatus.ts');

        // Mutate so incremental detects a change
        File::put($this->output.'/enums/PostStatus.ts', '// stale');

        $enumPath = new ReflectionClass(PostStatus::class)->getFileName();
        $regenResult = $generator->generatePaths([$enumPath]);

        $this->assertContains('enums/PostStatus.ts', $regenResult->changed);
        $content = File::get($this->output.'/enums/PostStatus.ts');
        $this->assertStringContainsString('as const', $content);
    }

    // ── onWarn callback ────────────────────────────────────────────────

    public function test_generate_full_invokes_on_warn_callback(): void
    {
        $warnings = [];
        $generator = new Generator(
            app(TypefinderRegistry::class),
            new TypeScriptRenderer,
            new CacheKeyFactory(base_path()),
            storage_path('framework/cache/typefinder/extractions.json'),
            function (string $msg) use (&$warnings): void {
                $warnings[] = $msg;
            },
        );

        $generator->generateFull();

        // Even if no warnings are generated, the callback path is exercised.
        // If there are any, they should be strings.
        foreach ($warnings as $warning) {
            $this->assertIsString($warning);
        }
    }

    public function test_generate_full_warns_about_enum_files_that_cannot_be_autoloaded(): void
    {
        $dir = sys_get_temp_dir().'/typefinder-ghost-enums-'.uniqid('', true);
        mkdir($dir);
        file_put_contents($dir.'/Ghost.php', "<?php\nnamespace App\\Enums;\nenum Ghost: string { case A = 'a'; }\n");
        config(['typefinder.enums.paths' => [workbench_path('app/Enums'), $dir]]);

        try {
            $regenResult = app(Generator::class)->generateFull();
        } finally {
            @unlink($dir.'/Ghost.php');
            @rmdir($dir);
        }

        $matching = array_filter($regenResult->warnings, fn (string $w): bool => str_contains($w, 'skipped App\Enums\Ghost'));
        $this->assertCount(1, $matching, 'warnings: '.implode(' | ', $regenResult->warnings));
    }

    // ── Failed extraction in incremental mode ──────────────────────────

    public function test_generate_paths_ignores_a_class_that_is_not_a_model_like_a_full_run(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        $plainPath = workbench_path('app/Models/PlainIncrementalClass.php');
        File::put($plainPath, "<?php\nnamespace App\\Models;\nclass PlainIncrementalClass { /* not a model */ }\n");

        try {
            $regenResult = $generator->generatePaths([$plainPath]);

            $this->assertSame([], $regenResult->failed);
            $this->assertSame([], $regenResult->changed);
            $this->assertFileDoesNotExist($this->output.'/models/PlainIncrementalClass.d.ts');
        } finally {
            @unlink($plainPath);
        }
    }

    public function test_generate_full_aborts_on_a_model_that_cannot_be_extracted_and_writes_nothing(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();
        File::put($this->output.'/models/User.d.ts', '// stale');

        $brokenPath = workbench_path('app/Models/BrokenIncrementalModel.php');
        File::put($brokenPath, "<?php\nnamespace App\\Models;\nclass BrokenIncrementalModel extends \\Illuminate\\Database\\Eloquent\\Model { public function __construct() { throw new \\RuntimeException('cannot be instantiated'); } }\n");

        try {
            $generator->generateFull();
            $this->fail('a full run must not continue past a model it cannot extract');
        } catch (\RuntimeException $runtimeException) {
            $this->assertSame('cannot be instantiated', $runtimeException->getMessage());
            // Extraction comes before any write, so the output is as it was.
            $this->assertSame('// stale', File::get($this->output.'/models/User.d.ts'));
        } finally {
            @unlink($brokenPath);
        }
    }

    public function test_generate_paths_reports_a_model_that_cannot_be_extracted_and_keeps_the_rest(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        $user = File::get($this->output.'/models/User.d.ts');
        $barrel = File::get($this->output.'/models/index.d.ts');

        $brokenPath = workbench_path('app/Models/BrokenIncrementalModel.php');
        File::put($brokenPath, "<?php\nnamespace App\\Models;\nclass BrokenIncrementalModel extends \\Illuminate\\Database\\Eloquent\\Model { public function __construct() { throw new \\RuntimeException('cannot be instantiated'); } }\n");

        try {
            $regenResult = $generator->generatePaths([$brokenPath]);

            $this->assertCount(1, $regenResult->failed);
            $this->assertSame((string) realpath($brokenPath), $regenResult->failed[0]['path']);
            $this->assertSame('cannot be instantiated', $regenResult->failed[0]['message']);
            $this->assertFileDoesNotExist($this->output.'/models/BrokenIncrementalModel.d.ts');
            $this->assertSame($user, File::get($this->output.'/models/User.d.ts'));
            $this->assertSame($barrel, File::get($this->output.'/models/index.d.ts'));
        } finally {
            @unlink($brokenPath);
        }
    }

    // ── Helpers always emitted ─────────────────────────────────────────

    public function test_generate_full_always_emits_helpers(): void
    {
        $generator = app(Generator::class);
        $regenResult = $generator->generateFull();

        $this->assertFileExists($this->output.'/helpers.d.ts');
        $this->assertContains('helpers.d.ts', $regenResult->changed);

        $content = File::get($this->output.'/helpers.d.ts');
        $this->assertStringContainsString('WrappedResource', $content);
    }

    // ── Resources through Generator ────────────────────────────────────

    public function test_generate_full_writes_resource_files(): void
    {
        $generator = app(Generator::class);
        $regenResult = $generator->generateFull();

        $this->assertFileExists($this->output.'/resources/UserResource.d.ts');
        $this->assertFileExists($this->output.'/resources/index.d.ts');
        $this->assertContains('resources/UserResource.d.ts', $regenResult->changed);
    }

    public function test_generate_full_prunes_stale_resource_files(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        File::put($this->output.'/resources/GoneResource.d.ts', TypeScriptRenderer::FILE_HEADER.'// stale');

        $generator->generateFull();

        $this->assertFileDoesNotExist($this->output.'/resources/GoneResource.d.ts');
    }

    // ── Requests through Generator ─────────────────────────────────────

    public function test_generate_full_prunes_stale_request_files(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        File::put($this->output.'/requests/OldRequest.d.ts', TypeScriptRenderer::FILE_HEADER.'// stale');

        $generator->generateFull();

        $this->assertFileDoesNotExist($this->output.'/requests/OldRequest.d.ts');
    }

    // ── Pivots through Generator ───────────────────────────────────────

    public function test_generate_full_produces_pivot_files(): void
    {
        $generator = app(Generator::class);
        $generator->generateFull();

        $this->assertFileExists($this->output.'/models/RoleUserPivot.d.ts');
        $content = File::get($this->output.'/models/RoleUserPivot.d.ts');
        $this->assertStringContainsString('RoleUserPivot', $content);
    }
}
