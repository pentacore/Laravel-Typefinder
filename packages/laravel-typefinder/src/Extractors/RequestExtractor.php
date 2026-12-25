<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Extractors;

use BackedEnum;
use ErrorException;
use Illuminate\Contracts\Validation\ParameterizedRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ConditionalRules;
use Illuminate\Validation\NestedRules;
use Illuminate\Validation\Rules\AnyOf;
use Illuminate\Validation\Rules\ArrayRule;
use Illuminate\Validation\Rules\Date;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Email;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\IpAddress;
use Illuminate\Validation\Rules\Numeric;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\StringRule;
use Pentacore\Typefinder\Analysis\QueryRuleKeys;
use Pentacore\Typefinder\Analysis\RequestStateBranches;
use Pentacore\Typefinder\Attributes\TypefinderIgnore;
use Pentacore\Typefinder\Attributes\TypefinderOverrides;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;
use Pentacore\Typefinder\Resolvers\BareClassNames;
use Pentacore\Typefinder\Resolvers\PhpDocReader;
use Pentacore\Typefinder\Resolvers\PhpDocScope;
use Pentacore\Typefinder\Resolvers\PhpDocTypeMapper;
use Pentacore\Typefinder\Support\ClassDiscovery;
use Pentacore\Typefinder\Support\GeneratedClasses;
use Pentacore\Typefinder\Support\NullSafeProxy;
use PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\GenericTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;
use UnitEnum;

use function Illuminate\Support\enum_value;

class RequestExtractor
{
    /**
     * Rules that state the field's type. One of these decides the type,
     * wherever it sits in the list.
     *
     * @var array<string, string>
     */
    protected const PRIMITIVE_RULES = [
        'string' => 'string',
        'integer' => 'number',
        'numeric' => 'number',
        'boolean' => 'boolean',
        'file' => 'File',
        'image' => 'File',
        'array' => self::ARRAY_TYPE,
        'list' => self::LIST_TYPE,
    ];

    /**
     * Rules that check a format and so imply a type, used only when no
     * primitive rule states one (`digits:4` with `string` is a string).
     *
     * @var array<string, string>
     */
    protected const FORMAT_RULES = [
        'alpha' => 'string',
        'alpha_num' => 'string',
        'alpha_dash' => 'string',
        'ascii' => 'string',
        'starts_with' => 'string',
        'ends_with' => 'string',
        'doesnt_start_with' => 'string',
        'doesnt_end_with' => 'string',
        'email' => 'string',
        'url' => 'string',
        'active_url' => 'string',
        'uuid' => 'string',
        'ulid' => 'string',
        'ip' => 'string',
        'ipv4' => 'string',
        'ipv6' => 'string',
        'hex_color' => 'string',
        'mac_address' => 'string',
        'json' => 'string',
        'date' => 'string',
        'date_format' => 'string',
        'timezone' => 'string',
        'lowercase' => 'string',
        'uppercase' => 'string',
        'regex' => 'string',
        'decimal' => 'number',
        'digits' => 'number',
        'digits_between' => 'number',
        'max_digits' => 'number',
        'min_digits' => 'number',
        'accepted_if' => 'boolean',
        'declined_if' => 'boolean',
        'mimes' => 'File',
        'mimetypes' => 'File',
        'extensions' => 'File',
        'dimensions' => 'File',
    ];

    /**
     * `accepted` and `declined` take only these values (as sent on the wire),
     * and must be present.
     *
     * @var array<string, string>
     */
    protected const ACCEPTANCE_RULES = [
        'accepted' => "true | 'yes' | 'on' | 1 | '1' | 'true'",
        'declined' => "false | 'no' | 'off' | 0 | '0' | 'false'",
    ];

    /**
     * Rules that let no value through: the key must be missing (or empty).
     * The conditional `prohibited_if` / `missing_with` keep their other
     * rules' type.
     */
    protected const NEVER_RULES = ['prohibited', 'missing'];

    /**
     * Rule objects that are a `|`-separated string of rules.
     */
    protected const STRINGABLE_RULES = [ArrayRule::class, Date::class, Numeric::class, StringRule::class, IpAddress::class];

    /**
     * At most this many variants of a field's rules (each `Rule::when()`
     * doubles them) are typed; more than that and the field is `unknown`.
     */
    protected const MAX_VARIANTS = 64;

    /**
     * An `array` rule accepts both lists and keyed arrays.
     */
    protected const ARRAY_TYPE = 'unknown[] | Record<string, unknown>';

    protected const LIST_TYPE = 'unknown[]';

    /**
     * What the rules of the request being extracted could not express.
     *
     * @var list<string>
     */
    protected array $warnings = [];

    /**
     * The rule keys of the request being extracted, in order.
     *
     * @var list<string>
     */
    protected array $ruleKeys = [];

    /**
     * The confirmation key of each rule key with a `confirmed` rule.
     *
     * @var array<string, string>
     */
    protected array $confirmations = [];

    /**
     * The container a rule key's `@var` PHPDoc declares (#259): `map` for
     * `array<string, …>`, `list` for `list<…>` or `array<int, …>`.
     *
     * @var array<string, 'map'|'list'>
     */
    protected array $declaredContainers = [];

    /**
     * The type each rule key's `@var` PHPDoc states, with the class or trait
     * whose file it is written in.
     *
     * @var array<string, array{type: TypeNode, class: class-string}>
     */
    protected array $varTypes = [];

    private readonly PhpDocReader $phpDocReader;

    private readonly PhpDocTypeMapper $phpDocTypeMapper;

    private readonly BareClassNames $bareClassNames;

    /**
     * @param  ?GeneratedClasses  $classes  the models, enums and resources a `@var` or override may name (discovered from config when null)
     */
    public function __construct(?GeneratedClasses $classes = null)
    {
        $this->phpDocReader = new PhpDocReader(static function (string $message): void {});
        $classes ??= new GeneratedClasses;
        // A file in a request is the browser's, also in an app with a `File` model.
        $this->bareClassNames = new BareClassNames($classes, ['File', 'Blob']);
        $this->phpDocTypeMapper = new PhpDocTypeMapper($classes, function (string $message): void {
            $this->warnings[] = $message;
        });
    }

