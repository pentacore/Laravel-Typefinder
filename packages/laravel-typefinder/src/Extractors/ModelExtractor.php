<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Extractors;

use BackedEnum;
use Closure;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\CastsInboundAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Str;
use Pentacore\Typefinder\Attributes\TypefinderIgnore;
use Pentacore\Typefinder\Attributes\TypefinderOverrides;
use Pentacore\Typefinder\Attributes\TypefinderWriteShape;
use Pentacore\Typefinder\Resolvers\BareClassNames;
use Pentacore\Typefinder\Resolvers\CastTypeResolver;
use Pentacore\Typefinder\Resolvers\ColumnTypeResolver;
use Pentacore\Typefinder\Resolvers\ModelPropertyDocReader;
use Pentacore\Typefinder\Resolvers\RelationDocType;
use Pentacore\Typefinder\Support\ClassDiscovery;
use Pentacore\Typefinder\Support\GeneratedClasses;
use Pentacore\Typefinder\Support\ThrowableMessage;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;
use Throwable;

class ModelExtractor
{
    /** PHP scalar types an accessor can declare, as TypeScript. */
    private const array SCALAR_TYPES = [
        'string' => 'string',
        'int' => 'number',
        'float' => 'number',
        'bool' => 'boolean',
        'true' => 'true',
        'false' => 'false',
    ];

    /** The model methods that build a relation, as `artisan model:show` lists them. */
    private const array RELATION_BUILDERS = [
        'hasMany', 'hasManyThrough', 'hasOneThrough', 'belongsToMany', 'hasOne', 'belongsTo',
        'morphOne', 'morphTo', 'morphMany', 'morphToMany', 'morphedByMany',
    ];

    /** What the array, collection, object and JSON casts resolve to. */
    private const array LOOSE_CAST_TYPES = [
        'unknown', 'unknown[]', 'Record<string, unknown>', 'unknown[] | Record<string, unknown>',
    ];

    /** @var array<string, list<string>> */
    private array $enumTypesByConnection = [];

    private ?ModelPropertyDocReader $propertyDocReader = null;

    protected RelationDocType $relationDocType;

    private readonly BareClassNames $bareClassNames;

    public function __construct(
        protected ColumnTypeResolver $columnTypeResolver,
        protected CastTypeResolver $castTypeResolver,
        /** @var null|callable(string): void */
        protected $onWarn = null,
        /** The models, enums and resources an override may name (discovered from config when null). */
        ?GeneratedClasses $classes = null,
    ) {
        $this->relationDocType = new RelationDocType;
        $this->bareClassNames = new BareClassNames($classes ?? new GeneratedClasses);
    }

    /**
     * Extract type information from a single model class.
     *
     * @param  class-string<Model>  $modelClass
     * @return array{name: string, fqcn: class-string, columns: list<array>, relationships: list<array>}
     */
    public function extract(string $modelClass): array
    {
        $model = new $modelClass;
        $reflectionClass = new ReflectionClass($model);
        $table = $model->getTable();

        $columns = $this->extractColumns($model, $table, $modelClass);
        $relationships = config('typefinder.models.include_relationships', true)
            ? $this->extractRelationships($model, $reflectionClass)
            : [];

        // `$hidden` / `$visible` only shape serialisation: a hidden column
        // stays writable, so only the read type leaves it out.
        $readColumns = array_values(array_filter($columns, fn (array $column): bool => $this->isSerialised($model, $column['name'])));
        $readColumns = $this->withAccessorTypes($model, $reflectionClass, $readColumns);
        $readColumns = [...$readColumns, ...$this->extractAppends($model, $reflectionClass, $readColumns)];
        [$readColumns, $relationships] = $this->addOverriddenFields($model, $readColumns, $relationships);

        return [
            'name' => $reflectionClass->getShortName(),
            'fqcn' => $modelClass,
            'columns' => $readColumns,
            'relationships' => $relationships,
            // Appended attributes are read-only: computed before they join the columns.
            'assignable_columns' => [...$this->filterAssignable($model, $columns), ...$this->unstoredFillable($model, $columns, $modelClass)],
        ];
    }

    /**
     * Discover and extract all models from a directory.
     *
     * @return list<array{name: string, fqcn: class-string, columns: list<array>, relationships: list<array>}>
     */
    public function extractFromDirectory(string $path, ?callable $onExtract = null, ?callable $onWarn = null): array
    {
        $results = [];

        foreach (ClassDiscovery::in($path, $onWarn) as $className) {
            if (! $this->isEmittable($className)) {
                continue;
            }

            if ($onExtract !== null) {
                $onExtract($className);
            }

            $results[] = $this->extract($className);
        }

        return $results;
    }

