<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Support;

use PhpParser\Error;
use PhpParser\NameContext;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

/**
 * Doc comments, method nodes and the namespace/`use` context of a PHP file,
 * read from disk with nikic/php-parser. Reading from disk (rather than
 * reflection) keeps docblocks fresh inside the long-lived `typefinder:watch`
 * process.
 */
final class ParsedSource
{
    /** @var array<string, array{hash: string, source: ?self}> */
    private static array $cache = [];

    /**
     * @param  array<string, array{context: NameContext, doc: ?string, parent: ?string, abstract: bool, methods: array<string, ClassMethod>}>  $classes
     * @param  list<string>  $referenced
     */
    private function __construct(
        private readonly array $classes,
        /** The classes the file calls statically or reads a constant or case of. */
        public readonly array $referenced,
    ) {}

    /**
     * Null when the file is unreadable or does not parse. Cached per path and
     * re-parsed when the file's content hash changes.
     */
    public static function forFile(string $path): ?self
    {
        $contents = is_file($path) ? @file_get_contents($path) : false;

        if ($contents === false) {
            unset(self::$cache[$path]);

            return null;
        }

        $hash = sha1($contents);

        if (isset(self::$cache[$path]) && self::$cache[$path]['hash'] === $hash) {
            return self::$cache[$path]['source'];
        }

        $source = self::parse($contents);
        self::$cache[$path] = ['hash' => $hash, 'source' => $source];

        return $source;
    }

    public function classDoc(string $classFqcn): ?string
    {
        return $this->classes[$classFqcn]['doc'] ?? null;
    }

    /**
     * The fully qualified name the class `extends`, resolved against the
     * file's namespace and imports (the parent need not exist). Null when it
     * extends nothing or is not declared in this file.
     */
    public function parentName(string $classFqcn): ?string
    {
        return $this->classes[$classFqcn]['parent'] ?? null;
    }

    public function isAbstract(string $classFqcn): bool
    {
        return $this->classes[$classFqcn]['abstract'] ?? false;
    }

    public function methodDoc(string $classFqcn, string $method): ?string
    {
        return $this->methodNode($classFqcn, $method)?->getDocComment()?->getText();
    }

    public function methodNode(string $classFqcn, string $method): ?ClassMethod
    {
        return $this->classes[$classFqcn]['methods'][strtolower($method)] ?? null;
    }

    /** The method of a class whose source includes a line. */
    public function methodAt(string $classFqcn, int $line): ?ClassMethod
    {
        return array_find(
            $this->classes[$classFqcn]['methods'] ?? [],
            static fn (ClassMethod $method): bool => $method->getStartLine() <= $line && $line <= $method->getEndLine(),
        );
    }

    /**
     * Resolve a docblock class identifier as PHP would inside $classFqcn's
     * namespace and imports. A leading backslash means fully qualified.
     */
    public function resolveName(string $classFqcn, string $name): string
    {
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        $context = $this->classes[$classFqcn]['context'] ?? null;

        if ($context === null) {
            return $name;
        }

        return $context->getResolvedClassName(new Name($name))->toString();
    }

    private static function parse(string $contents): ?self
    {
        try {
            $ast = (new ParserFactory)->createForHostVersion()->parse($contents);
        } catch (Error) {
            return null;
        }

        if ($ast === null) {
            return null;
        }

        $nameResolver = new NameResolver;
        $collector = new class($nameResolver) extends NodeVisitorAbstract
        {
            /** @var array<string, array{context: NameContext, doc: ?string, parent: ?string, abstract: bool, methods: array<string, ClassMethod>}> */
            public array $classes = [];

            public function __construct(private readonly NameResolver $nameResolver) {}

            /** @var array<string, true> */
            public array $referenced = [];

            public function enterNode(Node $node): null
            {
                if (($node instanceof StaticCall || $node instanceof ClassConstFetch) && $node->class instanceof Name && ! $node->class->isSpecialClassName()) {
                    $this->referenced[$node->class->toString()] = true;
                }

                if (! $node instanceof ClassLike || ! $node->name instanceof Identifier) {
                    return null;
                }

                $fqcn = ($node->namespacedName ?? $node->name)->toString();
                $methods = [];

                foreach ($node->getMethods() as $method) {
                    $methods[strtolower($method->name->toString())] = $method;
                }

                $this->classes[$fqcn] = [
                    // Snapshot: the live context mutates as traversal moves on.
                    'context' => clone $this->nameResolver->getNameContext(),
                    'doc' => $node->getDocComment()?->getText(),
                    'parent' => $node instanceof Class_ && $node->extends instanceof Name ? $node->extends->toString() : null,
                    'abstract' => $node instanceof Class_ && $node->isAbstract(),
                    'methods' => $methods,
                ];

                return null;
            }
        };

        $traverser = new NodeTraverser($nameResolver, $collector);
        $traverser->traverse($ast);

        return new self($collector->classes, array_keys($collector->referenced));
    }
}