    /**
     * Extract type information from a single FormRequest class.
     *
     * @param  class-string<FormRequest>  $requestClass
     * @return array{name: string, fqcn: class-string, fields: list<array>, query?: list<array>, warnings?: list<string>}
     */
    public function extract(string $requestClass): array
    {
        $this->warnings = [];
        // One extractor reads every request of a run (#325).
        $this->varTypes = [];
        $this->declaredContainers = [];
        $reflectionClass = new ReflectionClass($requestClass);

        try {
            $rules = $this->rulesOf($requestClass);
        } catch (\Throwable $throwable) {
            $fallback = $this->synthesizeFieldsFromOverrides($reflectionClass);
            if ($fallback === null) {
                throw $throwable;
            }

            return [
                'name' => $reflectionClass->getShortName(),
                'fqcn' => $requestClass,
                'fields' => $fallback,
            ];
        }

        $overrides = $this->getTypeOverrides($reflectionClass);
        $this->varTypes = $this->varTypes($reflectionClass);
        $this->declaredContainers = $this->declaredContainers();

        // Declaring the fields with #[TypefinderOverrides] is the remedy, so it acknowledges the warning (#233).
        $branchReads = RequestStateBranches::in($reflectionClass);
        if ($branchReads !== [] && $overrides === []) {
            $this->warnings[] = sprintf(
                "rules() branches on request state (%s), so the type follows the branch taken with no route, user or input bound; declare the fields with #[TypefinderOverrides] (a key ending in '?' is optional) if that is not the branch to type, which also silences this warning",
                implode(', ', $branchReads),
            );
        }

        $fields = $this->parseRules($rules, $overrides);

        [$fields, $queryFields] = $this->separateQueryFields($fields, $reflectionClass);

        $result = [
            'name' => $reflectionClass->getShortName(),
            'fqcn' => $requestClass,
            'fields' => $fields,
        ];

        if ($queryFields !== []) {
            $result['query'] = $queryFields;
        }

        // Carried on the result so the generator can report them.
        if ($this->warnings !== []) {
            $result['warnings'] = array_map(
                fn (string $warning): string => $reflectionClass->getShortName().': '.$warning,
                $this->warnings,
            );
        }

        return $result;
    }

    /**
     * What `rules()` returns with no route, user or input; when it cannot do
     * without them, with stand-ins that read as null.
     *
     * @param  class-string<FormRequest>  $requestClass
     * @return array<array-key, mixed>
     *
     * @throws \Throwable when the request cannot be built or `rules()` cannot be called
     */
    private function rulesOf(string $requestClass): array
    {
        $formRequest = $this->createRequestInstance($requestClass);

        try {
            return $this->callRules($formRequest);
        } catch (\Throwable) {
            $this->applyNullSafeResolvers($formRequest);
        }

        try {
            return $this->callRules($formRequest);
        } catch (\Throwable $throwable) {
            try {
                return $this->callRulesWithNullContext($formRequest);
            } catch (\Throwable) {
                throw $throwable;
            }
        }
    }

    /**
     * The type each rule key's `@var` PHPDoc states.
     *
     * @param  ReflectionClass<FormRequest>  $reflectionClass
     * @return array<string, array{type: TypeNode, class: class-string}>
     */
    protected function varTypes(ReflectionClass $reflectionClass): array
    {
        $types = [];

        foreach (QueryRuleKeys::docs($reflectionClass->getName()) as $key => ['doc' => $doc, 'class' => $class]) {
            $type = $this->phpDocReader->parseDoc($doc)?->getVarTagValues()[0]->type ?? null;

            if ($type instanceof TypeNode) {
                $types[$key] = ['type' => $type, 'class' => $class];
            }
        }

        return $types;
    }

    /**
     * The type a key's `@var` PHPDoc gives a bare `array` or `list` rule,
     * one with no rules for its items or keys (#290); null without a `@var`
     * that says more than the rule does. Whether the key may be null is up
     * to its rules. As with `.*` rules, `array<V>` and `V[]` do not say
     * whether the keys are strings: a list under a `list` rule, else either.
     */
    protected function documentedArrayType(string $path, bool $isList): ?string
    {
        $members = $this->documentedArrayMembers($path, $isList);

        if ($members === null || $members === []) {
            return null;
        }

        $types = array_map(
            fn (array $member): string => new TypeScriptRenderer()->renderTypeNodeWithClassNames(
                $this->phpDocTypeMapper->map($member[0], $member[1], $path, origin: '@var PHPDoc'),
            ),
            $members,
        );

        return implode(' | ', array_unique($types));
    }

    /**
     * The array types a key's `@var` PHPDoc is a union of; null without a
     * `@var`, or with one that has a member which is no array type.
     *
     * @return ?list<array{TypeNode, PhpDocScope}>
     */
    private function documentedArrayMembers(string $path, bool $isList): ?array
    {
        if (! isset($this->varTypes[$path])) {
            return null;
        }

        ['type' => $type, 'class' => $class] = $this->varTypes[$path];
        $scopes = [];
        $scope = $this->phpDocReader->scopeFor($class, $class, $scopes);

        return $scope instanceof PhpDocScope ? $this->arrayMembers($type, $scope, $isList) : null;
    }

    /**
     * The array types a `@var` type is a union of, `null` left out, each with
     * the scope to read it in; null when it has a member that is none (or a
     * plain `array`, which says nothing).
     *
     * @param  list<string>  $aliases  the aliases being expanded, so a circular one ends
     * @return ?list<array{TypeNode, PhpDocScope}>
     */
    private function arrayMembers(TypeNode $type, PhpDocScope $scope, bool $isList, array $aliases = []): ?array
    {
        if ($type instanceof NullableTypeNode) {
            return $this->arrayMembers($type->type, $scope, $isList, $aliases);
        }

        if ($type instanceof UnionTypeNode) {
            $members = [];

            foreach ($type->types as $member) {
                $memberTypes = $this->arrayMembers($member, $scope, $isList, $aliases);

                if ($memberTypes === null) {
                    return null;
                }

                array_push($members, ...$memberTypes);
            }

            return $members;
        }

        if ($type instanceof IdentifierTypeNode) {
            if (strtolower($type->name) === 'null') {
                return [];
            }

            $alias = in_array($type->name, $aliases, true) ? null : $scope->alias($type->name);

            return $alias === null
                ? null
                : $this->arrayMembers($alias['type'], $alias['scope'] ?? $scope, $isList, [...$aliases, $type->name]);
        }

        $isGenericArray = $type instanceof GenericTypeNode
            && in_array(strtolower($type->type->name), ['array', 'non-empty-array', 'list', 'non-empty-list'], true);

        $itemType = match (true) {
            $type instanceof ArrayTypeNode => $type->type,
            $isGenericArray && count($type->genericTypes) === 1 && ! str_ends_with(strtolower($type->type->name), 'list') => $type->genericTypes[0],
            default => null,
        };

        if ($itemType instanceof TypeNode) {
            $type = $isList
                ? new GenericTypeNode(new IdentifierTypeNode('list'), [$itemType])
                : new GenericTypeNode(new IdentifierTypeNode('array'), [new IdentifierTypeNode('array-key'), $itemType]);

            return [[$type, $scope]];
        }

        return $isGenericArray || $type instanceof ArrayShapeNode ? [[$type, $scope]] : null;
    }

    /**
     * The container each rule key's `@var` PHPDoc declares, for keys whose
     * `.*` rules type the items: `array<string, V>` is a map, `list<V>` and
     * `array<int, V>` a list. `null` in the type is ignored (#296). Any other
     * `@var`, or a union of both, declares neither.
     *
     * @return array<string, 'map'|'list'>
     */
    protected function declaredContainers(): array
    {
        $containers = [];

        foreach (array_keys($this->varTypes) as $key) {
            $declared = array_unique(array_map(
                fn (array $member): ?string => $this->containerOf($member[0]),
                $this->documentedArrayMembers((string) $key, false) ?? [],
            ));

            if (count($declared) === 1 && $declared[0] !== null) {
                $containers[$key] = $declared[0];
            }
        }

        return $containers;
    }

