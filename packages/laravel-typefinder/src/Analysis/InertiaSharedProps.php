<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Analysis;

use Composer\Autoload\ClassLoader;
use Pentacore\Typefinder\Resolvers\PhpDocReader;
use Pentacore\Typefinder\Resolvers\PhpDocScope;
use Pentacore\Typefinder\Resolvers\PhpDocTypeMapper;
use Pentacore\Typefinder\Support\ClassNameResolver;
use Pentacore\Typefinder\Support\GeneratedClasses;
use Pentacore\Typefinder\Support\ParsedSource;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use Symfony\Component\Finder\Finder;

/**
 * The prop keys an app shares with every Inertia page: the literal keys any
 * return of `share()` or `shareOnce()` produces in classes extending `Inertia\Middleware`,
 * directly or through a class of the app
 * (`array_merge(parent::share($request), [...])`, `[...parent::share($request),
 * ...]`). Source is only parsed, never loaded, so Inertia need not be
 * installed. Unreadable or unparsable files contribute nothing.
 */
final class InertiaSharedProps
{
    private const string MIDDLEWARE = 'Inertia\\Middleware';

    /** The methods whose keys the middleware shares (#357). */
    public const array METHODS = ['share', 'shareOnce'];

    /** In precedence order (PHPStan's own). */
    private const array RETURN_TAGS = ['@phpstan-return', '@psalm-return', '@return'];

    /** Inertia's own middleware shares the validation errors, one message per field. */
    private const array ERRORS = ['name' => 'errors', 'type' => ['kind' => 'ts', 'ts' => 'Record<string, string>'], 'optional' => false];

    private const array UNKNOWN = ['kind' => 'ts', 'ts' => 'unknown'];

    /**
     * @return list<string> keys in order of first appearance
     */
    public static function fromDirectory(string $directory): array
    {
        $keys = [];

        foreach (array_merge(...self::middleware($directory)) as ['returns' => $returns]) {
            foreach ($returns as $returned) {
                foreach ($returned->keys() as ['key' => $key]) {
                    $keys[$key] = true;
                }
            }
        }

        return array_map(strval(...), array_keys($keys));
    }

    /**
     * The shared props as an `object` type node (the {@see PhpDocTypeMapper}
     * format): `errors`, then every key `share()` returns. A key is typed by a
     * PHPDoc `@return array{…}` on `share()` when it has one, else `unknown`;
     * it is optional when a return lacks it, only adds it conditionally or
     * wraps it in `Inertia::optional()` / `defer()` / `lazy()`, or when the
     * doc says so (#350).
     * Keys the doc declares that the code does not show (from
     * `parent::share()`) are included too, and a dotted key is nested
     * ({@see DottedProps}).
     *
     * @param  null|callable(string): void  $onWarn  told about doc types that map to `unknown`
     * @return array{kind: 'object', fields: list<array{name: string, type: array<string, mixed>, optional: bool}>, open: false}
     */
    public static function shape(string $directory, ?callable $onWarn = null, ?GeneratedClasses $generatedClasses = null): array
    {
        $mapper = new PhpDocTypeMapper($generatedClasses ?? new GeneratedClasses, $onWarn);
        $documented = [];
        $sets = [];

        foreach (self::middleware($directory) as $methods) {
            $fields = ['errors' => self::ERRORS];

            foreach ($methods as ['class' => $class, 'source' => $source, 'method' => $method, 'returns' => $returns]) {
                // Once per method, as the middlewares that extend a class all run its.
                $doc = $documented[$class.'::'.$method->name] ??= self::documented($class, $source, $method, $mapper);
                $fields = self::withReturned($fields, $returns, $doc);
            }

            $sets[] = $fields;
        }

        return ['kind' => 'object', 'fields' => DottedProps::nest(array_values(self::merged($sets))), 'open' => false];
    }