    /**
     * Extract column information from the model's database table: every
     * column that is serialised or mass assignable.
     *
     * @param  class-string<Model>|null  $modelClass
     * @return list<array{name: string, type: mixed, nullable: bool, is_primary: bool, is_server_filled: bool, has_default: bool}>
     */
    protected function extractColumns(Model $model, string $table, ?string $modelClass = null): array
    {
        // The model's own connection: a model on a non-default `$connection`
        // has its table there.
        $connection = $model->getConnection();
        $schemaBuilder = $connection->getSchemaBuilder();
        $driver = $connection->getDriverName();
        $schemaColumns = $schemaBuilder->getColumns($table);

        if ($schemaColumns === [] && ! $schemaBuilder->hasTable($table)) {
            $this->warn(sprintf(
                '%s: table "%s" not found on connection "%s" — the model type has no columns. Run the migrations before generating.',
                $modelClass ?? $model::class,
                $table,
                $connection->getName(),
            ));
        }

        $enumTypes = $this->enumTypes($schemaBuilder, $driver);
        $casts = $model->getCasts();
        $overrides = $this->getTypeOverrides($model);
        $assignable = array_column($this->filterAssignable($model, array_map(
            fn (array $schemaColumn): array => ['name' => $schemaColumn['name']],
            $schemaColumns,
        )), 'name');

        $contractServerFilled = $this->getContractServerFilled($model);
        // What a new model starts with: the defaults in its `$attributes`.
        $modelDefaults = $model->getAttributes();
        $propertyDocs = $this->propertyDocs($model);
        $columns = [];

        foreach ($schemaColumns as $schemaColumn) {
            $name = $schemaColumn['name'];
            $nullable = $schemaColumn['nullable'];

            // A column in neither the read type nor a write shape.
            if (! $this->isSerialised($model, $name) && ! in_array($name, $assignable, true)) {
                continue;
            }

            $isPrimary = $name === $model->getKeyName();
            $isServerFilled = ($isPrimary && ! $this->isAssignedKey($model))
                // The database computes it and refuses a value (#312).
                || ($schemaColumn['generation'] ?? null) !== null
                || ($model->usesTimestamps() && in_array($name, [$model->getCreatedAtColumn(), $model->getUpdatedAtColumn()], true))
                || (method_exists($model, 'getDeletedAtColumn') && $name === $model->getDeletedAtColumn())
                || in_array($name, $contractServerFilled, true);

            $base = [
                'name' => $name,
                'nullable' => $nullable,
                'is_primary' => $isPrimary,
                'is_server_filled' => $isServerFilled,
                // The database or the model fills it in when an insert leaves it out.
                'has_default' => ($schemaColumn['default'] ?? null) !== null || isset($modelDefaults[$name]),
            ];

            // Priority 1: TypefinderOverrides
            if (isset($overrides[$name])) {
                $columns[] = ['type' => $overrides[$name]] + $base;

                continue;
            }

            // Priority 2: Cast resolution
            if (isset($casts[$name])) {
                $castType = $this->castType($modelClass ?? $model::class, $name, $casts[$name], $propertyDocs);
                $columns[] = ['type' => $castType] + $base;

                continue;
            }

            // Priority 3: DB column type
            $resolved = $this->columnTypeResolver->resolve($schemaColumn['type_name'], false, $driver, $enumTypes);
            if (! $this->columnTypeResolver->recognises($schemaColumn['type_name'], $driver, $enumTypes) && $this->onWarn !== null) {
                ($this->onWarn)(sprintf(
                    "%s.%s: column type '%s' not recognised — emitted as `unknown`. Add a #[TypefinderOverrides] entry or open an issue if this is a common DB type.",
                    $modelClass ?? $model::class,
                    $name,
                    $schemaColumn['type_name'],
                ));
            }

            $columns[] = ['type' => $resolved] + $base;
        }

        return $columns;
    }

    /**
     * Whether the primary key is a value the app assigns, such as a currency
     * code: listed in `$fillable`, and generated by neither the database nor
     * `HasUuids` / `HasUlids` (#314).
     */
    private function isAssignedKey(Model $model): bool
    {
        return ! $model->getIncrementing()
            && ! $model->usesUniqueIds()
            && in_array($model->getKeyName(), $model->getFillable(), true);
    }

