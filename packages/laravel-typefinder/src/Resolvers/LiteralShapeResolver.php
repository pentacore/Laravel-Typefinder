<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Resolvers;

use Illuminate\Http\Resources\Json\JsonResource;
use Pentacore\Typefinder\Analysis\ReturnedArray;
use Pentacore\Typefinder\Analysis\ReturnedArrayReader;
use Pentacore\Typefinder\Analysis\ReturnedPart;
use Pentacore\Typefinder\Support\GeneratedClasses;
use Pentacore\Typefinder\Support\ParsedSource;
use Pentacore\Typefinder\Support\ResourceList;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use ReflectionClass;

/**
 * The shape of a resource whose own `toArray()` returns only literal-key
 * arrays, read from those keys: the last tier, for a resource with no
 * attribute, no PHPDoc shape and no model match. Null when any return holds
 * something else (a spread, a helper call, a computed key), so the resource
 * is skipped as before.
 *
 * Keys are optional when conditional (`when*()`, `whenLoaded()`,
 * `mergeWhen()`, …) or missing from another return. A value is typed where
 * that is cheap and certain, else `unknown`:
 *  - scalar literals and casts;
 *  - `new X(…)` and `X::make(…)` (`X`), `X::collection(…)` ({@see ResourceList}), for a
 *    resource X that gets a generated type;
 *  - `$this->col` / `$this->resource->col` when the class docblock names a
 *    generated model with `@mixin` (`Model['col']`, `unknown` when the model
 *    type has no such column);
 *  - a nested literal array (an object, by the same rules; `never[]` when empty);
 *  - the value of `when()`, `unless()`, `whenLoaded()` and friends, or that
 *    or their default when they have one.
 */