    /**
     * $fields with the keys one method returns or documents.
     *
     * @param  array<string, array{name: string, type: array<string, mixed>, optional: bool}>  $fields
     * @param  list<ReturnedArray>  $returns
     * @param  array<string, array{name: string, type: array<string, mixed>, optional: bool}>  $documented
     * @return array<string, array{name: string, type: array<string, mixed>, optional: bool}>
     */
    private static function withReturned(array $fields, array $returns, array $documented): array
    {
        foreach (self::codeKeys($returns) as $key => $optional) {
            $key = (string) $key;
            $fields[$key] = [
                'name' => $key,
                'type' => $documented[$key]['type'] ?? $fields[$key]['type'] ?? self::nestedType($documented, $key) ?? self::UNKNOWN,
                'optional' => ($fields[$key]['optional'] ?? true) && ($optional || ($documented[$key]['optional'] ?? false)),
            ];
        }

        foreach ($documented as $key => $field) {
            // A key of a parent class, which may have no doc there.
            $fields[$key] = ['type' => ($fields[$key]['type'] ?? self::UNKNOWN) === self::UNKNOWN ? $field['type'] : $fields[$key]['type']] + ($fields[$key] ?? $field);
        }

        return $fields;
    }

    /**
     * The props of every middleware as one set. A page gets those of the one
     * middleware its route has, so a key that another lacks is optional (#359).
     *
     * @param  list<array<string, array{name: string, type: array<string, mixed>, optional: bool}>>  $sets
     * @return array<string, array{name: string, type: array<string, mixed>, optional: bool}>
     */
    private static function merged(array $sets): array
    {
        $merged = ['errors' => self::ERRORS];

        foreach (array_keys(array_merge(...$sets)) as $key) {
            $key = (string) $key;
            $fields = array_column($sets, $key);
            $types = [];

            foreach ($fields as $field) {
                if ($field['type'] !== self::UNKNOWN && ! in_array($field['type'], $types, true)) {
                    $types[] = $field['type'];
                }
            }

            $merged[$key] = [
                'name' => $key,
                'type' => match (count($types)) {
                    0 => self::UNKNOWN,
                    1 => $types[0],
                    default => ['kind' => 'union', 'of' => $types],
                },
                'optional' => count($fields) < count($sets) || array_any($fields, static fn (array $field): bool => $field['optional']),
            ];
        }

        return $merged;
    }

    /**
     * The documented type of a dotted key: `auth.user` in `array{auth: array{user: …}}`.
     *
     * @param  array<string, array{name: string, type: array<string, mixed>, optional: bool}>  $documented
     * @return ?array<string, mixed>
     */
    private static function nestedType(array $documented, string $key): ?array
    {
        $type = ['kind' => 'object', 'fields' => array_values($documented)];

        foreach (explode('.', $key) as $segment) {
            $type = array_find($type['fields'] ?? [], static fn (array $field): bool => $field['name'] === $segment)['type'] ?? null;

            if ($type === null) {
                return null;
            }
        }

        return $type;
    }

    /**
     * Each key any return produces, with whether it may be absent.
     *
     * @param  list<ReturnedArray>  $returns
     * @return array<string, bool>
     */
    private static function codeKeys(array $returns): array
    {
        $optional = [];

        foreach ($returns as $returned) {
            foreach ($returned->keys() as ['key' => $key, 'conditional' => $conditional]) {
                $optional[$key] = ($optional[$key] ?? false) || $conditional;
            }
        }

        foreach (array_keys($optional) as $key) {
            $everywhere = array_all($returns, static fn (ReturnedArray $returned): bool => in_array($key, array_column($returned->keys(), 'key'), true));
            $optional[$key] = $optional[$key] || ! $everywhere;
        }

        return $optional;
    }

    /**
     * The fields of a `@return array{…}` on `share()`, by name.
     *
     * @return array<string, array{name: string, type: array<string, mixed>, optional: bool}>
     */
    private static function documented(string $class, ParsedSource $source, ClassMethod $method, PhpDocTypeMapper $mapper): array
    {
        $doc = $method->getDocComment()?->getText();

        if ($doc === null) {
            return [];
        }

        $config = new ParserConfig([]);
        $constExprParser = new ConstExprParser($config);
        $parser = new PhpDocParser($config, new TypeParser($config, $constExprParser), $constExprParser);

        // A doc comment always opens with `/**`, and a bad tag parses as an invalid tag value.
        $type = self::returnType($parser->parse(new TokenIterator(new Lexer($config)->tokenize($doc))));

        if (! $type instanceof ArrayShapeNode || PhpDocTypeMapper::isListShape($type)) {
            return [];
        }

        $scope = new PhpDocScope($class, $class, static fn (string $name): string => $source->resolveName($class, $name));
        $mapped = $mapper->map($type, $scope, '', $method->name->toString());
        $fields = [];

        foreach ($mapped['fields'] ?? [] as $field) {
            $fields[(string) $field['name']] = $field;
        }

        return $fields;
    }