    /**
     * The container one array type is; null when it does not say.
     *
     * @return 'map'|'list'|null
     */
    private function containerOf(TypeNode $type): ?string
    {
        if (! $type instanceof GenericTypeNode) {
            return null;
        }

        $name = strtolower($type->type->name);
        $keyType = count($type->genericTypes) === 2 && $type->genericTypes[0] instanceof IdentifierTypeNode
            ? strtolower($type->genericTypes[0]->name)
            : null;

        return match (true) {
            in_array($name, ['list', 'non-empty-list'], true) => 'list',
            ! in_array($name, ['array', 'non-empty-array'], true) => null,
            in_array($keyType, ['string', 'non-empty-string'], true) => 'map',
            in_array($keyType, ['int', 'positive-int', 'non-negative-int'], true) => 'list',
            default => null,
        };
    }

    /**
     * The request's rules, as Laravel gets them: `rules()` called through the
     * container (so its parameters are injected), and none without one.
     *
     * @return array<array-key, mixed>
     */
    protected function callRules(FormRequest $formRequest): array
    {
        if (! method_exists($formRequest, 'rules')) {
            return [];
        }

        return (array) app()->call([$formRequest, 'rules']);
    }

    /**
     * Whether a class gets a request type of its own: a form request, not
     * abstract, not `#[TypefinderIgnore]`d.
     *
     * @param  class-string  $requestClass
     */
    public function isEmittable(string $requestClass): bool
    {
        if (! is_subclass_of($requestClass, FormRequest::class)) {
            return false;
        }

        $reflectionClass = new ReflectionClass($requestClass);

        return ! $reflectionClass->isAbstract()
            && $reflectionClass->getAttributes(TypefinderIgnore::class, ReflectionAttribute::IS_INSTANCEOF) === [];
    }

    /**
     * {@see self::extract()}, or null when the request cannot be extracted:
     * `$onWarn` is told why, so one request never stops the others.
     *
     * @param  class-string<FormRequest>  $requestClass
     * @param  null|callable(string, \Throwable): void  $onWarn
     */
    public function tryExtract(string $requestClass, ?callable $onWarn = null): ?array
    {
        try {
            return $this->extract($requestClass);
        } catch (\Throwable $throwable) {
            if ($onWarn !== null) {
                $onWarn($requestClass, $throwable);
            }

            return null;
        }
    }

    /**
     * Discover and extract all FormRequests from a directory.
     *
     * @return list<array{name: string, fqcn: class-string, fields: list<array>}>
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

            $entry = $this->tryExtract($className, $onWarn);
            if ($entry !== null) {
                $results[] = $entry;
            }
        }

        return $results;
    }

    /**
     * Parse all rules into a structured fields array.
     *
     * The dotted rule names are folded into a tree first, so a rule at any
     * depth lands below its own parent: `a.b.*.c` is `a` → `b` → `*` → `c`.
     * The confirmation keys of `confirmed` rules and the keys of
     * `#[TypefinderOverrides]` are added to the tree the same way.
     *
     * @param  array<array-key, mixed>  $rules
     * @param  array<string, string>  $overrides  type by dotted key
     * @return list<array>
     */
    protected function parseRules(array $rules, array $overrides = []): array
    {
        $root = ['rules' => null, 'children' => []];
        $this->ruleKeys = [];
        $this->confirmations = [];

        while ($rules !== []) {
            $fieldName = array_key_first($rules);
            $fieldRules = $rules[$fieldName];
            unset($rules[$fieldName]);

            // `Rule::forEach()` returning keyed rules: rules for the keys below.
            if ($fieldRules instanceof NestedRules) {
                $fieldRules = $this->compileNestedRules($fieldRules, (string) $fieldName);

                if (is_array($fieldRules) && ! array_is_list($fieldRules)) {
                    foreach ($fieldRules as $key => $rule) {
                        $rules[$fieldName.'.'.$key] = $rule;
                    }

                    continue;
                }
            }

            $this->ruleKeys[] = (string) $fieldName;
            $node = &$this->treeNode($root, (string) $fieldName);
            $node['rules'] = $this->normalizeRules($fieldRules);
            unset($node);
        }

        $this->addConfirmations($root);

        foreach ($overrides as $key => $type) {
            $key = (string) $key;
            // `'key?' => 'type'` declares an optional key (#233).
            $optional = str_ends_with($key, '?');
            $node = &$this->treeNode($root, $optional ? substr($key, 0, -1) : $key);
            $node['override'] = $type;
            if ($optional) {
                $node['optionalOverride'] = true;
            }

            unset($node);
        }

        $fields = [];

        foreach ($root['children'] as $segment => $node) {
            $segment = (string) $segment;

            if ($segment === '*') {
                // The request body itself would be a list; a request type is an object.
                foreach ($this->ruleNames('*', $node) as $ruleName) {
                    $this->warnings[] = sprintf(
                        "rule '%s' was left out: a wildcard at the top level makes the request body a list, which a request type cannot express",
                        $ruleName,
                    );
                }

                continue;
            }

            $fields[] = $this->buildField($segment, $node, $segment);
        }

        return $fields;
    }

    /**
     * The node of the rule tree at a dotted key, created (with its parents)
     * when missing.
     *
     * @param  array{rules: ?list<mixed>, children: array<array-key, array>}  $root
     * @return array{rules: ?list<mixed>, children: array<array-key, array>, override?: string, optionalOverride?: true}
     */
    protected function &treeNode(array &$root, string $key): array
    {
        $node = &$root;

        foreach ($this->splitFieldName($key) as $segment) {
            $node['children'][$segment] ??= ['rules' => null, 'children' => []];
            $node = &$node['children'][$segment];
        }

        return $node;
    }

    /**
     * Add the key each `confirmed` rule compares with: `{key}_confirmation`
     * beside the key, or the key it names (`confirmed:pin_repeat`). It must
     * hold the same value, so it takes the key's other rules: the same type,
     * required and nullable as the key is. A key with rules of its own keeps them.
     *
     * @param  array{rules: ?list<mixed>, children: array<array-key, array>}  $root
     */
    protected function addConfirmations(array &$root): void
    {
        $isConfirmed = static fn (mixed $rule): bool => $rule === 'confirmed' || (is_string($rule) && str_starts_with($rule, 'confirmed:'));

        foreach ($this->ruleKeys as $key) {
            $rules = $this->treeNode($root, $key)['rules'] ?? [];
            // In any branch of a `Rule::when()` too (#232).
            $confirmed = array_values(array_filter(array_merge(...$this->variants($rules)), $isConfirmed));

            if ($confirmed === []) {
                continue;
            }

            $named = substr((string) $confirmed[0], strlen('confirmed:'));
            $confirmationKey = $named !== '' ? $named : $key.'_confirmation';
            $this->confirmations[$key] = $confirmationKey;

            $node = &$this->treeNode($root, $confirmationKey);

            if ($node['rules'] === null) {
                $node['rules'] = $this->withoutRule($rules, $isConfirmed);

                if (isset($this->varTypes[$key])) {
                    $this->varTypes[$confirmationKey] ??= $this->varTypes[$key];
                }
            }

            unset($node);
        }
    }