    /**
     * The read columns, with the type of its accessor for each that has one
     * (#308): `toArray()` applies the accessor and then skips the cast. An
     * override and a class cast come before the accessor. When the accessor
     * does not say its type the column keeps its own, with a warning.
     *
     * @param  ReflectionClass<Model>  $reflectionClass
     * @param  list<array<string, mixed>>  $columns
     * @return list<array<string, mixed>>
     */
    private function withAccessorTypes(Model $model, ReflectionClass $reflectionClass, array $columns): array
    {
        $overrides = $this->getTypeOverrides($model);
        $casts = $model->getCasts();
        $propertyDocs = $this->propertyDocs($model);

        foreach ($columns as $index => $column) {
            $name = (string) $column['name'];
            if (isset($overrides[$name]) || isset($casts[$name]) && $this->isClassCast($casts[$name]) || ! $this->hasAccessor($model, $name)) {
                continue;
            }

            [$type, $nullable] = $this->accessorType($model, $reflectionClass, $name);

            if (in_array($type, self::LOOSE_CAST_TYPES, true) && isset($propertyDocs[$name])) {
                $type = ['phpdoc' => $propertyDocs[$name]];
            }

            if ($type === 'unknown') {
                $this->warn(sprintf(
                    '%s.%s: has an accessor that does not say its type — emitted as the type of the column. Give the accessor a return type (on the `get` closure of an Attribute), or add a #[TypefinderOverrides] entry.',
                    $model::class,
                    $name,
                ));

                continue;
            }

            $columns[$index] = ['type' => $type, 'nullable' => $nullable] + $column;
        }

        return $columns;
    }

    private function hasAccessor(Model $model, string $name): bool
    {
        try {
            return $model->hasGetMutator($name) || $model->hasAttributeGetMutator($name);
        } catch (Throwable) {
            // The Attribute method cannot run on a blank model; its PHPDoc
            // may still say the type, and without one it is reported.
            return true;
        }
    }

    /**
     * The types of the model's class-level `@property` tags, by property.
     *
     * @return array<string, array<string, mixed>>
     */
    private function propertyDocs(Model $model): array
    {
        return ($this->propertyDocReader ??= new ModelPropertyDocReader)->read(new ReflectionClass($model));
    }

    /**
     * The type a cast gives an attribute; `unknown`, with a warning, when the
     * cast has no mapping.
     *
     * @param  array<string, array<string, mixed>>  $propertyDocs
     * @return string|array<string, mixed>
     */
    private function castType(string $modelClass, string $name, string $cast, array $propertyDocs): string|array
    {
        $type = $this->castTypeResolver->resolveOrNull($cast);
        if ($type === null) {
            $type = 'unknown';
            $this->warn(sprintf(
                "%s.%s: cast '%s' has no TypeScript mapping — emitted as `unknown`. Add #[TypefinderCast] to the cast class, register it with Typefinder::registerCast(), or map it in typefinder.casts.type_map.",
                $modelClass,
                $name,
                $cast,
            ));
        }

        // A cast that only says "array" or "JSON" defers to the
        // attribute's class-level `@property` type.
        return is_string($type) && in_array($type, self::LOOSE_CAST_TYPES, true) && isset($propertyDocs[$name])
            ? ['phpdoc' => $propertyDocs[$name]]
            : $type;
    }

    /**
     * The fillable attributes that are no column of the table but that the
     * model can still write, for the write shapes (#302): a class cast (a
     * value object stored in several columns) or a mutator writes other
     * columns, or an override declares the attribute. Any other fillable
     * name that is no column is left out, with a warning.
     *
     * @param  list<array<string, mixed>>  $columns  every assignable column
     * @return list<array<string, mixed>>
     */
    private function unstoredFillable(Model $model, array $columns, string $modelClass): array
    {
        // Without columns the table is missing, which has its own warning.
        if ($columns === [] || ! $this->respectsMassAssignment($model) || ! config('typefinder.models.emit_write_shapes', true)) {
            return [];
        }

        $casts = $model->getCasts();
        $overrides = $this->getTypeOverrides($model);
        $propertyDocs = $this->propertyDocs($model);
        $known = [...array_column($columns, 'name'), ...$this->getContractServerFilled($model)];
        $attributes = [];

        foreach (array_unique($model->getFillable()) as $name) {
            // `meta->key` is a path into a JSON column.
            if (in_array($name, $known, true) || str_contains($name, '->')) {
                continue;
            }

            $hasClassCast = isset($casts[$name]) && $this->isClassCast($casts[$name]);

            if (isset($overrides[$name])) {
                $type = $overrides[$name];
            } elseif ($hasClassCast) {
                $type = $this->castType($modelClass, $name, $casts[$name], $propertyDocs);
            } elseif ($this->hasMutator($model, $name)) {
                $type = isset($propertyDocs[$name]) ? ['phpdoc' => $propertyDocs[$name]] : 'unknown';
                if ($type === 'unknown') {
                    $this->warn(sprintf(
                        '%s.%s: fillable through a mutator that does not say its type — emitted as `unknown` in the write types. Add a class-level @property tag or a #[TypefinderOverrides] entry.',
                        $modelClass,
                        $name,
                    ));
                }
            } else {
                $this->warn(sprintf(
                    '%s.%s: fillable, but no column of "%s", and no class cast or mutator writes it — left out of the write types. Remove it from the fillable attributes, or declare its type with #[TypefinderOverrides].',
                    $modelClass,
                    $name,
                    $model->getTable(),
                ));

                continue;
            }

            $attributes[] = [
                'type' => $type,
                'name' => $name,
                // Without a column only the `@property` tag says so (#305); an
                // override states its whole type.
                'nullable' => ! isset($overrides[$name]) && $this->documentsNull($propertyDocs[$name] ?? []),
                'is_primary' => false,
                'is_server_filled' => false,
                'has_default' => false,
            ];
        }

        return $attributes;
    }

