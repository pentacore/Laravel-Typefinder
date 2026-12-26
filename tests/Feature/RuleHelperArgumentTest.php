<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Contracts\Validation\ParameterizedRule;
use Pentacore\Typefinder\Services\Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\Rules\MoreSharedRules;
use Tests\Fixtures\Rules\SharedRules;
use Tests\ScratchAppTestCase;

/**
 * A request-state branch whose value only configures a rule: passed on to a
 * rule object by a helper or a local variable (#420), the parameter of a
 * string rule (#422), an argument of a custom rule (#423), an argument of a
 * static helper of another class (#426).
 */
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
        $shared = '\\'.SharedRules::class;
        $more = '\\'.MoreSharedRules::class;
        $email = 'function email(?int $id): array { return ["required", "email", Rule::unique("t")->ignore($id)]; }';

        yield 'helper' => ['return ["a" => $this->email('.self::ID.')];', 'private '.$email];
        yield 'static helper' => ['return ["a" => self::email('.self::ID.')];', 'private static '.$email];
        yield 'named argument' => ['return ["a" => $this->email(id: '.self::ID.', type: "x")];', 'private function email(string $type, ?int $id): array { return ["string", Rule::unique("t", $type)->ignore($id)]; }'];
        yield 'helper of a helper' => ['return $this->profile('.self::ID.');', 'private function profile(?int $id): array { return ["a" => $this->email($id)]; } private '.$email];
        yield 'closure in a rule' => ['return ["a" => $this->email('.self::ID.')];', 'private function email(?int $id): array { return ["string", Rule::unique("t")->where(fn ($q) => $q->where("x", $id))]; }'];
        yield 'local variable' => ['$id = '.self::ID.'; return ["a" => ["string", Rule::unique("t")->ignore($id)]];', ''];
        yield 'local variable to a helper' => ['$id = '.self::ID.'; $same = $id; return ["a" => $this->email($same)];', 'private '.$email];

        yield 'variable assigned from itself' => ['$user = $user instanceof \stdClass ? $user : null; return ["a" => ["string", Rule::unique("t")->ignore($user?->id)]];', ''];
        yield 'parameter assigned from itself' => ['return ["a" => $this->email('.self::ID.')];', 'private function email(?int $id): array { $id = $id ?: null; return ["string", Rule::unique("t")->ignore($id)]; }'];

        yield 'rule parameter' => ['return ["a" => ["date", "after_or_equal:".($user ? $user->since : "2000-01-01")]];', ''];
        yield 'rule parameter in a rule string' => ['return ["a" => "required|string|max:".($user ? 5 : 10)."|min:1"];', ''];
        yield 'second rule parameter' => ['return ["a" => ["integer", "between:1,".($user ? 5 : 10)]];', ''];
        yield 'rule name as Laravel reads it' => ['return ["a" => ["date", "afterOrEqual:".($user ? $user->since : "2000-01-01")]];', ''];
        yield 'rule parameter in a variable' => ['$max = $user ? 5 : 10; return ["a" => ["string", "max:{$max}"]];', ''];
        yield 'rule parameter in a helper' => ['return ["a" => $this->since($user ? $user->since : "2000-01-01")];', 'private function since(string $date): array { return ["date", "after:".$date]; }'];

        yield 'variable with a pipe in a rule object' => ['$name = $user ? "a|b" : "c"; return ["a" => ["string", Rule::unique("t")->where("x", $name)]];', ''];

        yield 'custom rule' => ['return ["a" => ["string", new \Tests\Fixtures\Rules\FreeEmail('.self::ID.')]];', ''];
        yield 'custom rule in a helper' => ['return ["a" => $this->email('.self::ID.')];', 'private function email(?int $id): array { return ["string", new \Tests\Fixtures\Rules\FreeEmail($id)]; }'];
        yield 'static helper of another class' => ['return ["a" => '.$shared.'::owned('.self::ID.')];', ''];
        yield 'static helper of another class, spread' => ['$user = $user instanceof \stdClass ? $user : null; return ["b" => ["string"], ...'.$shared.'::fields($user?->id)];', ''];
        yield 'static helper inherited by another class' => ['return ["a" => '.$more.'::owned('.self::ID.')];', ''];
        yield 'rule of the older contract' => ['return ["a" => ["string", new \Illuminate\Validation\Rules\Can("edit", ['.self::ID.'])]];', ''];
    }

    #[DataProvider('choosing')]
    public function test_a_value_that_can_choose_rules_is_reported(string $rules, string $helpers): void
    {
        $this->assertStringContainsString('rules() branches on request state ($this->user())', $this->warnings($rules, $helpers));
    }

    /** @return iterable<string, array{string, string}> */
    public static function choosing(): iterable
    {
        $shared = '\\'.SharedRules::class;
        $more = '\\'.MoreSharedRules::class;
        $call = 'return $this->pick('.self::ID.');';

        yield 'condition in the helper' => [$call, 'private function pick(?int $id): array { return $id ? ["a" => "string"] : []; }'];
        yield 'rule and condition' => [$call, 'private function pick(?int $id): array { $r = ["a" => [Rule::unique("t")->ignore($id)]]; if ($id) { $r["b"] = "string"; } return $r; }'];
        yield 'copied in the helper' => [$call, 'private function pick(?int $id): array { $new = $id === null; return $new ? ["a" => "string"] : []; }'];
        yield 'func_get_args()' => [$call, 'private function pick(?int $id): array { return func_get_args()[0] ? ["a" => "string"] : []; }'];
        yield 'variadic' => [$call, 'private function pick(?int ...$ids): array { return ["a" => [Rule::unique("t")->ignore($ids[0])]]; }'];
        yield 'recursive helper' => [$call, 'private function pick(?int $id, int $n = 0): array { return $n > 0 ? ["a" => "string"] : $this->pick($id, 1); }'];
        yield 'enum cases' => [$call, 'private function pick(?int $id): array { return ["a" => [Rule::enum(\Pentacore\None::class)->only($id)]]; }'];
        yield 'condition in a static helper of another class' => ['return '.$shared.'::pick('.self::ID.');', ''];
        yield 'condition in a static helper another class overrides' => ['return '.$more.'::fields('.self::ID.');', ''];
        yield 'values of in in a static helper of another class' => ['return ["a" => '.$shared.'::oneOf($user ? "x,y" : "x")];', ''];
        yield 'static method another class does not declare' => ['return ["a" => '.$shared.'::missing('.self::ID.')];', ''];
        yield 'condition of Rule::when()' => ['return ["a" => ["string", Rule::when($user ? true : false, ["integer"])]];', ''];
        yield 'values of Rule::in()' => ['return ["a" => [Rule::in($user ? ["x"] : ["y"])]];', ''];
        yield 'method of another object' => ['return app("config")->get('.self::ID.', []);', ''];
        yield 'assigned in the argument' => ['$r = ["a" => $this->email($u = $user ? 1 : null)]; if ($u) { $r["b"] = "string"; } return $r;', 'private function email(?int $id): array { return [Rule::unique("t")->ignore($id)]; }'];
        yield 'assigned in a condition' => ['if ($u = $this->user()) { return ["a" => "string"]; } return [];', ''];
        yield 'assigned from itself and used' => ['$user = $user instanceof \stdClass ? $user : null; return $user ? ["a" => "string"] : [];', ''];
        yield 'copied while assigned from itself' => ['$user = ($known = $user) ? $user : null; $r = ["a" => [Rule::unique("t")->ignore($user)]]; if ($known) { $r["b"] = "string"; } return $r;', ''];

        yield 'values of in' => ['return ["a" => ["string", "in:".($user ? "x,y" : "x")]];', ''];
        yield 'keys of array' => ['return ["a" => ["array:".($user ? "x,y" : "x")]];', ''];
        yield 'key of confirmed' => ['return ["a" => ["string", "confirmed:".($user ? "b" : "c")]];', ''];
        yield 'condition of required_if' => ['return ["a" => ["string", "required_if:".($user ? "b,1" : "c,1")]];', ''];
        yield 'values of in after another rule' => ['return ["a" => "max:5|in:".($user ? "x,y" : "x")];', ''];
        yield 'rule after a parameter' => ['return ["a" => "max:".($user ? "5|integer" : "5|string")];', ''];
        yield 'rule after a parameter in a variable' => ['$max = $user ? "5|integer" : "5"; return ["a" => "max:".$max];', ''];
        yield 'rule after a parameter in a copied variable' => ['$max = $user ? "5|integer" : "5"; $same = $max; return ["a" => "max:{$same}"];', ''];
        yield 'rule after a parameter in a helper' => ['return ["a" => $this->max($user ? "5|integer" : "5")];', 'private function max(string $max): string { return "max:".$max; }'];
        yield 'rule after a parameter in a variable to a helper' => ['$max = $user ? "5|integer" : "5"; return ["a" => $this->max($max)];', 'private function max(string $max): string { return "max:".$max; }'];
        yield 'rule name' => ['return ["a" => ["string", ($user ? "in:" : "max:")."5"]];', ''];
        yield 'rule parameter or another rule' => ['return ["a" => $user ? "after:".$user->since : "integer"];', ''];
        yield 'assigned in a rule parameter' => ['$r = ["a" => "max:".($max = $user ? 5 : 10)]; if ($max > 5) { $r["b"] = "string"; } return $r;', ''];

        yield 'enum rule object' => ['return ["a" => [new \Tests\Fixtures\Rules\NarrowedEnum($user ? \Pentacore\One::class : \Pentacore\Two::class)]];', ''];
        if (interface_exists(ParameterizedRule::class)) {
            yield 'parameterized rule object' => ['return ["a" => [new \Tests\Fixtures\Rules\NamedRule($user ? "string" : "integer")]];', ''];
        }

        yield 'in rule object' => ['return ["a" => [new \Illuminate\Validation\Rules\In($user ? ["x"] : ["y"])]];', ''];
        yield 'assigned in a custom rule' => ['$r = ["a" => [new \Tests\Fixtures\Rules\FreeEmail($known = $user ? 1 : null)]]; if ($known) { $r["b"] = "string"; } return $r;', ''];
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
