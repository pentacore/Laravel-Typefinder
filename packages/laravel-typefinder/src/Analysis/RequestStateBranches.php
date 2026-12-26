<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Analysis;

use Illuminate\Contracts\Validation\InvokableRule;
use Illuminate\Contracts\Validation\ParameterizedRule;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\AnyOf;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Switch_;
use PhpParser\NodeFinder;
use ReflectionClass;

/**
 * Finds the request state a form request's `rules()` branches on: the
 * `$this->…` and `request()` / `auth()` reads in the condition of an `if`,
 * a ternary, a `match` or a `switch`, or in a local variable used in one.
 * Typefinder calls `rules()` with no route, user or input, so such a
 * `rules()` is typed from one branch only.
 *
 * A branch that only configures a rule is left out (#277): one in the
 * arguments of `Rule::unique()` / `Rule::exists()`, `new Unique()` /
 * `new Exists()`, a custom rule (`new FreeEmail()`, #423), or a method
 * chained on a rule built by a static call or `new` (`->where()`,
 * `->ignore()`, `->min()`), or one in the parameter of a string rule
 * (`'after:'.…`, #422). These cannot change the keys or the type, except
 * `->only()` / `->except()`, which narrow an enum rule, and the parameters of
 * a rule like `in:`. The same goes for a value that is only passed on to such
 * a place, by a local variable or by a helper method it is an argument of
 * (#420), also a static one of another class (#426).
 *
 * Reports only branches in the `rules()` method itself. Never evaluates
 * anything.
 */
final class RequestStateBranches
{
    private const array STATE_FUNCTIONS = ['request', 'auth', 'route'];

    /** Rules whose arguments name a table, column or ID, never a type. */
    private const array DATABASE_RULES = ['unique', 'exists'];

    /** Contracts of a custom rule, whose type Typefinder does not read. */
    private const array CUSTOM_RULES = [ValidationRule::class, Rule::class, InvokableRule::class];

    /** Rules of those contracts whose constructor arguments decide the type. */
    private const array TYPED_RULES = [Enum::class, In::class, AnyOf::class, ParameterizedRule::class];

    /**
     * String rules whose parameters bound or look up the value, and so change
     * no key and no type, unlike those of `in`, `array` or `required_if`.
     */
    private const array PARAMETER_RULES = [
        'after', 'after_or_equal', 'before', 'before_or_equal', 'date_equals', 'date_format',
        'min', 'max', 'size', 'between', 'gt', 'gte', 'lt', 'lte', 'multiple_of',
        'digits', 'digits_between', 'min_digits', 'max_digits', 'decimal',
        'regex', 'not_regex', 'starts_with', 'ends_with', 'doesnt_start_with', 'doesnt_end_with',
        'unique', 'exists', 'same', 'different', 'not_in', 'in_array',
        'mimes', 'mimetypes', 'extensions', 'dimensions',
    ];

    /** Chained methods whose arguments narrow the type (an enum rule's cases). */
    private const array NARROWING_METHODS = ['only', 'except'];

    /** Functions that read a variable without naming it. */
    private const array VARIABLE_FUNCTIONS = ['compact', 'extract', 'get_defined_vars', 'func_get_args', 'func_get_arg'];

    /**
     * @param  ReflectionClass<object>  $request
     * @return list<string> the reads, as `$this->route()` / `request()`
     */
    public static function in(ReflectionClass $request): array
    {
        if (! $request->hasMethod('rules')) {
            return [];
        }

        $rules = $request->getMethod('rules');
        $method = QueryRuleKeys::methodNode($rules);

        if (! $method instanceof ClassMethod || $method->stmts === null) {
            return [];
        }

        $finder = new NodeFinder;
        $conditions = [];
        $configuring = self::configuring($method->stmts, $request, $rules->getDeclaringClass(), []);

        foreach ($finder->find($method->stmts, static fn (Node $node): bool => $node instanceof If_ || $node instanceof ElseIf_ || $node instanceof Ternary || $node instanceof Match_ || $node instanceof Switch_) as $branch) {
            /** @var If_|ElseIf_|Ternary|Match_|Switch_ $branch */
            if (isset($configuring[spl_object_id($branch)])) {
                continue;
            }

            $conditions[] = $branch->cond;

            if ($branch instanceof Match_) {
                foreach ($branch->arms as $arm) {
                    array_push($conditions, ...($arm->conds ?? []));
                }
            }

            if ($branch instanceof Switch_) {
                array_push($conditions, ...array_filter(array_column($branch->cases, 'cond')));
            }
        }

        /** @var array<string, list<Expr>> $assigned what each local variable is assigned */
        $assigned = [];

        /** @var Assign $assign */
        foreach ($finder->findInstanceOf($method->stmts, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && is_string($assign->var->name)) {
                $assigned[$assign->var->name][] = $assign->expr;
            }
        }

        $reads = [];

        while (($condition = array_shift($conditions)) !== null) {
            foreach ($finder->find($condition, static fn (Node $node): bool => ! isset($configuring[spl_object_id($node)])) as $node) {
                if (self::isStateRead($node)) {
                    $reads[] = self::describe($node);
                } elseif ($node instanceof Variable && is_string($node->name) && isset($assigned[$node->name])) {
                    // Once per variable, so one assigned from itself ends (#324).
                    array_push($conditions, ...$assigned[$node->name]);
                    unset($assigned[$node->name]);
                }
            }
        }

        return array_values(array_unique($reads));
    }