    /**
     * Whether a `@property` type is a union with `null`.
     *
     * @param  array<string, mixed>  $type  a type tree of {@see ModelPropertyDocReader}
     */
    private function documentsNull(array $type): bool
    {
        return ($type['kind'] ?? null) === 'union'
            && array_any((array) $type['of'], static fn (array $member): bool => ($member['ts'] ?? null) === 'null');
    }

    /**
     * Whether a cast is a class that can write other columns than its own.
     */
    private function isClassCast(string $cast): bool
    {
        $class = explode(':', $cast, 2)[0];

        return is_subclass_of($class, CastsAttributes::class)
            || is_subclass_of($class, CastsInboundAttributes::class)
            || is_subclass_of($class, Castable::class);
    }

    private function hasMutator(Model $model, string $name): bool
    {
        try {
            return $model->hasSetMutator($name) || $model->hasAttributeSetMutator($name);
        } catch (Throwable) {
            // The Attribute method cannot run on a blank model.
            return false;
        }
    }

    /**
     * `#[TypefinderOverrides]` keys that are neither a column nor an appended
     * attribute: a relation's key replaces the relation's type (still
     * optional, as a relation is only there when loaded); any other key
     * adds a read-only field (a `withCount()` attribute, say).
     *
     * @param  list<array<string, mixed>>  $columns
     * @param  list<array<string, mixed>>  $relationships
     * @return array{list<array<string, mixed>>, list<array<string, mixed>>}
     */
    protected function addOverriddenFields(Model $model, array $columns, array $relationships): array
    {
        $taken = array_column($columns, 'name');

        foreach ($this->getTypeOverrides($model) as $name => $type) {
            // A relation's override may name its method or its serialised key.
            $name = self::serialisedRelationKey(['relationships' => $relationships], (string) $name);
            if (in_array($name, $taken, true) || ! $this->isSerialised($model, $name)) {
                continue;
            }

            $relationNames = array_column($relationships, 'name');
            $isRelation = in_array($name, $relationNames, true);
            if ($isRelation) {
                $relationships = array_values(array_filter($relationships, fn (array $rel): bool => $rel['name'] !== $name));
            }

            $taken[] = $name;
            $columns[] = [
                'type' => $type,
                'name' => $name,
                'nullable' => false,
                'is_primary' => false,
                'is_server_filled' => true,
                'is_appended' => true,
                'optional' => $isRelation,
            ];
        }

        return [$columns, $relationships];
    }

    /**
     * The key `toArray()` serialises a relation under: snake-cased while the
     * model's `$snakeAttributes` is on (the default), else the method name.
     */
    protected function relationKey(Model $model, string $method): string
    {
        return $model::$snakeAttributes ? Str::snake($method) : $method;
    }

    /**
     * The serialised key of the relation an `omit` / override key names: a
     * relation's method name or its snake-cased form maps to the key it is
     * emitted under; any other key is returned as is.
     *
     * @param  array{relationships?: list<array<string, mixed>>}  $model  a model extraction
     */
    public static function serialisedRelationKey(array $model, string $key): string
    {
        foreach ($model['relationships'] ?? [] as $relationship) {
            $method = (string) ($relationship['method'] ?? $relationship['name']);
            if ($key === $method || $key === Str::snake($method)) {
                return (string) $relationship['name'];
            }
        }

        return $key;
    }

    /**
     * Whether `toArray()` includes the attribute or relation: not in
     * `$hidden`, and in `$visible` when that is set.
     */
    protected function isSerialised(Model $model, string $name): bool
    {
        if (in_array($name, $model->getHidden(), true)) {
            return false;
        }

        $visible = $model->getVisible();

        return $visible === [] || in_array($name, $visible, true);
    }

