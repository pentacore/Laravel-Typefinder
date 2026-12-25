<?php

declare(strict_types=1);

namespace Tests\Feature;

use Pentacore\Typefinder\Services\Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ScratchAppTestCase;

/** #420: a request-state branch whose value a helper or a local variable only passes on to a rule object. */
final class RuleHelperArgumentTest extends ScratchAppTestCase
{
    private const string ID = '$user instanceof \stdClass ? $user->id : null';

    #[DataProvider('harmless')]
    public function test_a_value_that_only_configures_a_rule_is_not_reported(string $rules, string $helpers): void
    {
        $this->assertStringNotContainsString('request state', $this->warnings($rules, $helpers));
    }

    /** @return iterable<string, array{string, string}> */
    public static function harmless(): iterable
    {
        $email = 'function email(?int $id): array { return ["required", "email", Rule::unique("t")->ignore($id)]; }';

        yield 'helper' => ['return ["a" => $this->email('.self::ID.')];', 'private '.$email];
        yield 'static helper' => ['return ["a" => self::email('.self::ID.')];', 'private static '.$email];
        yield 'named argument' => ['return ["a" => $this->email(id: '.self::ID.', type: "x")];', 'private function email(string $type, ?int $id): array { return ["string", Rule::unique("t", $type)->ignore($id)]; }'];
        yield 'helper of a helper' => ['return $this->profile('.self::ID.');', 'private function profile(?int $id): array { return ["a" => $this->email($id)]; } private '.$email];
        yield 'closure in a rule' => ['return ["a" => $this->email('.self::ID.')];', 'private function email(?int $id): array { return ["string", Rule::unique("t")->where(fn ($q) => $q->where("x", $id))]; }'];
        yield 'local variable' => ['$id = '.self::ID.'; return ["a" => ["string", Rule::unique("t")->ignore($id)]];', ''];
        yield 'local variable to a helper' => ['$id = '.self::ID.'; $same = $id; return ["a" => $this->email($same)];', 'private '.$email];
    }

    #[DataProvider('choosing')]
    public function test_a_value_that_can_choose_rules_is_reported(string $rules, string $helpers): void
    {
        $this->assertStringContainsString('rules() branches on request state ($this->user())', $this->warnings($rules, $helpers));
    }

    /** @return iterable<string, array{string, string}> */
    public static function choosing(): iterable
    {
        $call = 'return $this->pick('.self::ID.');';

        yield 'condition in the helper' => [$call, 'private function pick(?int $id): array { return $id ? ["a" => "string"] : []; }'];
        yield 'rule and condition' => [$call, 'private function pick(?int $id): array { $r = ["a" => [Rule::unique("t")->ignore($id)]]; if ($id) { $r["b"] = "string"; } return $r; }'];
        yield 'copied in the helper' => [$call, 'private function pick(?int $id): array { $new = $id === null; return $new ? ["a" => "string"] : []; }'];
        yield 'func_get_args()' => [$call, 'private function pick(?int $id): array { return func_get_args()[0] ? ["a" => "string"] : []; }'];
        yield 'variadic' => [$call, 'private function pick(?int ...$ids): array { return ["a" => [Rule::unique("t")->ignore($ids[0])]]; }'];
        yield 'recursive helper' => [$call, 'private function pick(?int $id, int $n = 0): array { return $n > 0 ? ["a" => "string"] : $this->pick($id, 1); }'];
        yield 'enum cases' => [$call, 'private function pick(?int $id): array { return ["a" => [Rule::enum(\Pentacore\None::class)->only($id)]]; }'];
        yield 'method of another object' => ['return app("config")->get('.self::ID.', []);', ''];
        yield 'assigned in the argument' => ['$r = ["a" => $this->email($u = $user ? 1 : null)]; if ($u) { $r["b"] = "string"; } return $r;', 'private function email(?int $id): array { return [Rule::unique("t")->ignore($id)]; }'];
        yield 'assigned in a condition' => ['if ($u = $this->user()) { return ["a" => "string"]; } return [];', ''];
        yield 'local variable used twice' => ['$id = '.self::ID.'; return $id ? ["a" => [Rule::unique("t")->ignore($id)]] : [];', ''];
    }

    private function warnings(string $rules, string $helpers): string
    {
        // A method is found by its line, so each has its own.
        $helpers = str_replace('private ', "\nprivate ", $helpers);
        $this->write('Requests/Helped', "use Illuminate\Validation\Rule;\nclass __CLASS extends \Illuminate\Foundation\Http\FormRequest { public function rules(): array { \$user = \$this->user(); {$rules} } {$helpers} }");

        return implode("\n", app(Generator::class)->generateFull()->warnings);
    }
}
