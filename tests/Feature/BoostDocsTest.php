<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Laravel\Boost\Concerns\RendersBladeGuidelines;
use Laravel\Boost\Install\GuidelineAssist;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Resolvers\CastTypeResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClassConstant;
use Tests\TestCase;

/** What Laravel Boost gives AI agents about Typefinder, rendered by Boost and held to the code. */
final class BoostDocsTest extends TestCase
{
    private const string GUIDELINE = 'guidelines/core';

    private const string SKILL = 'skills/typefinder-development/SKILL';

    private const string REFERENCE = 'skills/typefinder-development/REFERENCE';

    /** @return iterable<string, array{string}> */
    public static function files(): iterable
    {
        yield 'guideline' => [self::GUIDELINE];
        yield 'skill' => [self::SKILL];
        yield 'reference' => [self::REFERENCE];
    }

    #[DataProvider('files')]
    public function test_it_renders_without_template_code(string $file): void
    {
        $rendered = $this->render($file);

        $this->assertNotSame('', trim($rendered));
        $this->assertStringNotContainsString('$assist', $rendered);
        $this->assertStringNotContainsString('{{', $rendered);
        $this->assertDoesNotMatchRegularExpression('/@(end)?(verbatim|php|boostsnippet)\b/', $rendered);
    }

    public function test_the_guideline_names_the_source_directories_in_a_markdown_list(): void
    {
        $rendered = $this->render(self::GUIDELINE);

        $this->assertStringContainsString("\n- **Models** (`app/Models/*`)", $rendered);
        $this->assertStringContainsString('`app/Http/Requests/*`', $rendered);
    }

    public function test_the_reference_lists_every_config_key(): void
    {
        preg_match('/^return \[.*?^\];/ms', $this->render(self::REFERENCE), $block);
        $documented = eval($block[0]);

        $this->assertSame($this->keys(require __DIR__.'/../../packages/laravel-typefinder/config/typefinder.php'), $this->keys($documented));
    }

    public function test_the_reference_lists_the_type_of_every_built_in_cast(): void
    {
        $rendered = $this->render(self::REFERENCE);
        $documented = [];

        preg_match('/^## Cast type map$(.*?)^## /ms', $rendered, $section);

        foreach (explode("\n", $section[1]) as $row) {
            if (preg_match('/^\| (.+?) \| `(.+)` \|$/', $row, $cells) === 1) {
                preg_match_all('/`([^`]+)`/', $cells[1], $casts);
                $documented += array_fill_keys($casts[1], str_replace('\|', '|', $cells[2]));
            }
        }

        $expected = new ReflectionClassConstant(CastTypeResolver::class, 'BUILT_IN_MAP')->getValue();

        foreach (new ReflectionClassConstant(CastTypeResolver::class, 'CLASS_MAP')->getValue() as $class => $type) {
            $expected[class_basename($class)] = $type;
        }

        ksort($expected);
        ksort($documented);

        $this->assertSame($expected, $documented);
    }

    public function test_the_guideline_lists_every_helper(): void
    {
        preg_match_all('/^export type (\w+)/m', new TypeScriptRenderer()->renderHelpers(), $helpers);
        $rendered = $this->render(self::GUIDELINE);

        foreach (array_diff($helpers[1], ['PaginationLink']) as $helper) {
            $this->assertMatchesRegularExpression('/`'.$helper.'\b/', $rendered);
        }
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    private function keys(array $config): array
    {
        $keys = array_map(
            static fn (string $key): string => (string) preg_replace('/\.\d+$/', '', $key),
            array_keys(Arr::dot($config)),
        );
        sort($keys);

        return $keys;
    }

    private function render(string $file): string
    {
        return new class
        {
            use RendersBladeGuidelines;

            public function render(string $path): string
            {
                return $this->renderBladeFile($path);
            }

            protected function getGuidelineAssist(): GuidelineAssist
            {
                return new class extends GuidelineAssist
                {
                    public function __construct() {}

                    public function artisanCommand(string $command): string
                    {
                        return 'php artisan '.$command;
                    }
                };
            }
        }->render(dirname(__DIR__, 2).'/resources/boost/'.$file.'.blade.php');
    }
}
