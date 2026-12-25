<?php

declare(strict_types=1);

namespace Tests\Feature;

use Composer\Autoload\ClassLoader;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** The shared props of Inertia middlewares that extend each other, or that are used apart. */
final class InheritedSharedPropsTest extends ScratchAppTestCase
{
    private function middleware(string $name, string $parent, string $share): void
    {
        $this->write('Http/Middleware/'.$name, sprintf('class __CLASS extends %s { public function share($request): array { return %s; } }', $parent, $share));
    }

    private function shared(): string
    {
        app(Generator::class)->generateFull();

        return $this->generated('pages');
    }

    /** #358 */
    public function test_a_middleware_adds_to_the_props_of_its_app_parent(): void
    {
        $this->middleware('Web', '\Inertia\Middleware', "['name' => 'app', 'user' => 1]");
        $this->middleware('Child', 'Web', "[...parent::share(\$request), 'cart' => 2]");

        $this->assertStringContainsString("  errors: Record<string, string>;\n  name: unknown;\n  user: unknown;\n  cart?: unknown;\n};", $this->shared());
    }

    /** #358: the parent is found by Composer, not loaded, as Inertia need not be installed. */
    public function test_a_parent_in_another_directory(): void
    {
        $loader = new ClassLoader($this->root);
        $loader->addPsr4($this->namespace.'\\', $this->root);
        $loader->register();

        $this->write('Support/Base', <<<'PHP'
            abstract class __CLASS extends \Inertia\Middleware
            {
                /** @return array{name: string} */
                public function share($request): array { return ['name' => 'app', 'theme' => 1]; }
            }
            PHP);
        $this->write('Http/Middleware/Web', str_replace('__NS', $this->namespace, <<<'PHP'
            class __CLASS extends \__NS\Support\Base
            {
                /** @return array{theme: string, cart: int} */
                public function share($request): array { return parent::share($request) + ['cart' => 1]; }
            }
            PHP));

        try {
            $this->assertStringContainsString("  name: string;\n  theme: string;\n  cart: number;\n};", $this->shared());
        } finally {
            $loader->unregister();
        }
    }

    /** #358 */
    public function test_a_middleware_that_does_not_call_its_parent_replaces_the_props(): void
    {
        $this->write('Http/Middleware/Base', 'abstract class __CLASS extends \Inertia\Middleware { public function share($request): array { return ["name" => 1]; } }');
        $this->middleware('Web', 'Base', "['cart' => 1]");

        $this->assertStringContainsString("  errors: Record<string, string>;\n  cart: unknown;\n};", $this->shared());
    }

    /** #358 */
    public function test_a_middleware_that_shares_nothing_itself_has_the_props_of_its_parent(): void
    {
        $this->write('Http/Middleware/Base', 'abstract class __CLASS extends \Inertia\Middleware { public function share($request): array { return ["name" => 1]; } }');
        $this->write('Http/Middleware/Web', 'class __CLASS extends Base {}');

        $this->assertStringContainsString("  errors: Record<string, string>;\n  name: unknown;\n};", $this->shared());
    }
}