    /**
     * The nodes of a method body whose value only configures a rule object,
     * by object ID.
     *
     * @param  array<Node>  $stmts
     * @param  ReflectionClass<object>  $class  the class the method is called on
     * @param  ReflectionClass<object>  $owner  the class that declares it
     * @param  array<string, true>  $seen  helper parameters being read, so recursion ends
     * @return array<int, true>
     */
    private static function configuring(array $stmts, ReflectionClass $class, ReflectionClass $owner, array $seen): array
    {
        $finder = new NodeFinder;
        $configuring = [];
        $mark = static function (array $nodes) use ($finder, &$configuring): void {
            foreach ($finder->find($nodes, static fn (): bool => true) as $node) {
                $configuring[spl_object_id($node)] = true;
            }
        };

        /** @var list<MethodCall|NullsafeMethodCall|StaticCall|New_> $calls */
        $calls = $finder->find($stmts, self::configuresRule(...));

        foreach ($calls as $call) {
            $mark($call->getArgs());
        }

        /** @var list<New_> $calls */
        $calls = $finder->find($stmts, self::isCustomRule(...));
        $parameters = array_merge(...self::ruleParameters($stmts));
        $values = array_merge($parameters, ...array_map(static fn (New_ $new): array => $new->getArgs(), $calls));
        /** @var array<string, true> $written the variables whose text can end up in a rule string */
        $written = self::variablesIn($parameters);

        foreach ($values as $value) {
            // A variable assigned in the value can be used elsewhere.
            if (! $finder->findFirstInstanceOf($value, Assign::class) instanceof Assign) {
                $mark([$value]);
            }
        }

        /** @var list<MethodCall|StaticCall> $calls */
        $calls = $finder->find($stmts, static fn (Node $node): bool => ($node instanceof MethodCall || $node instanceof StaticCall) && $node->name instanceof Identifier && ! $node->isFirstClassCallable());

        foreach ($calls as $call) {
            $target = QueryRuleKeys::calledClass($call, $class, $owner) ?? self::staticHelperClass($call);

            foreach ($target instanceof ReflectionClass ? $call->getArgs() : [] as $position => $arg) {
                // A variable assigned in the argument can be used after the call.
                if (! $finder->findFirstInstanceOf($arg, Assign::class) instanceof Assign && ! self::addsRule([$arg]) && self::argumentConfigures($target, $call, $arg, $position, $seen)) {
                    $mark([$arg]);
                    $written += self::variablesIn([$arg]);
                }
            }
        }

        /** @var array<string, list<Expr>> $assigned what each local variable is assigned, in statements of its own */
        $assigned = [];

        /** @var Expression $statement */
        foreach ($finder->findInstanceOf($stmts, Expression::class) as $statement) {
            if ($statement->expr instanceof Assign && $statement->expr->var instanceof Variable && is_string($statement->expr->var->name)) {
                $assigned[$statement->expr->var->name][] = $statement->expr->expr;
            }
        }

        // Again after each variable found, as another may be assigned to it.
        do {
            $found = array_find_key($assigned, static fn (array $values, string $name): bool => (! isset($written[$name]) || ! self::addsRule($values))
                && self::onlyConfigures($stmts, $name, $configuring + self::ownUses($name, $values)));

            if ($found !== null) {
                $mark($assigned[$found]);
                $written += isset($written[$found]) ? self::variablesIn($assigned[$found]) : [];
                unset($assigned[$found]);
            }
        } while ($found !== null);

        return $configuring;
    }

