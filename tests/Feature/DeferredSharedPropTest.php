<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** A shared prop that Inertia leaves out of the first response (#350). */
final class DeferredSharedPropTest extends ScratchAppTestCase
{
    public function test_it_is_optional(): void
    {
        $this->write('Http/Middleware/HandleInertiaRequests', <<<'PHP'
            use Inertia\Inertia;

            class __CLASS extends \Inertia\Middleware
            {
                /** @return array{stats?: array{n: int}, later: int, name?: string, plain: int} */
                public function share($request): array
                {
                    return [
                        'stats' => Inertia::optional(fn () => ['n' => 1]),
                        'later' => Inertia::defer(fn () => 1),
                        'name' => $this->name(),
                        'plain' => 1,
                        'lazy' => Inertia::lazy(fn () => 1),
                    ];
                }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type SharedPageProps = {
              errors: Record<string, string>;
              stats?: { n: number };
              later?: number;
              name?: string;
              plain: number;
              lazy?: unknown;
            };
            TS, $this->generated('pages'));
    }
}
