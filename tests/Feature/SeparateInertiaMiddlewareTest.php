<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** The shared props of two Inertia middlewares, of which a page gets one set (#359). */
final class SeparateInertiaMiddlewareTest extends ScratchAppTestCase
{
    /** @param  array<string, string>  $middleware */
    private function shared(array $middleware): string
    {
        foreach ($middleware as $name => $body) {
            $this->write('Http/Middleware/'.$name, $body);
        }

        app(Generator::class)->generateFull();

        return $this->generated('pages');
    }

    public function test_a_key_that_not_every_middleware_shares_is_optional(): void
    {
        $this->assertStringContainsString(<<<'TS'
            export type SharedPageProps = {
              errors: Record<string, string>;
              admin?: boolean;
              name: string;
              id: number | string;
              cart?: number;
            };
            TS, $this->shared([
            'Admin' => 'class __CLASS extends \Inertia\Middleware { /** @return array{admin: bool, name: string, id: int} */ public function share($request): array { return ["admin" => true, "name" => "a", "id" => 1]; } }',
            'Web' => 'class __CLASS extends \Inertia\Middleware { /** @return array{cart: int, id: string} */ public function share($request): array { return ["cart" => 1, "name" => "b", "id" => "x"]; } }',
        ]));
    }

    public function test_the_props_a_child_adds_are_optional_when_its_parent_is_used_too(): void
    {
        $this->assertStringContainsString("  name: unknown;\n  cart?: unknown;\n};", $this->shared([
            'Base' => 'class __CLASS extends \Inertia\Middleware { public function share($request): array { return ["name" => 1]; } }',
            'Shop' => 'class __CLASS extends Base { public function share($request): array { return [...parent::share($request), "cart" => 1]; } }',
        ]));
    }
}