    /**
     * Normalized rules without those `$matches` picks, `Rule::when()` branches included.
     *
     * @param  list<mixed>  $rules
     * @param  callable(mixed): bool  $matches
     * @return list<mixed>
     */
    protected function withoutRule(array $rules, callable $matches): array
    {
        $kept = [];

        foreach ($rules as $rule) {
            if (is_array($rule) && array_key_exists('when', $rule)) {
                $kept[] = ['when' => array_map(fn (array $branch): array => $this->withoutRule($branch, $matches), $rule['when'])];
            } elseif (! $matches($rule)) {
                $kept[] = $rule;
            }
        }

        return $kept;
    }

    /**
     * Take the query-string parameters out of the fields: those whose rule
     * key, or a rule key below them, is tagged `@query`.
     *
     * @param  list<array>  $fields
     * @param  ReflectionClass<object>  $reflectionClass
     * @return array{list<array>, list<array>} the remaining (body) fields and the query fields
     */
    protected function separateQueryFields(array $fields, ReflectionClass $reflectionClass): array
    {
        $tagged = QueryRuleKeys::of($reflectionClass);

        if ($tagged['unreadable'] > 0) {
            $this->warnings[] = sprintf(
                '%d @query %s ignored: only a rule key written as a string literal, or a spread whose keys can be read, can be tagged',
                $tagged['unreadable'],
                $tagged['unreadable'] === 1 ? 'tag was' : 'tags were',
            );
        }

        // The confirmation key of a tagged key is sent with it.
        $keys = $tagged['keys'];
        foreach ($tagged['keys'] as $key) {
            if (isset($this->confirmations[$key])) {
                $keys[] = $this->confirmations[$key];
            }
        }

        $queryNames = array_values(array_unique(array_map(
            fn (string $key): string => $this->segmentName($this->splitFieldName($key)[0]),
            $keys,
        )));

        $this->warnAboutUntaggedQueryKeys($keys, $queryNames);

        $isQuery = fn (array $field): bool => in_array($field['name'], $queryNames, true);

        return [
            array_values(array_filter($fields, fn (array $field): bool => ! $isQuery($field))),
            array_values(array_filter($fields, $isQuery)),
        ];
    }

    /**
     * A query parameter is a whole top-level key, so tagging `filter.page`
     * takes an untagged `filter.status` to the query type too: say so.
     *
     * @param  list<string>  $tagged  the tagged keys and their confirmation keys
     * @param  list<string>  $queryNames  the top-level names they put in the query type
     */
    protected function warnAboutUntaggedQueryKeys(array $tagged, array $queryNames): void
    {
        foreach ($this->ruleKeys as $key) {
            $top = $this->segmentName($this->splitFieldName($key)[0]);

            // A parent of a tagged key goes with it, and so do the keys below a tagged one.
            if (! in_array($top, $queryNames, true)
                || in_array($key, $tagged, true)
                || array_any($tagged, static fn (string $taggedKey): bool => str_starts_with($taggedKey, $key.'.') || str_starts_with($key, $taggedKey.'.'))) {
                continue;
            }

            $this->warnings[] = sprintf(
                "'%s' is not tagged @query, but is in the query type: a query parameter is typed as its whole top-level key '%s'",
                $key,
                $top,
            );
        }
    }

    /**
     * Split a rule name into its segments at every unescaped dot. Segments
     * keep their escapes (`\.`, `\*`), so a literal `\*` key is not confused
     * with the `*` wildcard; segmentName() removes them.
     *
     * @return list<string>
     */
    protected function splitFieldName(string $fieldName): array
    {
        return preg_split('/(?<!\\\\)\./', $fieldName) ?: [$fieldName];
    }

    /**
     * The property name of a segment: Laravel's `\.` and `\*` escapes removed.
     */
    protected function segmentName(string $segment): string
    {
        return str_replace(['\.', '\*'], ['.', '*'], $segment);
    }

    /**
     * Build one field from a node of the rule tree, with its nested shape.
     *
     * @param  array{rules: ?list<mixed>, children: array<array-key, array>, override?: string, optionalOverride?: true}  $node
     * @param  string  $path  dotted rule name of the node, for warnings
     * @return array{name: string, type: mixed, required: bool, nullable: bool, children?: list<array>, arrayDepth?: int, nullableItems?: list<bool>, container?: 'map'|'both'}
     */
    protected function buildField(string $segment, array $node, string $path): array
    {
        $rules = $node['rules'] ?? [];
        $shape = $this->resolveShape($node, $path);

        $field = [
            'name' => $this->segmentName($segment),
            'type' => $shape['type'],
            'required' => match (true) {
                $node['rules'] !== null => $this->isRequired($rules),
                // A key only `#[TypefinderOverrides]` adds.
                $node['children'] === [] => true,
                // A parent without a rule of its own must be present when one of its keys must.
                default => $this->anyKeyRequired($node),
            },
            'nullable' => $this->isNullable($rules),
        ];

        // `#[TypefinderOverrides]` replaces the type, nested shape included.
        if (isset($node['override'])) {
            $field['type'] = $node['override'];

            if (isset($node['optionalOverride'])) {
                $field['required'] = false;
            }

            return $field;
        }

        if (isset($shape['children'])) {
            $field['children'] = $shape['children'];
        }

        if (($shape['arrayDepth'] ?? 1) > 1) {
            $field['arrayDepth'] = $shape['arrayDepth'];
        }

        if (in_array(true, $shape['nullableItems'] ?? [], true)) {
            $field['nullableItems'] = $shape['nullableItems'];
        }

        if (isset($shape['container'])) {
            $field['container'] = $shape['container'];
        }

        return $field;
    }

    /**
     * Whether a node without rules of its own has a named key that must be
     * sent (a list of items has none).
     *
     * @param  array{rules: ?list<mixed>, children: array<array-key, array>}  $node
     */
    protected function anyKeyRequired(array $node): bool
    {
        if (isset($node['children']['*'])) {
            return false;
        }

        return array_any($node['children'], fn (array $child): bool => match (true) {
            // `'key?' => 'type'` in #[TypefinderOverrides] (#330).
            isset($child['optionalOverride']) => false,
            $child['rules'] !== null => $this->isRequired($child['rules']),
            $child['children'] === [] => true,
            default => $this->anyKeyRequired($child),
        });
    }

    /**
     * The keys the `array:a,b` rule of any branch allows; null without one,
     * or when a branch has an `array` rule that allows every key.
     *
     * @param  list<mixed>  $rules
     * @return ?list<string>
     */
    protected function allowedKeys(array $rules): ?array
    {
        $allowed = [];

        foreach ($this->variants($rules) as $variant) {
            if (! $this->isArrayRule($variant)) {
                continue;
            }

            $keys = $this->variantAllowedKeys($variant);
            if ($keys === null) {
                return null;
            }

            array_push($allowed, ...$keys);
        }

        return $allowed === [] ? null : array_values(array_unique($allowed));
    }

