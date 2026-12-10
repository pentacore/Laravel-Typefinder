<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Resolvers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Pentacore\Typefinder\Support\ParsedSource;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use ReflectionMethod;

/**
 * The relation a method's `@return` tag declares, as in
 * `@return BelongsTo<User, $this>`: read when building the relation on a
 * blank model throws (#264). A morphTo (its targets come from the morph map)
 * and a belongsToMany / morphToMany (its pivot from the relation) need the
 * relation object, so they are not read from the doc.
 */
final readonly class RelationDocType
{
    private PhpDocReader $reader;

    public function __construct()
    {
        $this->reader = new PhpDocReader(static function (): void {});
    }

    /**
     * @return ?array{relation: class-string<Relation<Model, Model, mixed>>, related: class-string<Model>}
     */
    public function read(ReflectionMethod $method): ?array
    {
        $type = $this->reader->returnType($this->reader->parseDoc($method->getDocComment() ?: null));
        if (! $type instanceof GenericTypeNode || ! ($type->genericTypes[0] ?? null) instanceof IdentifierTypeNode) {
            return null;
        }

        $file = $method->getFileName();
        $source = $file === false ? null : ParsedSource::forFile($file);
        $class = $method->getDeclaringClass()->getName();
        $resolve = static fn (string $name): string => $source instanceof ParsedSource ? $source->resolveName($class, $name) : ltrim($name, '\\');

        $relation = $resolve($type->type->name);
        $related = $resolve($type->genericTypes[0]->name);

        if (! is_a($relation, Relation::class, true)
            || is_a($relation, MorphTo::class, true)
            || is_a($relation, BelongsToMany::class, true)
            || ! is_a($related, Model::class, true)) {
            return null;
        }

        /** @var class-string<Relation<Model, Model, mixed>> $relation */
        return ['relation' => $relation, 'related' => $related];
    }
}
