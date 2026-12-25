<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #326: the enum values in the rules of a request follow the enum. */
final class EnumRuleDependencyTest extends ScratchAppTestCase
{
    public function test_a_request_depends_on_the_enums_its_rules_read(): void
    {
        $enum = $this->write('Enums/Status', "enum __CLASS: string { case On = 'on'; public static function values(): array { return array_column(self::cases(), 'value'); } }");
        $unrelated = $this->write('Enums/Other', "enum __CLASS: string { case On = 'on'; }");
        $trait = $this->write('Requests/Concerns/HasStatus', sprintf("use %s\\Enums\\Status;\ntrait __CLASS { protected function status(): array { return ['s' => ['required', Rule::in(Status::values())]]; } }", $this->namespace));
        File::put($trait, str_replace('Rule::in', Rule::class.'::in', File::get($trait)));
        $direct = $this->write('Requests/Direct', $this->request(sprintf("'t' => ['required', 'string', Rule::in(array_column(\\%s\\Enums\\Status::cases(), 'value'))]", $this->namespace)));
        $viaTrait = $this->write('Requests/ViaTrait', 'class __CLASS extends \Illuminate\Foundation\Http\FormRequest { use Concerns\HasStatus; public function rules(): array { return $this->status(); } }');

        app(Generator::class)->generateFull();
        $this->assertStringContainsString("t: 'on';", $this->generated('requests/Direct'));

        $cache = json_decode(File::get(storage_path('framework/cache/typefinder/extractions.json')), true);
        foreach ([$direct, $viaTrait] as $file) {
            $dependencies = array_keys($cache['entries']['requests'][$file]['deps'] ?? []);
            $this->assertContains($enum, $dependencies);
            $this->assertNotContains($unrelated, $dependencies);
        }
    }
}
