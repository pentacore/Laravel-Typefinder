<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** The props of an Inertia middleware's `shareOnce()` (#357). */
final class ShareOnceTest extends ScratchAppTestCase
{
    public function test_they_are_shared_props(): void
    {
        $this->write('Http/Middleware/HandleInertiaRequests', <<<'PHP'
            class __CLASS extends \Inertia\Middleware
            {
                /** @return array{locale: string} */
                public function share($request): array
                {
                    return [...parent::share($request), 'locale' => 'sv'];
                }

                /** @return array{countries: list<string>} */
                public function shareOnce($request): array
                {
                    return array_merge(parent::shareOnce($request), ['countries' => fn () => ['SE']]);
                }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(
            "  errors: Record<string, string>;\n  locale: string;\n  countries: string[];\n};",
            $this->generated('pages'),
        );
    }

    public function test_a_middleware_with_only_share_once(): void
    {
        $this->write('Http/Middleware/HandleInertiaRequests', 'class __CLASS extends \Inertia\Middleware { public function shareOnce($request): array { return ["countries" => 1]; } }');

        app(Generator::class)->generateFull();

        $this->assertStringContainsString('  countries: unknown;', $this->generated('pages'));
    }
}