final readonly class LiteralShapeResolver
{
    /** Zero-based position of the value of each conditional helper. */
    private const array VALUE_POSITION = [
        'when' => 1,
        'unless' => 1,
        'whenloaded' => 1,
        'whencounted' => 1,
        'whenhas' => 1,
        'whennotnull' => 0,
        'whennull' => 0,
        'whenappended' => 1,
    ];

    private const array UNKNOWN = ['kind' => 'ts', 'ts' => 'unknown'];

    private ReturnedArrayReader $reader;

    private ShapeComposer $composer;

    public function __construct(private GeneratedClasses $classes)
    {
        $this->reader = new ReturnedArrayReader;
        $this->composer = new ShapeComposer;
    }

    /**
     * @param  ReflectionClass<object>  $resource
     * @return ?array<string, mixed> an `object` node
     */
    public function resolve(ReflectionClass $resource): ?array
    {
        if ($resource->isAbstract() || ! $resource->isSubclassOf(JsonResource::class)) {
            return null;
        }

        $file = $resource->getFileName();
        $source = $file === false ? null : ParsedSource::forFile($file);
        $method = $source?->methodNode($resource->getName(), 'toArray');

        if (! $source instanceof ParsedSource || ! $method instanceof ClassMethod) {
            return null;
        }

        return $this->shapeOf($this->reader->returns($method), $this->mixinModel($resource->getName(), $source));
    }

    /**
     * @param  list<ReturnedArray>  $returns
     * @return ?array<string, mixed>
     */
    private function shapeOf(array $returns, ?string $model): ?array
    {
        $composed = $this->composer->compose(
            $returns,
            static fn (ReturnedPart $part): ?array => null,
            fn (ReturnedPart $part): array => $part->value instanceof Expr ? $this->valueType($part->value, $model) : self::UNKNOWN,
            literalOnly: true,
        );

        return $composed === null ? null : $composed['type'];
    }

    /**
     * @return array<string, mixed>
     */
    private function valueType(Expr $value, ?string $model): array
    {
        return match (true) {
            $value instanceof String_, $value instanceof InterpolatedString, $value instanceof Cast\String_ => $this->ts('string'),
            $value instanceof Int_, $value instanceof Float_, $value instanceof Cast\Int_, $value instanceof Cast\Double => $this->ts('number'),
            $value instanceof Cast\Bool_ => $this->ts('boolean'),
            $value instanceof ConstFetch => $this->constant($value),
            // `[]` in the JSON, not `{}` (#340).
            $value instanceof Array_ && $value->items === [] => $this->ts('never[]'),
            $value instanceof Array_ => $this->shapeOf([$this->reader->read($value)], $model) ?? self::UNKNOWN,
            $value instanceof New_ => $value->class instanceof Name ? $this->nestedResource($value->class->toString(), $value->args, $model) : self::UNKNOWN,
            $value instanceof StaticCall => $this->staticCall($value, $model),
            $value instanceof PropertyFetch => $this->property($value, $model),
            $value instanceof MethodCall => $this->conditionalValue($value, $model),
            default => self::UNKNOWN,
        };
    }

    /** @return array<string, mixed> */
    private function constant(ConstFetch $value): array
    {
        return match ($value->name->toLowerString()) {
            'true', 'false' => $this->ts('boolean'),
            'null' => $this->ts('null'),
            default => self::UNKNOWN,
        };
    }

    /** @return array<string, mixed> */
    private function staticCall(StaticCall $call, ?string $model): array
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier) {
            return self::UNKNOWN;
        }

        return match ($call->name->toLowerString()) {
            'make' => $this->nestedResource($call->class->toString(), $call->args, $model),
            'collection' => ($resource = $this->resource($call->class->toString())) === self::UNKNOWN
                ? self::UNKNOWN
                : ResourceList::of($resource['fqcn'], $resource['fqcn']),
            default => self::UNKNOWN,
        };
    }

    /** @return array<string, mixed> */
    private function resource(string $fqcn): array
    {
        return in_array(strtolower($fqcn), ['self', 'static', 'parent'], true) || ! $this->classes->isResource($fqcn)
            ? self::UNKNOWN
            : ['kind' => 'resource', 'fqcn' => ltrim($fqcn, '\\')];
    }

    /**
     * One resource over a value. Laravel sends null when the value is null,
     * as a relation to one model that is loaded and empty is (#337).
     *
     * @param  array<array-key, Node>  $args
     * @return array<string, mixed>
     */
    private function nestedResource(string $fqcn, array $args, ?string $model): array
    {
        $type = $this->resource($fqcn);
        $wrapped = ($args[0] ?? null) instanceof Arg ? $args[0]->value : null;

        if ($wrapped instanceof MethodCall) {
            return $this->orEmptyRelation($type, $wrapped, $model);
        }

        $property = $wrapped instanceof PropertyFetch ? $this->property($wrapped, $model) : self::UNKNOWN;

        return $property === self::UNKNOWN ? $type : $this->orNull($type, $model, $property['name'], false);
    }

    /**
     * The type, or null when the call is a `whenLoaded()` of a relation that
     * may be empty.
     *
     * @param  array<string, mixed>  $type
     * @return array<string, mixed>
     */
    private function orEmptyRelation(array $type, MethodCall $call, ?string $model): array
    {
        $relation = ($call->args[0] ?? null) instanceof Arg ? $call->args[0]->value : null;

        if (! $call->var instanceof Variable || $call->var->name !== 'this'
            || ! $call->name instanceof Identifier || $call->name->toLowerString() !== 'whenloaded'
            || ! $relation instanceof String_) {
            return $type;
        }

        // Not known to be to one model or to many: a list suggests many.
        $isList = ($type['of'][0] ?? $type)['kind'] === 'array';

        return $this->orNull($type, $model, $relation->value, ! $isList);
    }

    /**
     * @param  array<string, mixed>  $type
     * @param  bool  $assumed  whether it may be null when the relation is not in the model's type
     * @return array<string, mixed>
     */
    private function orNull(array $type, ?string $model, string $relation, bool $assumed): array
    {
        return $type === self::UNKNOWN ? $type : ['kind' => 'union', 'of' => [
            $type,
            ['kind' => 'emptyRelation', 'fqcn' => $model, 'name' => $relation, 'assumed' => $assumed],
        ]];
    }

    /**
     * `$this->col` or `$this->resource->col` of a `@mixin` model.
     *
     * @return array<string, mixed>
     */
    private function property(PropertyFetch $fetch, ?string $model): array
    {
        if ($model === null || ! $fetch->name instanceof Identifier) {
            return self::UNKNOWN;
        }

        $object = $fetch->var;

        if ($object instanceof PropertyFetch
            && $object->name instanceof Identifier
            && $object->name->toString() === 'resource') {
            $object = $object->var;
        }

        return $object instanceof Variable && $object->name === 'this'
            ? ['kind' => 'property', 'fqcn' => $model, 'name' => $fetch->name->toString()]
            : self::UNKNOWN;
    }

    /**
     * The value of `$this->when($c, $value)` and its friends (an arrow
     * function's body); the key is already optional. With a default the key
     * is always there, as either of the two (#332).
     *
     * @return array<string, mixed>
     */
    private function conditionalValue(MethodCall $call, ?string $model): array
    {
        if (! $call->var instanceof Variable || $call->var->name !== 'this' || ! $call->name instanceof Identifier) {
            return self::UNKNOWN;
        }

        $position = self::VALUE_POSITION[$call->name->toLowerString()] ?? null;
        $arg = $position === null ? null : ($call->args[$position] ?? null);

        if (! $arg instanceof Arg || $arg->unpack || $arg->name instanceof Identifier) {
            return self::UNKNOWN;
        }

        $type = $this->orEmptyRelation($this->valueType($this->unwrap($arg->value), $model), $call, $model);
        $default = $this->reader->defaultValue($call);

        if (! $default instanceof Expr) {
            return $type;
        }

        $defaultType = $this->valueType($this->unwrap($default), $model);

        return match (true) {
            $type === $defaultType => $type,
            $type === self::UNKNOWN, $defaultType === self::UNKNOWN => self::UNKNOWN,
            default => ['kind' => 'union', 'of' => [$type, $defaultType]],
        };
    }

    private function unwrap(Expr $value): Expr
    {
        return $value instanceof ArrowFunction ? $value->expr : $value;
    }

    /**
     * The generated model a `@mixin` tag in the class docblock names.
     *
     * @return ?class-string
     */
    private function mixinModel(string $class, ParsedSource $source): ?string
    {
        $doc = $source->classDoc($class);

        if ($doc === null || preg_match_all('/@mixin\s+(\\\\?[A-Za-z_][\w\\\\]*)/', $doc, $matches) === 0) {
            return null;
        }

        foreach ($matches[1] as $name) {
            $fqcn = $source->resolveName($class, $name);

            if ($this->classes->isModel($fqcn)) {
                return $fqcn;
            }
        }

        return null;
    }

    /** @return array{kind: 'ts', ts: string} */
    private function ts(string $ts): array
    {
        return ['kind' => 'ts', 'ts' => $ts];
    }
}
