<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Analysis;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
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
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Switch_;
use PhpParser\NodeFinder;
use ReflectionClass;

/**
 * Finds the request state a form request's `rules()` branches on: the
 * `$this->…` and `request()` / `auth()` reads in the condition of an `if`,
 * a ternary, a `match` or a `switch`, or in a local variable used in one. Typefinder calls `rules()` with no route, user or
 * input, so such a `rules()` is typed from one branch only.
 *
 * A branch that only configures a rule object is left out (#277): one in
 * the arguments of `Rule::unique()` / `Rule::exists()`, `new Unique()` /
 * `new Exists()`, or a method chained on a rule built by a static call or
 * `new` (`->where()`, `->ignore()`, `->min()`). Such arguments cannot change
 * the keys or the type, except `->only()` / `->except()`, which narrow an
 * enum rule.
 *
 * Reads only the `rules()` method itself. Never evaluates anything.
 */
final class RequestStateBranches
{
    private const array STATE_FUNCTIONS = ['request', 'auth', 'route'];

    /** Rules whose arguments name a table, column or ID, never a type. */
    private const array DATABASE_RULES = ['unique', 'exists'];

    /** Chained methods whose arguments narrow the type (an enum rule's cases). */
    private const array NARROWING_METHODS = ['only', 'except'];

    /**
     * @param  ReflectionClass<object>  $request
     * @return list<string> the reads, as `$this->route()` / `request()`
     */
    public static function in(ReflectionClass $request): array
    {
        if (! $request->hasMethod('rules')) {
            return [];
        }

        $method = QueryRuleKeys::methodNode($request->getMethod('rules'));

        if (! $method instanceof ClassMethod || $method->stmts === null) {
            return [];
        }

        $finder = new NodeFinder;
        $conditions = [];
        $configuring = [];

        /** @var list<MethodCall|NullsafeMethodCall|StaticCall|New_> $calls */
        $calls = $finder->find($method->stmts, self::configuresRule(...));

        foreach ($calls as $call) {
            foreach ($finder->find($call->getArgs(), static fn (): bool => true) as $inner) {
                $configuring[spl_object_id($inner)] = true;
            }
        }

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