    protected function warn(string $message): void
    {
        if ($this->onWarn !== null) {
            ($this->onWarn)($message);
        }
    }

    /**
     * The user-defined enum types of a PostgreSQL database, which a column
     * names by its own type name. Read once per connection.
     *
     * @return list<string>
     */
    protected function enumTypes(Builder $schemaBuilder, string $driver): array
    {
        if ($driver !== 'pgsql') {
            return [];
        }

        $connectionName = (string) $schemaBuilder->getConnection()->getName();
        $this->enumTypesByConnection[$connectionName] ??= array_values(array_map(
            fn (array $type): string => (string) $type['name'],
            array_filter($schemaBuilder->getTypes(), fn (array $type): bool => ($type['type'] ?? null) === 'enum'),
        ));

        return $this->enumTypesByConnection[$connectionName];
    }

    /**
     * Attributes in `$appends` are part of the serialized model, after the
     * columns. `$hidden`/`$visible` apply as they do to columns, and an
     * appended name that is also a column keeps the column's entry.
     *
     * @param  list<array{name: string}>  $columns
     * @return list<array{name: string, type: string, nullable: bool, is_primary: bool, is_server_filled: bool, is_appended: bool}>
     */
    protected function extractAppends(Model $model, ReflectionClass $reflectionClass, array $columns): array
    {
        $overrides = $this->getTypeOverrides($model);
        $hidden = $model->getHidden();
        $visible = $model->getVisible();
        $taken = array_column($columns, 'name');
        $appends = [];

        foreach ($model->getAppends() as $name) {
            if (in_array($name, $taken, true) || in_array($name, $hidden, true)) {
                continue;
            }

            if (! empty($visible) && ! in_array($name, $visible, true)) {
                continue;
            }

            $taken[] = $name;
            [$type, $nullable] = isset($overrides[$name])
                ? [$overrides[$name], false]
                : $this->accessorType($model, $reflectionClass, $name);

            $appends[] = [
                'type' => $type,
                'name' => $name,
                'nullable' => $nullable,
                'is_primary' => false,
                'is_server_filled' => true,
                'is_appended' => true,
            ];
        }

        return $appends;
    }

    /**
     * The TypeScript type of an accessor: `getFooAttribute()`'s return type,
     * or for `foo(): Attribute` the `Attribute<TGet, TSet>` generic in its
     * PHPDoc, else the return type of the getter closure it builds. Anything
     * else is `unknown`.
     *
     * @return array{string, bool} type and nullability
     */
    protected function accessorType(Model $model, ReflectionClass $reflectionClass, string $name): array
    {
        $legacy = 'get'.Str::studly($name).'Attribute';
        if ($reflectionClass->hasMethod($legacy)) {
            return $this->reflectedType($reflectionClass->getMethod($legacy)->getReturnType()) ?? ['unknown', false];
        }

        $modern = Str::camel($name);
        if (! $reflectionClass->hasMethod($modern)) {
            return ['unknown', false];
        }

        $method = $reflectionClass->getMethod($modern);
        $doc = $method->getDocComment();
        if ($doc !== false && preg_match('/@return\s+[\w\\\\]*Attribute<([^,<>]+),/', $doc, $match) === 1) {
            $documented = $this->unionType(explode('|', ltrim(trim($match[1]), '?')), str_starts_with(trim($match[1]), '?'));
            if ($documented !== null) {
                return $documented;
            }
        }

        if ($method->getNumberOfRequiredParameters() > 0) {
            return ['unknown', false];
        }

        try {
            $attribute = $method->invoke($model);
        } catch (Throwable) {
            return ['unknown', false];
        }

        if (! $attribute instanceof Attribute || ! $attribute->get instanceof Closure) {
            return ['unknown', false];
        }

        return $this->reflectedType(new ReflectionFunction($attribute->get)->getReturnType()) ?? ['unknown', false];
    }

    /**
     * A declared PHP return type as TypeScript; null when a part of it has
     * no TypeScript form.
     *
     * @return array{string, bool}|null type and nullability
     */
    protected function reflectedType(?ReflectionType $type): ?array
    {
        if ($type instanceof ReflectionNamedType) {
            if ($type->getName() === 'mixed') {
                return null;
            }

            return $this->unionType([$type->getName()], $type->allowsNull());
        }

        if ($type instanceof ReflectionUnionType) {
            $names = array_map(
                fn (ReflectionType $member): string => $member instanceof ReflectionNamedType ? $member->getName() : 'mixed',
                $type->getTypes(),
            );

            return $this->unionType($names, false);
        }

        return null;
    }