    private static function returnType(PhpDocNode $doc): mixed
    {
        $typefinderType = PhpDocReader::typefinderReturnType($doc);

        if ($typefinderType instanceof TypeNode) {
            return $typefinderType;
        }

        foreach (self::RETURN_TAGS as $tag) {
            $values = $doc->getReturnTagValues($tag);

            if ($values !== []) {
                return $values[0]->type;
            }
        }

        return null;
    }

    /**
     * The `share()` and `shareOnce()` that run for each concrete
     * `Inertia\Middleware` subclass in $directory, those of a parent class
     * before the ones that add to them.
     *
     * @return list<list<array{class: string, source: ParsedSource, method: ClassMethod, returns: list<ReturnedArray>}>>
     */
    private static function middleware(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        /** @var array<string, ParsedSource> $sources */
        $sources = [];
        $classes = [];

        foreach (Finder::create()->files()->in($directory)->name('*.php')->sortByName() as $file) {
            $path = $file->getRealPath() ?: $file->getPathname();
            $class = ClassNameResolver::fromFile($path);
            $source = $class === null ? null : ParsedSource::forFile($path);

            if ($class !== null && $source instanceof ParsedSource) {
                $sources[strtolower($class)] = $source;
                $classes[] = $class;
            }
        }

        $reader = new ReturnedArrayReader(KeyDriftDetector::INERTIA_WRAPPERS);
        $found = [];

        foreach ($classes as $class) {
            $lineage = $sources[strtolower($class)]->isAbstract($class) ? null : self::lineage($class, $sources);

            if ($lineage === null) {
                continue;
            }

            $methods = [];

            foreach (self::METHODS as $name) {
                $called = [];

                foreach ($lineage as $ancestor => $declaredIn) {
                    $method = $declaredIn->methodNode($ancestor, $name);

                    if ($method instanceof ClassMethod) {
                        array_unshift($called, ['class' => $ancestor, 'source' => $declaredIn, 'method' => $method, 'returns' => $reader->returns($method)]);

                        if (! self::callsParent($method)) {
                            break;
                        }
                    }
                }

                array_push($methods, ...$called);
            }

            $found[] = $methods;
        }

        return $found;
    }

    /** Whether a class is Inertia's middleware or extends it, by its source. */
    public static function isMiddleware(string $class): bool
    {
        return self::lineage($class, []) !== null;
    }

    /**
     * A class and the app classes it extends, up to Inertia's middleware;
     * null when it does not extend that. A parent outside the directory is
     * found with Composer's autoloader and only parsed too (#358).
     *
     * @param  array<string, ParsedSource>  $sources  by lower-case class name
     * @return ?array<string, ParsedSource> by class name, the class itself first
     */
    private static function lineage(string $class, array $sources): ?array
    {
        $lineage = [];

        while (strcasecmp($class, self::MIDDLEWARE) !== 0) {
            $source = $sources[strtolower($class)] ?? self::composerSource($class);
            $parent = $source?->parentName($class);

            if ($parent === null || isset($lineage[$class])) {
                return null;
            }

            $lineage[$class] = $source;
            $class = $parent;
        }

        return $lineage;
    }

    private static function composerSource(string $class): ?ParsedSource
    {
        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            $file = $loader->findFile($class);

            if ($file !== false) {
                return ParsedSource::forFile($file);
            }
        }

        return null;
    }

    private static function callsParent(ClassMethod $method): bool
    {
        return new NodeFinder()->findFirst($method, static fn (Node $node): bool => $node instanceof StaticCall
            && $node->class instanceof Name && $node->class->toLowerString() === 'parent'
            && $node->name instanceof Identifier && $node->name->toLowerString() === $method->name->toLowerString()) instanceof Node;
    }
}