    /**
     * The uses of a variable in the values it is assigned itself, by object
     * ID (`$user = $user instanceof User ? $user : null`). They matter only
     * where the variable is used elsewhere (#424).
     *
     * @param  list<Expr>  $values
     * @return array<int, true>
     */
    private static function ownUses(string $variable, array $values): array
    {
        $finder = new NodeFinder;
        $uses = [];

        foreach ($values as $value) {
            // Another variable assigned in the value can carry it elsewhere.
            if ($finder->findFirstInstanceOf($value, Assign::class) instanceof Assign) {
                continue;
            }

            foreach ($finder->find($value, static fn (Node $node): bool => $node instanceof Variable && $node->name === $variable) as $use) {
                $uses[spl_object_id($use)] = true;
            }
        }

        return $uses;
    }

    /**
     * The expressions that supply the parameters of a string rule of
     * {@see self::PARAMETER_RULES}, as in `'max:'.$max` and `"max:{$max}"`.
     *
     * @param  array<Node>  $stmts
     * @return list<list<Expr>> per string
     */
    private static function ruleParameters(array $stmts): array
    {
        $finder = new NodeFinder;
        $parameters = [];
        $inner = [];

        // The outermost concatenation comes first, and has the whole string.
        foreach ($finder->find($stmts, static fn (Node $node): bool => $node instanceof Concat || $node instanceof InterpolatedString) as $string) {
            if (isset($inner[spl_object_id($string)])) {
                continue;
            }

            $parts = $string instanceof InterpolatedString ? $string->parts : [];

            for ($left = $string; $left instanceof Concat; $left = $left->left) {
                $inner[spl_object_id($left)] = true;
                array_unshift($parts, $left->right);

                if (! $left->left instanceof Concat) {
                    array_unshift($parts, $left->left);
                }
            }

            $text = '';
            $found = [];

            foreach ($parts as $part) {
                if ($part instanceof String_ || $part instanceof InterpolatedStringPart) {
                    $text .= $part->value;
                } elseif (self::isParameterOf($text, $part)) {
                    $found[] = $part;
                }
            }

            $parameters[] = $found;
        }

        return $parameters;
    }

    /**
     * Whether an expression written after `$text` in a rule string is (part
     * of) a parameter that changes no type.
     */
    private static function isParameterOf(string $text, Expr $expr): bool
    {
        // The rule the expression is in: `required|max:` is in `max`.
        $rule = explode(':', substr((string) strrchr('|'.$text, '|'), 1), 2);

        return isset($rule[1])
            && in_array(Str::snake(Str::studly(trim($rule[0]))), self::PARAMETER_RULES, true)
            && ! self::addsRule([$expr]);
    }

    /**
     * Whether text written into a rule string can add a rule to it, as in
     * `'max:'.($x ? '5|integer' : '5')`.
     *
     * @param  list<Node>  $nodes
     */
    private static function addsRule(array $nodes): bool
    {
        return new NodeFinder()->findFirst($nodes, static fn (Node $node): bool => ($node instanceof String_ || $node instanceof InterpolatedStringPart) && str_contains($node->value, '|')) instanceof Node;
    }

    /**
     * @param  list<Node>  $nodes
     * @return array<string, true> by name
     */
    private static function variablesIn(array $nodes): array
    {
        $names = [];

        foreach (new NodeFinder()->findInstanceOf($nodes, Variable::class) as $variable) {
            if (is_string($variable->name)) {
                $names[$variable->name] = true;
            }
        }

        return $names;
    }

    /**
     * Whether the node builds a custom rule, whose constructor arguments
     * cannot change the type (#423).
     */
    private static function isCustomRule(Node $node): bool
    {
        if (! $node instanceof New_ || ! $node->class instanceof Name) {
            return false;
        }

        $class = $node->class->toString();
        $isA = static fn (string $type): bool => is_a($class, $type, true);

        return array_any(self::CUSTOM_RULES, $isA) && ! array_any(self::TYPED_RULES, $isA);
    }

    /**
     * The other class a static helper is called on (`PostRules::owned($id)`,
     * #426).
     *
     * @return ?ReflectionClass<object>
     */
    private static function staticHelperClass(MethodCall|StaticCall $call): ?ReflectionClass
    {
        if (! $call instanceof StaticCall || ! $call->class instanceof Name || $call->class->isSpecialClassName() || ! class_exists($call->class->toString())) {
            return null;
        }

        $class = new ReflectionClass($call->class->toString());
        $name = $call->name instanceof Identifier ? $call->name->toString() : '';

        // An instance method named by its class runs on the caller's `$this`.
        return $class->hasMethod($name) && $class->getMethod($name)->isStatic() ? $class : null;
    }

