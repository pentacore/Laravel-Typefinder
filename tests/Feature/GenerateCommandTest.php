<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

use function Orchestra\Testbench\workbench_path;

final class GenerateCommandTest extends TestCase
{
    private string $outputPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->outputPath = sys_get_temp_dir().'/typefinder-test-'.uniqid();
        config([
            'typefinder.output_path' => $this->outputPath,
            'typefinder.models.paths' => [workbench_path('app/Models')],
            'typefinder.enums.paths' => [workbench_path('app/Enums')],
            'typefinder.requests.paths' => [workbench_path('app/Http/Requests')],
        ]);
    }

    protected function tearDown(): void
    {
        if (File::isDirectory($this->outputPath)) {
            File::deleteDirectory($this->outputPath);
        }

        @unlink(storage_path('framework/cache/typefinder/extractions.json'));
        parent::tearDown();
    }

    public function test_plain_mode_prints_warnings(): void
    {
        config(['typefinder.resources.paths' => [workbench_path('app/Http/Resources')]]);

        $this->artisan('typefinder:generate')
            ->expectsOutputToContain('[typefinder] warning: skipped App\Http\Resources\OrphanResource')
            ->assertSuccessful();
    }

    public function test_skip_warning_names_an_exception_without_a_message(): void
    {
        config(['typefinder.requests.paths' => [__DIR__.'/../Fixtures/AbortingRequests']]);

        $this->artisan('typefinder:generate')
            ->expectsOutputToContain('[typefinder] warning: skipped Tests\Fixtures\AbortingRequests\Issue128AbortRequest: Symfony\Component\HttpKernel\Exception\NotFoundHttpException (no message)')
            ->assertSuccessful();
    }

    public function test_json_mode_does_not_print_plain_warnings(): void
    {
        config(['typefinder.resources.paths' => [workbench_path('app/Http/Resources')]]);

        $this->artisan('typefinder:generate --json')
            ->doesntExpectOutputToContain('[typefinder] warning:')
            ->assertSuccessful();
    }

    public function test_strict_generation_emits_a_documented_resource_shape_union(): void
    {
        config([
            'typefinder.models.enabled' => false,
            'typefinder.requests.enabled' => false,
            'typefinder.resources.paths' => [__DIR__.'/../Fixtures/UnionResources'],
        ]);

        $exit = Artisan::call('typefinder:generate --strict');
        $this->assertSame(0, $exit, Artisan::output());

        $generated = file_get_contents($this->outputPath.'/resources/ConditionalResource.d.ts');
        $this->assertIsString($generated);
        $this->assertStringContainsString('export type ConditionalResource = { key: string; title: string } | { restricted: true };', $generated);
    }

    public function test_strict_fails_when_warnings_exist_and_still_writes_files(): void
    {
        config(['typefinder.resources.paths' => [workbench_path('app/Http/Resources')]]);

        $this->artisan('typefinder:generate --strict')
            ->expectsOutputToContain('[typefinder] warning: skipped App\Http\Resources\OrphanResource')
            ->expectsOutputToContain('--strict')
            ->assertFailed();

        $this->assertFileExists($this->outputPath.'/enums/PostStatus.d.ts');
    }

    public function test_strict_passes_without_warnings(): void
    {
        config(['typefinder.models.enabled' => false, 'typefinder.requests.enabled' => false, 'typefinder.resources.enabled' => false]);

        $this->artisan('typefinder:generate --strict')->assertSuccessful();
    }

    public function test_check_and_strict_fail_on_warnings_without_drift(): void
    {
        config(['typefinder.resources.paths' => [workbench_path('app/Http/Resources')]]);
        $this->artisan('typefinder:generate')->assertSuccessful();

        $this->artisan('typefinder:generate --check')->assertSuccessful();
        $this->artisan('typefinder:generate --check --strict')->assertFailed();
    }

    public function test_json_strict_reports_success_false(): void
    {
        config(['typefinder.resources.paths' => [workbench_path('app/Http/Resources')]]);

        $exit = Artisan::call('typefinder:generate', ['--json' => true, '--strict' => true]);
        $output = Artisan::output();
        $payload = json_decode($output, true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(1, $exit);
        $this->assertFalse($payload['success']);
        $this->assertNotEmpty($payload['warnings']);
        $this->assertSame([sprintf('--strict: %d warning(s) produced', count($payload['warnings']))], $payload['errors']);
        $this->assertStringNotContainsString('[typefinder]', $output);
    }

    public function test_only_run_fails_when_a_file_cannot_be_extracted(): void
    {
        $this->artisan('typefinder:generate')->assertSuccessful();
        $broken = $this->writeBrokenModel();

        try {
            $this->artisan('typefinder:generate', ['--only' => [$broken]])
                ->expectsOutputToContain($broken.': cannot be instantiated')
                ->doesntExpectOutputToContain('generated successfully')
                ->assertFailed();
        } finally {
            @unlink($broken);
        }
    }

    public function test_json_only_run_reports_a_file_that_cannot_be_extracted(): void
    {
        $this->artisan('typefinder:generate')->assertSuccessful();
        $broken = $this->writeBrokenModel();

        try {
            $exit = Artisan::call('typefinder:generate', ['--json' => true, '--only' => [$broken]]);
            $payload = json_decode(trim(Artisan::output()), true);

            $this->assertSame(1, $exit);
            $this->assertFalse($payload['success']);
            $this->assertSame([$broken.': cannot be instantiated'], $payload['errors']);
        } finally {
            @unlink($broken);
        }
    }

    public function test_check_run_leaves_the_extraction_cache_usable(): void
    {
        config(['typefinder.resources.paths' => [workbench_path('app/Http/Resources')]]);

        // A full run extracts every resource and warns about the orphan.
        $this->artisan('typefinder:generate')
            ->expectsOutputToContain('skipped App\Http\Resources\OrphanResource')
            ->assertSuccessful();
        $this->artisan('typefinder:generate --check')->assertSuccessful();

        // Still incremental: only the model is extracted again, so no resource warning.
        $this->artisan('typefinder:generate', ['--only' => [workbench_path('app/Models/User.php')]])
            ->doesntExpectOutputToContain('OrphanResource')
            ->assertSuccessful();
    }

    public function test_check_with_only_compares_the_whole_tree(): void
    {
        $this->artisan('typefinder:generate')->assertSuccessful();

        $this->artisan('typefinder:generate', ['--check' => true, '--only' => [workbench_path('app/Models/User.php')]])
            ->expectsOutputToContain('TypeScript types are up to date.')
            ->assertSuccessful();

        File::put($this->outputPath.'/models/Post.d.ts', '// stale');

        $this->artisan('typefinder:generate', ['--check' => true, '--only' => [workbench_path('app/Models/User.php')]])
            ->expectsOutputToContain('models/Post.d.ts')
            ->assertFailed();
    }

    public function test_check_with_only_fails_when_a_file_cannot_be_extracted(): void
    {
        $this->artisan('typefinder:generate')->assertSuccessful();
        $broken = $this->writeBrokenModel();

        try {
            $this->artisan('typefinder:generate', ['--check' => true, '--only' => [$broken]])
                ->expectsOutputToContain($broken.': cannot be instantiated')
                ->doesntExpectOutputToContain('up to date')
                ->assertFailed();
        } finally {
            @unlink($broken);
        }
    }

    public function test_strict_does_not_mask_pipeline_exception(): void
    {
        // Point output_path at a regular file so the pipeline throws on mkdir.
        $file = $this->outputPath.'.file';
        file_put_contents($file, '');
        config(['typefinder.output_path' => $file]);

        try {
            $this->artisan('typefinder:generate --strict')->expectsOutputToContain('Not a directory')->assertFailed();
        } finally {
            @unlink($file);
        }
    }

    public function test_json_mode_reports_a_pipeline_exception(): void
    {
        $file = $this->outputPath.'.file';
        file_put_contents($file, '');
        config(['typefinder.output_path' => $file]);

        try {
            $exit = Artisan::call('typefinder:generate', ['--json' => true]);
            $payload = json_decode(trim(Artisan::output()), true);

            $this->assertSame(1, $exit);
            $this->assertFalse($payload['success']);
            $this->assertCount(1, $payload['errors']);
            $this->assertStringContainsString('Not a directory', $payload['errors'][0]);
        } finally {
            @unlink($file);
        }
    }

    public function test_command_runs_successfully(): void
    {
        $this->artisan('typefinder:generate')
            ->assertSuccessful();
    }

    public function test_command_creates_output_directories(): void
    {
        $this->artisan('typefinder:generate');

        $this->assertDirectoryExists($this->outputPath.'/models');
        $this->assertDirectoryExists($this->outputPath.'/enums');
        $this->assertDirectoryExists($this->outputPath.'/requests');
    }

    public function test_command_generates_enum_files(): void
    {
        $this->artisan('typefinder:generate');

        $this->assertFileExists($this->outputPath.'/enums/PostStatus.d.ts');
        $this->assertFileExists($this->outputPath.'/enums/PostTag.d.ts');
        $this->assertFileExists($this->outputPath.'/enums/index.d.ts');

        $content = File::get($this->outputPath.'/enums/PostStatus.d.ts');
        $this->assertStringContainsString("export type PostStatus = 'draft' | 'published' | 'archived';", $content);
    }

    public function test_command_generates_model_files(): void
    {
        $this->artisan('typefinder:generate');

        $this->assertFileExists($this->outputPath.'/models/User.d.ts');
        $this->assertFileExists($this->outputPath.'/models/Post.d.ts');
        $this->assertFileExists($this->outputPath.'/models/Comment.d.ts');
        $this->assertFileExists($this->outputPath.'/models/index.d.ts');

        $content = File::get($this->outputPath.'/models/User.d.ts');
        $this->assertStringContainsString('export type User = {', $content);
        $this->assertStringContainsString('id: number;', $content);
    }

    public function test_command_generates_request_files(): void
    {
        $this->artisan('typefinder:generate');

        $this->assertFileExists($this->outputPath.'/requests/StorePostRequest.d.ts');
        $this->assertFileExists($this->outputPath.'/requests/UpdatePostRequest.d.ts');
        $this->assertFileExists($this->outputPath.'/requests/index.d.ts');
    }

    public function test_command_generates_pivot_files(): void
    {
        $this->artisan('typefinder:generate');

        // Pivots fold into the models directory — they appear as siblings of
        // the model types they pivot between, with one import per pivot file.
        $this->assertFileExists($this->outputPath.'/models/RoleUserPivot.d.ts');
    }

    public function test_command_generates_top_level_barrel(): void
    {
        $this->artisan('typefinder:generate');

        $this->assertFileExists($this->outputPath.'/index.d.ts');
        $content = File::get($this->outputPath.'/index.d.ts');
        $this->assertStringContainsString("export type * from './models';", $content);
        $this->assertStringContainsString("export type * from './enums';", $content);
    }

    public function test_command_respects_disabled_config(): void
    {
        config(['typefinder.enums.enabled' => false]);

        $this->artisan('typefinder:generate');

        $this->assertDirectoryDoesNotExist($this->outputPath.'/enums');
    }

    public function test_command_outputs_info(): void
    {
        $this->artisan('typefinder:generate')
            ->expectsOutputToContain('TypeScript types generated');
    }

    public function test_command_does_not_rewrite_unchanged_files(): void
    {
        $this->artisan('typefinder:generate')->assertSuccessful();

        $path = $this->outputPath.'/models/User.d.ts';
        $before = filemtime($path);

        sleep(1);

        $this->artisan('typefinder:generate')->assertSuccessful();

        $this->assertSame($before, filemtime($path));
    }

    public function test_json_flag_outputs_single_json_object(): void
    {
        $exitCode = Artisan::call('typefinder:generate', ['--json' => true]);
        $this->assertSame(0, $exitCode);

        $output = Artisan::output();

        $decoded = json_decode($output, true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
        $this->assertSame($this->outputPath, $decoded['output_path']);
        $this->assertIsInt($decoded['duration_ms']);
        $this->assertArrayHasKey('enums', $decoded['counts']);
        $this->assertArrayHasKey('models', $decoded['counts']);
        $this->assertArrayHasKey('files', $decoded);
    }

    public function test_json_flag_suppresses_normal_output(): void
    {
        Artisan::call('typefinder:generate', ['--json' => true]);

        $output = Artisan::output();

        // Should not contain the human-readable banner
        $this->assertStringNotContainsString('TypeScript types generated successfully.', $output);
        // Should not contain debug prefix either
        $this->assertStringNotContainsString('[typefinder]', $output);
    }

    public function test_debug_flag_outputs_prefixed_lines(): void
    {
        $exitCode = Artisan::call('typefinder:generate', ['--debug' => true]);
        $this->assertSame(0, $exitCode);

        $output = Artisan::output();

        $this->assertStringContainsString('[typefinder] starting', $output);
        $this->assertStringContainsString('[typefinder] done', $output);
        $this->assertStringContainsString('success=true', $output);
    }

    public function test_debug_and_json_together_prefers_json(): void
    {
        $exitCode = Artisan::call('typefinder:generate', ['--debug' => true, '--json' => true]);
        $this->assertSame(0, $exitCode);

        $output = Artisan::output();

        // JSON takes precedence — no [typefinder] prefix output
        $this->assertStringNotContainsString('[typefinder]', $output);
        $decoded = json_decode($output, true);
        $this->assertIsArray($decoded);
        $this->assertTrue($decoded['success']);
    }

    public function test_json_files_entries_reflect_writes(): void
    {
        // First run writes everything
        Artisan::call('typefinder:generate', ['--json' => true]);
        $first = json_decode(Artisan::output(), true);

        // All files on first run should have written=true
        foreach ($first['files'] as $entry) {
            $this->assertTrue($entry['written'], 'Expected first-run write for '.$entry['path']);
        }

        // Second run — nothing changed, so all writes should be false
        Artisan::call('typefinder:generate', ['--json' => true]);
        $second = json_decode(Artisan::output(), true);

        foreach ($second['files'] as $entry) {
            $this->assertFalse($entry['written'], 'Expected no-op write for '.$entry['path']);
        }
    }

    public function test_json_counts_are_the_generated_types_not_the_changed_files(): void
    {
        Artisan::call('typefinder:generate', ['--json' => true]);
        $first = json_decode(Artisan::output(), true);

        File::put($this->outputPath.'/models/User.d.ts', '// stale');
        Artisan::call('typefinder:generate', ['--json' => true]);
        $second = json_decode(Artisan::output(), true);

        $this->assertGreaterThan(1, $second['counts']['models']);
        $this->assertSame($first['counts'], $second['counts']);
        $this->assertSame([['path' => 'models/User.d.ts', 'written' => true, 'removed' => false]], $second['files']);
    }

    public function test_json_counts_are_an_object_when_nothing_is_generated(): void
    {
        $empty = sys_get_temp_dir().'/typefinder-empty-'.uniqid();
        config([
            'typefinder.models.paths' => [$empty],
            'typefinder.enums.paths' => [$empty],
            'typefinder.requests.paths' => [$empty],
            'typefinder.resources.paths' => [$empty],
        ]);

        Artisan::call('typefinder:generate', ['--json' => true]);

        $this->assertStringContainsString('"counts":{}', Artisan::output());
    }

    public function test_json_lists_the_files_a_run_removed(): void
    {
        Artisan::call('typefinder:generate', ['--json' => true]);

        config(['typefinder.enums.enabled' => false]);
        Artisan::call('typefinder:generate', ['--json' => true]);
        $decoded = json_decode(Artisan::output(), true);

        $this->assertContains(['path' => 'enums/index.d.ts', 'written' => false, 'removed' => true], $decoded['files']);
        $this->assertArrayNotHasKey('enums', $decoded['counts']);
    }

    public function test_text_mode_prints_the_number_of_generated_types(): void
    {
        $this->artisan('typefinder:generate')->assertSuccessful();

        $models = count(glob($this->outputPath.'/models/*.d.ts') ?: []) - 1;

        $this->artisan('typefinder:generate')
            ->expectsOutputToContain(sprintf('Generated %d model type(s)', $models))
            ->assertSuccessful();
    }

    public function test_gitignore_is_left_alone_for_an_output_path_outside_the_project(): void
    {
        $gitignore = base_path('.gitignore');
        $original = File::exists($gitignore) ? File::get($gitignore) : null;
        $outputPath = base_path('../typefinder-outside-'.uniqid());

        try {
            config(['typefinder.output_path' => $outputPath, 'typefinder.gitignore_generated' => true]);
            File::put($gitignore, "/vendor\n");

            $this->artisan('typefinder:generate')->assertSuccessful();

            $this->assertSame("/vendor\n", File::get($gitignore));
        } finally {
            File::deleteDirectory($outputPath);
            if ($original === null) {
                File::delete($gitignore);
            } else {
                File::put($gitignore, $original);
            }
        }
    }

    /**
     * A model in the workbench models path that throws when extracted.
     */
    private function writeBrokenModel(): string
    {
        $path = workbench_path('app/Models/BrokenOnlyRunModel.php');
        File::put($path, "<?php\nnamespace App\\Models;\nclass BrokenOnlyRunModel extends \\Illuminate\\Database\\Eloquent\\Model { public function __construct() { throw new \\RuntimeException('cannot be instantiated'); } }\n");

        return (string) realpath($path);
    }
}