    /**
     * @param  list<string>  $members  PHP type names; `null` makes it nullable
     * @return array{string, bool}|null
     */
    protected function unionType(array $members, bool $nullable): ?array
    {
        $types = [];
        foreach (array_map(trim(...), $members) as $member) {
            if (strtolower($member) === 'null') {
                $nullable = true;

                continue;
            }

            $tsType = $this->phpTypeToTs($member);
            if ($tsType === null) {
                return null;
            }

            $types[] = $tsType;
        }

        return $types === [] ? null : [implode(' | ', array_unique($types)), $nullable];
    }

    /**
     * One PHP type as TypeScript, as `toArray()` serialises it. Models and
     * backed enums stay class-strings, which the renderer resolves to their
     * generated types.
     */
    protected function phpTypeToTs(string $type): ?string
    {
        $type = ltrim($type, '\\');
        $lower = strtolower($type);

        if (isset(self::SCALAR_TYPES[$lower])) {
            return self::SCALAR_TYPES[$lower];
        }

        if ($lower === 'array') {
            return 'unknown[] | Record<string, unknown>';
        }

        if (is_subclass_of($type, BackedEnum::class) || is_subclass_of($type, Model::class)) {
            return $type;
        }

        if (enum_exists($type)) {
            // A pure enum: the union of its case names.
            $cases = $this->castTypeResolver->resolveOrNull($type);

            return is_string($cases) ? $cases : null;
        }

        if (is_a($type, DateTimeInterface::class, true)) {
            return 'string';
        }

        return null;
    }

    /**
     * @return list<string>
     */
    protected function getContractServerFilled(Model $model): array
    {
        $attrs = new ReflectionClass($model)
            ->getAttributes(TypefinderWriteShape::class, ReflectionAttribute::IS_INSTANCEOF);
        if ($attrs === []) {
            return [];
        }

        return $attrs[0]->newInstance()->serverFilled;
    }

    /**
     * Whether the write shapes follow `$fillable` / `$guarded`.
     */
    private function respectsMassAssignment(Model $model): bool
    {
        $attrs = new ReflectionClass($model)
            ->getAttributes(TypefinderWriteShape::class, ReflectionAttribute::IS_INSTANCEOF);
        $override = $attrs === [] ? null : $attrs[0]->newInstance()->respectMassAssignment;

        return $override ?? (bool) config('typefinder.models.respect_mass_assignment', true);
    }

    /**
     * @param  list<array>  $columns
     * @return list<array>
     */
    protected function filterAssignable(Model $model, array $columns): array
    {
        if (! $this->respectsMassAssignment($model)) {
            return $columns;
        }

        $fillable = $model->getFillable();
        if (! empty($fillable)) {
            return array_values(array_filter($columns, fn (array $c): bool => in_array($c['name'], $fillable, true)));
        }

        // `$guarded = false` (Passport's models) means nothing is guarded (#260);
        // getGuarded() returns it as is, despite its `array<string>` PHPDoc.
        /** @var array<string>|false $guarded */
        $guarded = $model->getGuarded();
        if ($guarded === false) {
            return $columns;
        }

        if ($guarded === ['*']) {
            return [];
        }

        return array_values(array_filter($columns, fn (array $c): bool => ! in_array($c['name'], $guarded, true)));
    }

    /**
     * @return array<string, string>
     */
    protected function getTypeOverrides(Model $model): array
    {
        $attrs = new ReflectionClass($model)
            ->getAttributes(TypefinderOverrides::class, ReflectionAttribute::IS_INSTANCEOF);
        if ($attrs === []) {
            return [];
        }

        return $this->bareClassNames->qualifyAll($attrs[0]->newInstance()->overrides, $model::class);
    }

    /**
     * Extract relationship information from the model: every public method
     * without parameters that returns a Relation. A method with no return
     * type is probed when its body builds a relation (`$this->hasMany(…)`),
     * as `artisan model:show` does. Relations `toArray()` leaves out
     * (`$hidden`, `$visible`) are left out.
     *
     * `name` is the key `toArray()` serialises the relation under, `method`
     * the method that builds it.
     *
     * @return list<array{name: string, method: string, type: string, related: class-string, relationType: string, pivot?: array}>
     */
    protected function extractRelationships(Model $model, ReflectionClass $reflectionClass): array
    {
        $relationships = [];

        foreach ($reflectionClass->getMethods(ReflectionMethod::IS_PUBLIC) as $reflectionMethod) {
            // Relations declared on a parent model are inherited; only the
            // framework base class itself has none to offer.
            if ($reflectionMethod->class === Model::class) {
                continue;
            }

            if ($reflectionMethod->getNumberOfParameters() > 0 || $reflectionMethod->isStatic()) {
                continue;
            }

            if (! $this->mayReturnRelation($reflectionMethod)) {
                continue;
            }

            if (! $this->isSerialised($model, $reflectionMethod->getName())) {
                continue;
            }

            $relationship = $this->extractRelationship($model, $reflectionMethod);

            if ($relationship !== null) {
                $relationships[] = $relationship;
            }
        }

        return $relationships;
    }