    /**
     * Whether a helper method only configures rule objects with an argument.
     *
     * @param  ReflectionClass<object>  $target  the class the helper is called on
     * @param  array<string, true>  $seen
     */
    private static function argumentConfigures(ReflectionClass $target, MethodCall|StaticCall $call, Arg $arg, int $position, array $seen): bool
    {
        $name = $call->name instanceof Identifier ? $call->name->toString() : '';

        if ($arg->unpack || ! $target->hasMethod($name)) {
            return false;
        }

        $method = $target->getMethod($name);
        $node = QueryRuleKeys::methodNode($method);
        $parameter = array_find(
            $node->params ?? [],
            static fn (Param $param, int $index): bool => $arg->name instanceof Identifier
                ? $param->var instanceof Variable && $param->var->name === $arg->name->toString()
                : $index === $position,
        );

        if ($node?->stmts === null || ! $parameter instanceof Param || $parameter->variadic || $parameter->byRef
            || ! $parameter->var instanceof Variable || ! is_string($parameter->var->name)) {
            return false;
        }

        $owner = $method->getDeclaringClass();
        $id = strtolower($owner->getName().'::'.$name).'$'.$parameter->var->name;

        if (isset($seen[$id])) {
            return false;
        }

        return self::onlyConfigures($node->stmts, $parameter->var->name, self::configuring($node->stmts, $target, $owner, [...$seen, $id => true]));
    }

    /**
     * Whether every use of a variable is in a node that only configures a
     * rule object.
     *
     * @param  array<Node>  $stmts
     * @param  array<int, true>  $configuring
     */
    private static function onlyConfigures(array $stmts, string $variable, array $configuring): bool
    {
        $finder = new NodeFinder;
        $targets = [];

        /** @var Assign $assign */
        foreach ($finder->findInstanceOf($stmts, Assign::class) as $assign) {
            $targets[spl_object_id($assign->var)] = true;
        }

        return ! $finder->findFirst($stmts, static fn (Node $node): bool => match (true) {
            $node instanceof Variable => ! is_string($node->name)
                || $node->name === $variable && ! isset($configuring[spl_object_id($node)]) && ! isset($targets[spl_object_id($node)]),
            $node instanceof FuncCall => $node->name instanceof Name && in_array($node->name->toLowerString(), self::VARIABLE_FUNCTIONS, true),
            default => false,
        }) instanceof Node;
    }

    /**
     * Whether the node is a call whose arguments only configure a rule object.
     */
    private static function configuresRule(Node $node): bool
    {
        if ($node instanceof StaticCall) {
            return $node->class instanceof Name
                && $node->class->getLast() === 'Rule'
                && $node->name instanceof Identifier
                && in_array($node->name->toLowerString(), self::DATABASE_RULES, true);
        }

        if ($node instanceof New_) {
            return $node->class instanceof Name
                && in_array(strtolower($node->class->getLast()), self::DATABASE_RULES, true);
        }

        if (! $node instanceof MethodCall && ! $node instanceof NullsafeMethodCall) {
            return false;
        }

        if ($node->name instanceof Identifier && in_array($node->name->toLowerString(), self::NARROWING_METHODS, true)) {
            return false;
        }

        $root = $node->var;
        while ($root instanceof MethodCall || $root instanceof NullsafeMethodCall) {
            $root = $root->var;
        }

        return $root instanceof StaticCall || $root instanceof New_;
    }

    private static function isStateRead(Node $node): bool
    {
        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch) {
            return $node->var instanceof Variable && $node->var->name === 'this';
        }

        return $node instanceof FuncCall
            && $node->name instanceof Name
            && in_array($node->name->toLowerString(), self::STATE_FUNCTIONS, true);
    }

    private static function describe(Expr $read): string
    {
        if ($read instanceof FuncCall) {
            return $read->name instanceof Name ? $read->name->toString().'()' : 'a function call';
        }

        /** @var MethodCall|NullsafeMethodCall|PropertyFetch|NullsafePropertyFetch $read */
        $name = $read->name instanceof Identifier ? $read->name->toString() : '…';
        $isCall = $read instanceof MethodCall || $read instanceof NullsafeMethodCall;

        return '$this->'.$name.($isCall ? '()' : '');
    }
}
