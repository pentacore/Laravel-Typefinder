<?php

declare(strict_types=1);

namespace Tests;

use Closure;
use Illuminate\Support\Facades\File;

/**
 * A test that writes the classes of a small app, generates its types and
 * reads them back. The app has a namespace of its own, so tests can use the
 * same class names.
 */
abstract class ScratchAppTestCase extends TestCase
{
    protected string $root;

    protected string $namespace;

    protected Closure $autoload;

    protected function setUp(): void
    {
        parent::setUp();
        $id = str_replace('.', '', uniqid('', true));
        $this->root = sys_get_temp_dir().'/typefinder-scratch-'.$id;
        $this->namespace = 'Scratch'.$id;

        $config = ['typefinder.output_path' => $this->root.'/out', 'typefinder.inertia.enabled' => true, 'typefinder.broadcasting.enabled' => true];
        foreach (['models' => 'Models', 'enums' => 'Enums', 'requests' => 'Requests', 'resources' => 'Resources', 'inertia' => 'Controllers', 'broadcasting' => 'Events'] as $category => $directory) {
            File::ensureDirectoryExists($this->root.'/'.$directory);
            $config[sprintf('typefinder.%s.paths', $category)] = [$this->root.'/'.$directory];
        }

        config($config);
        $this->app->useAppPath($this->root);

        $this->autoload = function (string $class): void {
            $file = $this->root.'/'.str_replace('\\', '/', substr($class, strlen($this->namespace) + 1)).'.php';
            if (str_starts_with($class, $this->namespace.'\\') && is_file($file)) {
                require_once $file;
            }
        };
        spl_autoload_register($this->autoload);
    }

    protected function tearDown(): void
    {
        spl_autoload_unregister($this->autoload);
        File::deleteDirectory($this->root);
        @unlink(storage_path('framework/cache/typefinder/extractions.json'));
        parent::tearDown();
    }

    protected function request(string $rules): string
    {
        return "use Illuminate\Validation\Rule;\nclass __CLASS extends \Illuminate\Foundation\Http\FormRequest { public function rules(): array { return [{$rules}]; } }";
    }

    /** Write a class of the scratch app; `__CLASS` stands for its name. */
    protected function write(string $path, string $body): string
    {
        $file = $this->root.'/'.$path.'.php';
        File::ensureDirectoryExists(dirname($file));
        File::put($file, sprintf(
            "<?php\n\nnamespace %s\\%s;\n\n%s\n",
            $this->namespace,
            str_replace('/', '\\', dirname($path)),
            str_replace('__CLASS', basename($path), $body),
        ));

        return (string) realpath($file);
    }

    protected function generated(string $path): string
    {
        return File::get(sprintf('%s/out/%s.d.ts', $this->root, $path));
    }

    /** @return array<string, string> */
    protected function tree(): array
    {
        $tree = [];
        foreach (File::allFiles($this->root.'/out') as $file) {
            $tree[$file->getRelativePathname()] = $file->getContents();
        }

        ksort($tree);

        return $tree;
    }
}