    /**
     * Whether a method is a relation to call: its return type names a
     * Relation (alone or in a union), or it has no return type and its body
     * calls one of the model's relation builders. Untyped methods in vendor
     * code are not probed.
     */
    protected function mayReturnRelation(ReflectionMethod $reflectionMethod): bool
    {
        $returnType = $reflectionMethod->getReturnType();

        if ($returnType instanceof ReflectionNamedType || $returnType instanceof ReflectionUnionType) {
            $types = $returnType instanceof ReflectionUnionType ? $returnType->getTypes() : [$returnType];

            return array_any($types, fn (\ReflectionNamedType|\ReflectionIntersectionType $type): bool => $type instanceof ReflectionNamedType && is_a($type->getName(), Relation::class, true));
        }

        if ($returnType instanceof ReflectionType) {
            return false;
        }

        $file = $reflectionMethod->getFileName();
        if ($file === false || str_contains($file, DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR)) {
            return false;
        }

        $lines = file($file) ?: [];

        $body = implode('', array_slice(
            $lines,
            (int) $reflectionMethod->getStartLine() - 1,
            (int) $reflectionMethod->getEndLine() - (int) $reflectionMethod->getStartLine() + 1,
        ));

        return preg_match('/\$this->(?:'.implode('|', self::RELATION_BUILDERS).')\s*\(/i', $body) === 1;
    }

    /**
     * Extract a single relationship's information. When building the
     * relation on the blank model throws (its body reads the model's data, as
     * Passport's `Token::user()` does), the relation and related model its
     * `@return` tag declares are used instead (#264).
     */
    protected function extractRelationship(Model $model, ReflectionMethod $reflectionMethod): ?array
    {
        try {
            $relation = $reflectionMethod->invoke($model);
        } catch (Throwable $throwable) {
            $declared = $this->relationDocType->read($reflectionMethod);
            if ($declared !== null) {
                return $this->relationshipInfo($model, $reflectionMethod->getName(), $declared['relation'], $declared['related']);
            }

            $this->warn(sprintf(
                '%s::%s(): building the relation threw %s — left out of the type.',
                $model::class,
                $reflectionMethod->getName(),
                ThrowableMessage::describe($throwable),
            ));

            return null;
        }

        if (! $relation instanceof Relation) {
            return null;
        }

        $result = $this->relationshipInfo($model, $reflectionMethod->getName(), $relation::class, $relation->getRelated()::class);

        if ($result['type'] === 'unknown' && ! array_any([$result['name'], $result['method']], fn (string $key): bool => isset($this->getTypeOverrides($model)[$key]))) {
            $this->warn(sprintf(
                '%s::%s(): %s is not one of the relation classes of Laravel, so it is not known whether it loads one model or several — emitted as `unknown`. Add a #[TypefinderOverrides] entry.',
                $model::class,
                $result['method'],
                $relation::class,
            ));
        }

        // The morph type column pairs a morphTo with the morphOne / morphMany
        // relations that invert it: `subject_type` on both sides.
        if ($relation instanceof MorphTo || $relation instanceof MorphOneOrMany) {
            $result['morphType'] = $relation->getMorphType();
        }

        // Extract pivot information for belongsToMany and morphToMany
        if ($result['type'] === 'manyWithPivot') {
            $result['pivot'] = $this->extractPivotInfo($relation);
        }

        return $result;
    }

    /**
     * A relation's key, method, related model and cardinality.
     *
     * @param  class-string  $relationClass
     * @param  class-string  $relatedClass
     * @return array{name: string, method: string, related: class-string, relationType: class-string, type: string}
     */
    protected function relationshipInfo(Model $model, string $methodName, string $relationClass, string $relatedClass): array
    {
        $is = static fn (string ...$classes): bool => array_any($classes, static fn (string $class): bool => is_a($relationClass, $class, true));

        return [
            'name' => $this->relationKey($model, $methodName),
            'method' => $methodName,
            'related' => $relatedClass,
            'relationType' => $relationClass,
            'type' => match (true) {
                $is(MorphTo::class) => 'morphTo',
                $is(HasOne::class, MorphOne::class, HasOneThrough::class) => 'one',
                $is(BelongsTo::class) => 'belongsTo',
                $is(HasMany::class, MorphMany::class, HasManyThrough::class) => 'many',
                $is(BelongsToMany::class, MorphToMany::class) => 'manyWithPivot',
                default => 'unknown',
            },
        ];
    }