    /**
     * @param  list<mixed>  $rules  one variant
     * @return ?list<string>
     */
    private function variantAllowedKeys(array $rules): ?array
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, 'array:')) {
                $keys = array_values(array_filter(array_map(trim(...), $this->ruleParameters($rule)), static fn (string $key): bool => $key !== ''));

                return $keys === [] ? null : $keys;
            }
        }

        return null;
    }

    /**
     * Resolve the type of a rule-tree node.
     *
     * Returns a plain type, or `object` / `object-array` with `children`.
     * `arrayDepth` counts the array levels around an `object-array`
     * (`items.*.*.name` is 2); `container` says whether the outer one is a
     * map with string keys (`map`) or either (`both`), not a list (#259).
     *
     * @param  array{rules: ?list<mixed>, children: array<array-key, array>, override?: string, optionalOverride?: true}  $node
     * @return array{type: mixed, children?: list<array>, arrayDepth?: int, nullableItems?: list<bool>, container?: 'map'|'both'}
     */
    protected function resolveShape(array $node, string $path): array
    {
        if (isset($node['override'])) {
            return ['type' => $node['override']];
        }

        $rules = $node['rules'] ?? [];
        $ownType = $this->resolveType($rules);

        // The node's own rule decides, unless it has keys below it and is an
        // array or has no type of its own.
        if ($node['children'] === [] && in_array($ownType, [self::ARRAY_TYPE, self::LIST_TYPE], true)) {
            return ['type' => $this->documentedArrayType($path, $ownType === self::LIST_TYPE) ?? $ownType];
        }

        if ($node['children'] === [] || ($ownType !== 'unknown' && ! $this->isArrayRule($rules))) {
            return ['type' => $ownType];
        }

        // The branches of a `Rule::when()` that take something else than an array (#327).
        $others = [];
        foreach ($this->variants($rules) as $variant) {
            $type = $this->isArrayRule($variant) ? 'unknown' : $this->resolveVariantType($variant);
            if ($type !== 'unknown' && $type !== 'never') {
                $others[serialize($type)] = $type;
            }
        }

        $shape = $this->keyedShape($node, $path);

        return $others === [] ? $shape : ['type' => ['anyOf' => [isset($shape['children']) ? ['object' => $shape] : $shape['type'], ...array_values($others)]]];
    }

    /**
     * The type of a node that has keys below it, as {@see self::resolveShape()} returns it.
     *
     * @param  array{rules: ?list<mixed>, children: array<array-key, array>}  $node
     * @return array{type: mixed, children?: list<array>, arrayDepth?: int, nullableItems?: list<bool>, container?: 'map'|'both'}
     */
    private function keyedShape(array $node, string $path): array
    {
        $rules = $node['rules'] ?? [];

        $named = $node['children'];
        $wildcard = $named['*'] ?? null;
        unset($named['*']);
        $allowedKeys = $this->allowedKeys($rules);

        if ($wildcard === null) {
            $children = [];
            foreach ($named as $segment => $child) {
                $children[] = $this->buildField((string) $segment, $child, $path.'.'.$segment);
            }

            // `array:a,b` also allows the listed keys that have no rule.
            foreach ($allowedKeys ?? [] as $key) {
                if (! isset($named[$key])) {
                    $children[] = ['name' => $key, 'type' => 'unknown', 'required' => false, 'nullable' => false];
                }
            }

            return ['type' => 'object', 'children' => $children];
        }

        // `array:a,b` with `.*` rules: an object of those keys, each typed by the `.*` rules.
        if ($allowedKeys !== null) {
            $children = [];
            foreach ($allowedKeys as $key) {
                if (! isset($named[$key])) {
                    $children[] = ['required' => false] + $this->buildField($key, $wildcard, $path.'.'.$key);

                    continue;
                }

                // A key's own rules win; the `.*` rules below it still apply.
                $child = $named[$key];
                if ($child['children'] === []) {
                    $child['children'] = $wildcard['children'];
                }

                $children[] = $this->buildField($key, $child, $path.'.'.$key);
            }

            return ['type' => 'object', 'children' => $children];
        }

        if ($named !== []) {
            // A list and a keyed object at once has no TypeScript shape. The
            // wildcard wins; say which keys were dropped.
            $this->warnings[] = sprintf(
                "'%s' has rules for both every item ('%s.*') and named keys (%s); the named keys were left out",
                $path,
                $path,
                implode(', ', array_map(fn (int|string $segment): string => $this->segmentName((string) $segment), array_keys($named))),
            );
        }

        $item = $this->resolveShape($wildcard, $path.'.*');
        $itemNullable = $wildcard['rules'] !== null && $this->isNullable($wildcard['rules']);
        $container = $this->container($path, $rules);

        if (isset($item['children'])) {
            $depth = ($item['arrayDepth'] ?? 0) + 1;

            return [
                'type' => 'object-array',
                'children' => $item['children'],
                'arrayDepth' => $depth,
                // Whether the items are nullable, from the outer array in.
                'nullableItems' => [$itemNullable, ...($item['nullableItems'] ?? array_fill(0, $depth - 1, false))],
            ] + ($container === 'list' ? [] : ['container' => $container]);
        }

        if ($itemNullable) {
            $item['type'] = is_string($item['type']) ? $item['type'].' | null' : ['anyOf' => [$item['type'], 'null']];
        }

        return ['type' => match ($container) {
            'list' => $this->arrayOf($item['type']),
            'map' => $this->recordOf($item['type']),
            'both' => is_string($item['type'])
                ? $this->arrayOf($item['type']).' | '.$this->recordOf($item['type'])
                : ['anyOf' => [$this->arrayOf($item['type']), $this->recordOf($item['type'])]],
        }];
    }

    /**
     * What a node whose `.*` rules type its items holds: what its key's
     * `@var` PHPDoc declares; else, when an `array` rule without `list`
     * lets it through (`array` accepts both, #259), a list or a map with
     * string keys; else a list.
     *
     * @param  list<mixed>  $rules  the node's own rules
     * @return 'list'|'map'|'both'
     */
    protected function container(string $path, array $rules): string
    {
        if (isset($this->declaredContainers[$path])) {
            return $this->declaredContainers[$path];
        }

        $acceptsMap = array_any(
            $this->variants($rules),
            static fn (array $variant): bool => ! in_array('list', $variant, true) && array_any(
                $variant,
                static fn (mixed $rule): bool => is_string($rule) && explode(':', $rule)[0] === 'array',
            ),
        );

        return $acceptsMap ? 'both' : 'list';
    }

    /**
     * Every rule name at or below a node, for warnings.
     *
     * @param  array{rules: ?list<mixed>, children: array<array-key, array>}  $node
     * @return list<string>
     */
    protected function ruleNames(string $path, array $node): array
    {
        $names = $node['rules'] === null ? [] : [$path];

        foreach ($node['children'] as $segment => $child) {
            $names = [...$names, ...$this->ruleNames($path.'.'.$segment, $child)];
        }

        return $names;
    }

    /**
     * The enum a `Rule::enum()` accepts, with the backing values it is
     * narrowed to by `->only(…)` or `->except(…)`.
     *
     * @return array{enum: class-string, only?: non-empty-list<int|string>, except?: non-empty-list<int|string>}
     */
    protected function resolveEnumRule(Enum $enum): array
    {
        $reflectionClass = new ReflectionClass($enum);
        $type = ['enum' => $reflectionClass->getProperty('type')->getValue($enum)];

        // Like the rule itself: with `only` set, `except` is never looked at.
        $only = (array) $reflectionClass->getProperty('only')->getValue($enum);
        $subset = $only === [] ? 'except' : 'only';
        $cases = $only === [] ? (array) $reflectionClass->getProperty('except')->getValue($enum) : $only;

        $values = [];
        foreach ($cases as $case) {
            if (! $case instanceof BackedEnum) {
                // A pure enum case has no value to narrow the type with.
                return $type;
            }

            $values[] = $case->value;
        }

        return $values === [] ? $type : [...$type, $subset => $values];
    }

    /**
     * Resolve the TypeScript type from a set of rules.
     *
     * Laravel applies every rule of a field, so `Rule::enum()`, `Rule::in()`
     * and `in:` narrow the type wherever they sit in the list. Rules with a
     * `Rule::when()` are typed as the union of its branches.
     *
     * @param  list<mixed>  $rules  normalized ({@see self::normalizeRules()})
     */
    protected function resolveType(array $rules): mixed
    {
        $types = [];

        foreach ($this->variants($rules) as $variant) {
            $type = $this->resolveVariantType($variant);
            $types[serialize($type)] = $type;
        }

        // A branch that states no type (the empty default of `Rule::when()`) adds nothing.
        if (count($types) > 1) {
            unset($types[serialize('unknown')]);
        }

        $types = array_values($types);

        return count($types) === 1 ? $types[0] : ['anyOf' => $types];
    }

    /**
     * The type of one variant of a field's rules: a rule list without
     * `Rule::when()`.
     *
     * @param  list<mixed>  $rules
     */
    protected function resolveVariantType(array $rules): mixed
    {
        // No value gets past `prohibited` or `missing`.
        foreach (self::NEVER_RULES as $never) {
            if (in_array($never, $rules, true)) {
                return 'never';
            }
        }

        foreach ($rules as $rule) {
            if ($rule instanceof Enum) {
                return $this->resolveEnumRule($rule);
            }
        }

        $declared = $this->declaredType($rules);
        $values = $this->inValues($rules);

        if ($values === null) {
            return $declared;
        }

        // On an array, `in` checks every item.
        if ($this->isArrayRule($rules)) {
            $itemType = $this->inType($values, 'unknown');

            return $itemType === null ? $declared : ['arrayOf' => $itemType];
        }

        // Null when the values cannot be written in the declared type (`boolean` with `in:1`).
        return $this->inType($values, $declared) ?? $declared;
    }

    /**
     * The type of the values an `in` rule accepts, on a field of the declared
     * type; null when they cannot be written in it or there are none.
     *
     * @param  list<mixed>  $values
     */
    protected function inType(array $values, mixed $declared): mixed
    {
        // The cases of one backed enum: that enum, narrowed to them.
        $first = $values[0] ?? null;
        if ($first instanceof BackedEnum && array_all($values, static fn (mixed $value): bool => $value instanceof $first)) {
            return ['enum' => $first::class, 'only' => array_map(static fn (BackedEnum $case): int|string => $case->value, $values)];
        }

        // What Laravel compares: an enum case by its value (a pure one by its name).
        $values = array_values(array_filter(
            array_map(static fn (mixed $value): mixed => $value instanceof UnitEnum ? enum_value($value) : $value, $values),
            is_scalar(...),
        ));

        // No value to narrow to (`Rule::in([])`, often a list built from input
        // that is empty here): the values cannot be known statically (#230).
        if ($values === []) {
            return null;
        }

        if ($declared === 'string') {
            return ['in' => array_values(array_unique(array_map(
                static fn (bool|int|float|string $value): string => is_bool($value) ? ($value ? '1' : '') : (string) $value,
                $values,
            )))];
        }

        if ($declared === 'number') {
            if (! array_all($values, static fn (mixed $value): bool => ! is_bool($value) && is_numeric($value))) {
                return null;
            }

            return ['in' => array_map(static fn (int|float|string $value): int|float => is_string($value) ? $value + 0 : $value, $values)];
        }

        if ($declared !== 'unknown') {
            return null;
        }

        // With no declared type the values keep their own: `Rule::in([1, 2])` is `1 | 2`.
        $bools = array_values(array_filter($values, is_bool(...)));
        $others = array_values(array_filter($values, static fn (mixed $value): bool => ! is_bool($value)));

        $boolType = match (true) {
            $bools === [] => null,
            in_array(true, $bools, true) && in_array(false, $bools, true) => 'boolean',
            default => $bools[0] ? 'true' : 'false',
        };

        if ($boolType === null) {
            return ['in' => $others];
        }

        return $others === [] ? $boolType : ['anyOf' => [['in' => $others], $boolType]];
    }

    /**
     * The values the first `Rule::in()` or `in:` rule accepts, with their
     * own types, or null when the rules have none.
     *
     * @param  list<mixed>  $rules
     * @return ?list<mixed>
     */
    protected function inValues(array $rules): ?array
    {
        foreach ($rules as $rule) {
            if ($rule instanceof In) {
                return array_values((array) new ReflectionProperty($rule, 'values')->getValue($rule));
            }

            if (is_string($rule) && str_starts_with($rule, 'in:')) {
                return $this->ruleParameters($rule);
            }
        }

        return null;
    }

    /**
     * The type the rules declare, or `unknown`: `accepted` / `declined`,
     * else the first primitive rule (`string`, `integer`, `array:keys`,
     * `Rule::anyOf()`, …), else the first format rule (`digits`, `email`, …).
     *
     * @param  list<mixed>  $rules
     */
    protected function declaredType(array $rules): mixed
    {
        foreach ($rules as $rule) {
            if (is_string($rule) && isset(self::ACCEPTANCE_RULES[$rule])) {
                return self::ACCEPTANCE_RULES[$rule];
            }
        }

        $format = null;

        foreach ($rules as $rule) {
            // Rule::anyOf([...]) is Laravel 13+ only.
            if (class_exists(AnyOf::class) && $rule instanceof AnyOf) {
                $types = $this->resolveAnyOfTypes($rule);

                if ($types !== []) {
                    return count($types) === 1 ? $types[0] : ['anyOf' => $types];
                }

                continue;
            }

            if (! is_string($rule)) {
                continue;
            }

            // 'array:name,email' — only the listed keys are allowed
            if (str_starts_with($rule, 'array:')) {
                return $this->keyedArrayType($this->ruleParameters($rule));
            }

            $ruleName = explode(':', $rule)[0];

            if (isset(self::PRIMITIVE_RULES[$ruleName])) {
                // `list` lets only a list through, so it narrows `array` wherever it sits (#255).
                if ($ruleName === 'array' && in_array('list', $rules, true)) {
                    return self::LIST_TYPE;
                }

                return self::PRIMITIVE_RULES[$ruleName];
            }

            $format ??= self::FORMAT_RULES[$ruleName] ?? null;
        }

        return $format ?? 'unknown';
    }

    /**
     * Whether the rules declare the field an array (`array`, `array:keys`,
     * `list` or `Rule::array()`), wherever the rule sits in the list.
     *
     * @param  list<mixed>  $rules
     */
    protected function isArrayRule(array $rules): bool
    {
        return array_any(
            $this->variants($rules),
            static fn (array $variant): bool => array_any(
                $variant,
                static fn (mixed $rule): bool => is_string($rule) && in_array(explode(':', $rule)[0], ['array', 'list'], true),
            ),
        );
    }

    /**
     * Wrap a wildcard item type as an array type. Structured item types
     * (enum, in, anyOf) are rendered later, so they are wrapped as `arrayOf`.
     *
     * @return string|array{arrayOf: mixed}
     */
    protected function arrayOf(mixed $itemType): string|array
    {
        if (! is_string($itemType)) {
            return ['arrayOf' => $itemType];
        }

        return (str_contains($itemType, ' | ') ? '('.$itemType.')' : $itemType).'[]';
    }

    /**
     * Wrap a wildcard item type as a map with string keys. Structured item
     * types are rendered later, so they are wrapped as `recordOf`.
     *
     * @return string|array{recordOf: mixed}
     */
    protected function recordOf(mixed $itemType): string|array
    {
        if (! is_string($itemType)) {
            return ['recordOf' => $itemType];
        }

        return 'Record<string, '.$itemType.'>';
    }

    /**
     * Object type for `array:a,b` — only the listed keys are allowed, and
     * none of them is required by the rule itself.
     *
     * @param  list<string>  $keys
     */
    protected function keyedArrayType(array $keys): string
    {
        $members = [];

        foreach ($keys as $key) {
            $key = trim($key);
            if ($key === '') {
                continue;
            }

            $members[] = TypeScriptRenderer::propertyKey($key).'?: unknown';
        }

        if ($members === []) {
            return self::ARRAY_TYPE;
        }

        return '{ '.implode('; ', $members).' }';
    }

    /**
     * Check if the field is required: in every branch of its rules.
     *
     * @param  list<mixed>  $rules
     */
    protected function isRequired(array $rules): bool
    {
        return array_all($this->variants($rules), static function (array $variant): bool {
            // `sometimes` runs the other rules only when the key was sent.
            if (in_array('sometimes', $variant, true)) {
                return false;
            }

            // `present` allows an empty value, but the key itself must be sent;
            // `accepted` and `declined` require the key as `required` does.
            return array_any($variant, static fn (mixed $rule): bool => in_array($rule, ['required', 'present', 'accepted', 'declined'], true));
        });
    }

    /**
     * Check if the field is nullable: in any branch of its rules.
     *
     * @param  list<mixed>  $rules
     */
    protected function isNullable(array $rules): bool
    {
        return array_any($this->variants($rules), fn (array $variant): bool => in_array('nullable', $variant, true)
            // `Rule::anyOf()` gets the null, unless `required` stops it first (#321).
            || ! in_array('required', $variant, true) && array_any($variant, $this->acceptsNull(...)));
    }

    /**
     * Whether a rule is a `Rule::anyOf()` with a rule set that lets null through.
     */
    private function acceptsNull(mixed $rule): bool
    {
        return class_exists(AnyOf::class) && $rule instanceof AnyOf && array_any(
            (array) new ReflectionProperty($rule, 'rules')->getValue($rule),
            // A keyed set has the rules of the value's keys, not of the value.
            fn (mixed $ruleSet): bool => (! is_array($ruleSet) || ! Arr::isAssoc($ruleSet)) && $this->isNullable($this->normalizeRules($ruleSet)),
        );
    }

    /**
     * Normalize a field's rules once, so the resolvers only see rule strings
     * (`|`-separated ones split) and the rule objects they read (`In`,
     * `Enum`, `AnyOf`), plus a `['when' => [rules, defaultRules]]` entry
     * for each `Rule::when()`.
     *
     * @return list<mixed>
     */
    protected function normalizeRules(mixed $rules): array
    {
        if ($rules === null) {
            return [];
        }

        if (is_string($rules)) {
            return array_map($this->canonicalRule(...), explode('|', $rules));
        }

        $normalized = [];

        foreach (is_array($rules) ? $rules : [$rules] as $rule) {
            array_push($normalized, ...$this->normalizeRule($rule));
        }

        return array_map(fn (mixed $rule): mixed => is_string($rule) ? $this->canonicalRule($rule) : $rule, $normalized);
    }

    /**
     * A rule string with its name as the resolvers compare it. Laravel reads
     * a name in any case (`String`, `requiredIf`) and with spaces around it,
     * and `int` / `bool` as `integer` / `boolean` (#319). A name that is
     * not a plain word (a rule class) is left as written.
     */
    private function canonicalRule(string $rule): string
    {
        [$name, $parameters] = explode(':', $rule, 2) + [1 => null];

        if (preg_match('/^\s*[A-Za-z][\w -]*$/', $name) !== 1) {
            return $rule;
        }

        $name = preg_match('/^[a-z0-9_]+$/', $name) === 1 ? $name : Str::snake(Str::studly(trim($name)));
        $name = ['int' => 'integer', 'bool' => 'boolean'][$name] ?? $name;

        return $parameters === null ? $name : $name.':'.$parameters;
    }

    /**
     * One rule of a list, normalized ({@see self::normalizeRules()}).
     *
     * @return list<mixed>
     */
    protected function normalizeRule(mixed $rule): array
    {
        // Rule::date(), Rule::numeric(), Rule::string(), Rule::array(), …
        foreach (self::STRINGABLE_RULES as $class) {
            if ($rule instanceof $class) {
                return explode('|', (string) $rule);
            }
        }

        // Rule::url(), Rule::uuid(), Rule::confirmed(), Rule::requiredIf…: [name, ...parameters]
        if (interface_exists(ParameterizedRule::class) && $rule instanceof ParameterizedRule) {
            return [$this->ruleString($rule->toArray())];
        }

        // The ['max', 10] form.
        if (is_array($rule) && array_is_list($rule) && is_string($rule[0] ?? null)) {
            return [$this->ruleString($rule)];
        }

        if ($rule instanceof ConditionalRules) {
            return [['when' => [$this->conditionalBranch($rule, true), $this->conditionalBranch($rule, false)]]];
        }

        if ($rule instanceof NestedRules) {
            $compiled = $this->compileNestedRules($rule, '');

            return is_array($compiled) && ! array_is_list($compiled) ? [] : $this->normalizeRules($compiled);
        }

        return match (true) {
            $rule instanceof File => ['file'],
            $rule instanceof Password => ['string'],
            $rule instanceof Email => ['email'],
            $rule instanceof Dimensions => ['dimensions'],
            default => [$rule],
        };
    }

    /**
     * The parameters of a rule string, parsed as Laravel parses them.
     *
     * @return list<string>
     */
    private function ruleParameters(string $rule): array
    {
        // `in:` has none, which `str_getcsv()` gives as one null.
        return array_values(array_filter(str_getcsv(explode(':', $rule, 2)[1] ?? '', ',', '"', '\\'), is_string(...)));
    }

    /**
     * A rule string from a rule name and its parameters, which are quoted
     * where {@see self::ruleParameters()} would split them (#322).
     *
     * @param  list<mixed>  $parts
     */
    protected function ruleString(array $parts): string
    {
        $name = (string) array_shift($parts);
        $parameters = array_map(
            static fn (mixed $parameter): string => is_scalar($parameter) || $parameter instanceof UnitEnum
                ? (string) ($parameter instanceof UnitEnum ? enum_value($parameter) : $parameter)
                : '',
            $parts,
        );

        $parameters = array_map(
            static fn (string $parameter): string => strpbrk($parameter, ',"') === false ? $parameter : '"'.str_replace('"', '""', $parameter).'"',
            $parameters,
        );

        return $parameters === [] ? $name : $name.':'.implode(',', $parameters);
    }

    /**
     * The normalized rules of one branch of a `Rule::when()`.
     *
     * @return list<mixed>
     */
    protected function conditionalBranch(ConditionalRules $rules, bool $passes): array
    {
        try {
            return $this->normalizeRules($passes ? $rules->rules() : $rules->defaultRules());
        } catch (\Throwable $throwable) {
            $this->warnings[] = sprintf('a Rule::when() branch could not be read (%s); it was left out', $throwable->getMessage());

            return [];
        }
    }

    /**
     * The rules a `Rule::forEach()` callback returns for one item, called with
     * no item value; null (with a warning) when it cannot be called so.
     */
    protected function compileNestedRules(NestedRules $rules, string $attribute): mixed
    {
        try {
            $callback = new ReflectionProperty($rules, 'callback')->getValue($rules);

            return $callback(null, $attribute, [], []);
        } catch (\Throwable $throwable) {
            $this->warnings[] = sprintf(
                "the Rule::forEach() rules of '%s' could not be read (%s); its type is unknown",
                $attribute,
                $throwable->getMessage(),
            );

            return null;
        }
    }

    /**
     * The rule lists a field can end up with: its rules, or one list per
     * combination of `Rule::when()` branches.
     *
     * @param  list<mixed>  $rules  normalized
     * @return non-empty-list<list<mixed>>
     */
    protected function variants(array $rules): array
    {
        $variants = [[]];

        foreach ($rules as $rule) {
            if (! is_array($rule) || ! array_key_exists('when', $rule)) {
                $variants = array_map(static fn (array $variant): array => [...$variant, $rule], $variants);

                continue;
            }

            $next = [];
            foreach ($rule['when'] as $branch) {
                foreach ($this->variants($branch) as $branchVariant) {
                    foreach ($variants as $variant) {
                        $next[] = [...$variant, ...$branchVariant];
                    }
                }
            }

            // Too many combinations to type: the condition is left out.
            if (count($next) <= self::MAX_VARIANTS) {
                $variants = $next;
            }
        }

        return $variants;
    }

    /**
     * Resolve the types of a Rule::anyOf() instance: each inner rule set is
     * resolved independently, then deduplicated. A keyed set is an object.
     *
     * @return list<mixed>
     */
    protected function resolveAnyOfTypes(AnyOf $anyOf): array
    {
        $types = [];

        foreach ((array) new ReflectionProperty($anyOf, 'rules')->getValue($anyOf) as $ruleSet) {
            $type = is_array($ruleSet) && Arr::isAssoc($ruleSet)
                ? $this->keyedRuleSetType($ruleSet)
                : $this->resolveType($this->normalizeRules($ruleSet));
            $types[serialize($type)] = $type;
        }

        return array_values($types);
    }

    /**
     * The object a keyed rule set of `Rule::anyOf()` validates: its (dotted)
     * keys are those of the value (#320).
     *
     * @param  array<array-key, mixed>  $ruleSet
     */
    private function keyedRuleSetType(array $ruleSet): mixed
    {
        $root = ['rules' => null, 'children' => []];

        foreach ($ruleSet as $key => $rules) {
            $node = &$this->treeNode($root, (string) $key);
            $node['rules'] = $this->normalizeRules($rules);
            unset($node);
        }

        $shape = $this->resolveShape($root, 'Rule::anyOf()');

        return isset($shape['children']) ? ['object' => $shape] : $shape['type'];
    }

    /**
     * Create a FormRequest instance for rule extraction.
     *
     * `build()` injects the constructor's dependencies (#329) without the
     * container's afterResolving hooks, which would trigger validation before
     * we even call rules(). We then set the container manually so that rules()
     * can use container->call() if needed.
     *
     * @param  class-string<FormRequest>  $requestClass
     */
    protected function createRequestInstance(string $requestClass): FormRequest
    {
        /** @var FormRequest $instance */
        $instance = app()->build($requestClass);
        $instance->setContainer(app());

        return $instance;
    }

    /**
     * Resolve the fully qualified class name from a PHP file.
     */
    /**
     * Stub route + user resolvers with a NullSafeProxy so rules() can
     * reference `$this->route(...)` / `$this->user(...)` without a loaded
     * route or auth context.
     */
    protected function applyNullSafeResolvers(FormRequest $formRequest): void
    {
        $formRequest->setRouteResolver(fn (): NullSafeProxy => new NullSafeProxy);
        $formRequest->setUserResolver(fn ($guard = null): NullSafeProxy => new NullSafeProxy);
    }

    /**
     * Call rules() with no user and no route, reading a property or an
     * offset of either as null, the way PHP does without Laravel's error
     * handler. For a value passed on to a typed parameter, which the proxy
     * cannot be: `$this->rulesFor($this->user()->id)` with `?int $userId` (#258).
     *
     * @return array<array-key, mixed>
     */
    protected function callRulesWithNullContext(FormRequest $formRequest): array
    {
        $formRequest->setRouteResolver(static fn (): null => null);
        $formRequest->setUserResolver(static fn ($guard = null): null => null);

        set_error_handler(
            static function (int $level, string $message, string $file, int $line): bool {
                if (str_starts_with($message, 'Attempt to read property') || str_starts_with($message, 'Trying to access array offset on')) {
                    return true;
                }

                throw new ErrorException($message, 0, $level, $file, $line);
            },
            E_WARNING,
        );

        try {
            return $this->callRules($formRequest);
        } finally {
            restore_error_handler();
        }
    }

    /**
     * When every rules() call fails, fall back to the class-level
     * #[TypefinderOverrides(...)] attribute as the full field set.
     * Returns null if the attribute is absent.
     *
     * Dotted keys nest, as they do next to rules.
     *
     * @return ?list<array>
     */
    protected function synthesizeFieldsFromOverrides(ReflectionClass $reflectionClass): ?array
    {
        $overrides = $this->getTypeOverrides($reflectionClass);

        return $overrides === [] ? null : $this->parseRules([], $overrides);
    }

    /**
     * @return array<string, string>
     */
    protected function getTypeOverrides(ReflectionClass $reflectionClass): array
    {
        $attrs = $reflectionClass->getAttributes(TypefinderOverrides::class, ReflectionAttribute::IS_INSTANCEOF);
        if ($attrs === []) {
            return [];
        }

        return $this->bareClassNames->qualifyAll($attrs[0]->newInstance()->overrides, $reflectionClass->getName());
    }
}