    /**
     * Extract pivot table information from a BelongsToMany or MorphToMany relation.
     *
     * @return array{table: string, foreignKey: string, relatedKey: string, withPivot: list<string>, withTimestamps: bool, morphType?: string, using?: class-string|null}
     */
    protected function extractPivotInfo(BelongsToMany|MorphToMany $relation): array
    {
        $pivot = [
            'table' => $relation->getTable(),
            'foreignKey' => $relation->getForeignPivotKeyName(),
            'relatedKey' => $relation->getRelatedPivotKeyName(),
            'withPivot' => $relation->getPivotColumns(),
            // createdAt() always returns a column name (falling back to the
            // parent's CREATED_AT), so read the flag withTimestamps() sets.
            'withTimestamps' => $relation->withTimestamps,
        ];

        if ($relation instanceof MorphToMany) {
            $pivot['morphType'] = $relation->getMorphType();
        }

        $using = $relation->getPivotClass();
        if ($using !== Pivot::class
            && $using !== MorphPivot::class) {
            $pivot['using'] = $using;
        }

        $accessor = $relation->getPivotAccessor();
        if ($accessor !== 'pivot') {
            $pivot['accessor'] = $accessor;
        }

        $pivot['columns'] = $this->pivotColumns($relation, $pivot);

        return $pivot;
    }

    /**
     * The pivot's columns typed from the pivot table, with the `using`
     * class's casts first. A column the table does not have (it is not
     * migrated yet) keeps the old default: keys are numbers, the rest
     * nullable strings.
     *
     * @param  array{table: string, foreignKey: string, relatedKey: string, withPivot: list<string>, morphType?: string, using?: class-string}  $pivot
     * @return list<array{name: string, type: mixed, nullable: bool}>
     */
    protected function pivotColumns(BelongsToMany|MorphToMany $relation, array $pivot): array
    {
        // The relation queries the related model's connection, joining the pivot table there.
        $connection = $relation->getRelated()->getConnection();
        $driver = $connection->getDriverName();

        $schemaBuilder = $connection->getSchemaBuilder();
        $schemaColumns = array_column($schemaBuilder->getColumns($pivot['table']), null, 'name');
        $enumTypes = $this->enumTypes($schemaBuilder, $driver);
        $casts = isset($pivot['using']) ? new $pivot['using']()->getCasts() : [];

        $names = [$pivot['foreignKey'], $pivot['relatedKey']];
        if (isset($pivot['morphType'])) {
            $names[] = $pivot['morphType'];
        }

        $keys = $names;
        $columns = [];
        foreach (array_values(array_unique([...$names, ...$pivot['withPivot']])) as $name) {
            $schemaColumn = $schemaColumns[$name] ?? null;
            $isKey = in_array($name, $keys, true);
            $fallback = $name === ($pivot['morphType'] ?? null) ? 'string' : ($isKey ? 'number' : 'string');

            $type = isset($casts[$name]) ? $this->castTypeResolver->resolveOrNull($casts[$name]) : null;
            if ($type === null && $schemaColumn !== null) {
                $type = $this->columnTypeResolver->resolve($schemaColumn['type_name'], false, $driver, $enumTypes);
                if (! $this->columnTypeResolver->recognises($schemaColumn['type_name'], $driver, $enumTypes)) {
                    $this->warn(sprintf(
                        "%s.%s: column type '%s' not recognised — emitted as `unknown` in the pivot type of %s. Cast it on a pivot class (`using()`), or open an issue if this is a common DB type.",
                        $pivot['table'],
                        $name,
                        $schemaColumn['type_name'],
                        $relation->getParent()::class,
                    ));
                }
            }

            $columns[] = [
                'name' => $name,
                'type' => $type ?? $fallback,
                'nullable' => $schemaColumn !== null ? (bool) $schemaColumn['nullable'] : ! $isKey,
            ];
        }

        return $columns;
    }

    /**
     * Whether a class gets a model type of its own: a model, not `#[TypefinderIgnore]`d,
     * and not abstract (a base model has no table to read; its relations and
     * accessors are emitted on the models that extend it).
     */
    public function isEmittable(string $className): bool
    {
        if (! is_subclass_of($className, Model::class)) {
            return false;
        }

        $reflectionClass = new ReflectionClass($className);

        return ! $reflectionClass->isAbstract()
            && $reflectionClass->getAttributes(TypefinderIgnore::class, ReflectionAttribute::IS_INSTANCEOF) === [];
    }
}
