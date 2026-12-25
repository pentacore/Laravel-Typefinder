# Typefinder reference

Detailed reference material for agents that need more than the surface-level skill prompt.

## Command

```
php artisan typefinder:generate [--debug] [--json] [--check] [--strict] [--only=<path>]...
```

| Flag | Purpose |
|---|---|
| `--json` | Emit a single structured JSON object to stdout. Suppresses human output. |
| `--debug` | Emit `[typefinder]`-prefixed diagnostic lines, one per extracted class. |
| `--check` | Dry-run: generate into a temp directory, diff against on-disk output, exit non-zero if they differ. Writes no files. Only meaningful when the output is committed (`gitignore_generated` => false); with ignored output, generate in CI instead. |
| `--strict` | Exit 1 if the run produced any warning (files are still written). Combine with `--check` or add it to the regular generate step in CI. |
| `--only=<path>` | Extract only the given absolute paths, plus what changed since the last run. Repeatable. Meant for the Vite plugin; run a full generate by hand. |

`php artisan typefinder:watch` is the long-lived process the Vite plugin talks to over stdin. Do not run it yourself. It answers each request in a fresh worker, so an edited class, its attributes included, is read as it is now.

## Emitted categories

| Category | Default | Path | Source |
|---|---|---|---|
| Models | on | `{output_path}/models/{Name}.d.ts` (+ `{Name}Create` / `{Name}Update`) | `app/Models/*` |
| Enums | on | `{output_path}/enums/{Name}.d.ts` (or `.ts` when `emit_values` on) | `app/Enums/*` (backed) |
| Form Requests | on | `{output_path}/requests/{Name}.d.ts` (+ `{Name}Query` for rule keys tagged `@query`) | `app/Http/Requests/*` |
| Pivots | on | `{output_path}/models/{Name}Pivot.d.ts` | derived from `belongsToMany` / `morphToMany` |
| Resources | on | `{output_path}/resources/{Name}.d.ts` | `app/Http/Resources/*` |
| Pages | off | `{output_path}/pages.d.ts` (single file) | controller actions tagged `#[TypefinderPage]` (prop types: TypeScript, class-strings or PHPDoc types such as `array{id: int}`, converted) |
| Broadcasting | off | `{output_path}/broadcasting.d.ts` (single file) | classes implementing `ShouldBroadcast` (payload: `#[TypefinderBroadcast(payload:)]`, else a `@return array{…}` on `broadcastWith()`, else its values, else the public properties) |
| Helpers | always | `{output_path}/helpers.d.ts` | built-in generic response wrappers |
| Category barrels | with the category | `{output_path}/{category}/index.d.ts` | re-export every type of every file, companions included |
| Top-level barrel | always | `{output_path}/index.d.ts` | re-exports every active category |

## Cast type map

| PHP cast | TS type |
|---|---|
| `string`, `hashed`, `encrypted`, `decimal` | `string` |
| `integer`, `int`, `float`, `real`, `double`, `timestamp` | `number` |
| `boolean`, `bool` | `boolean` |
| `datetime`, `date`, `immutable_datetime`, `immutable_date`, `custom_datetime`, `immutable_custom_datetime` | `string` |
| `array`, `collection`, `encrypted:array`, `encrypted:collection`, `AsCollection`, `AsEncryptedCollection` | `unknown[] \| Record<string, unknown>` |
| `object`, `encrypted:object`, `AsArrayObject`, `AsEncryptedArrayObject`, `AsFluent` | `Record<string, unknown>` |
| `json`, `encrypted:json` | `unknown` |
| `AsStringable`, `AsUri`, `AsHtmlString`, `AsBinary:uuid`, `AsBinary:ulid` | `string` |
| `AsVector` | `number[]` |

- A backed enum is a reference to its generated type; a pure enum is the union of its case names.
- `AsEnumCollection:{Enum}` and `AsEnumArrayObject:{Enum}` are a list of the enum, e.g. `PostStatus[]`.
- A cast with parameters (`decimal:2`, `datetime:Y-m-d`) and no exact match has the type of the part before the first `:`.
- Any other cast is `unknown`, with a warning.

## Type resolution precedence — models

For a model attribute, highest first:

1. `#[TypefinderOverrides([...])]` on the model class.
2. The return type of an accessor (read type only). An accessor without one keeps the column's type, with a warning.
3. The cast (see below), backed enums included.
4. The database column type.

Relationships are optional fields, typed from the related model. A model with no generated type (from a package, ignored, outside `models.paths`) is `unknown` with a warning unless `typefinder.models.type_map` has it.

`{Name}Create` leaves out what the server fills in (primary key, timestamps, generated columns) and makes nullable and defaulted columns optional. `{Name}Update` makes every field optional and drops `immutable_on_update`. Both have only mass-assignable attributes (unless `models.respect_mass_assignment` is off); tune them with `#[TypefinderWriteShape]`.

## Form requests

- `required` / `present` → required key; anything else is optional. `nullable` adds `| null`. `prohibited` / `missing` → `never`.
- `rules()` runs without a user, route or input. A branch on request state is typed from the branch taken then, with a warning: write it as `Rule::when()`, or declare the fields with `#[TypefinderOverrides]` (a key ending in `?` is optional, a dotted key reaches a nested field).
- `array` without rules for its items is `unknown[] | Record<string, unknown>`; a `@var` PHPDoc on the rule key gives its type.

## Type resolution precedence — resources

For a `JsonResource` subclass, the first match wins:

1. `#[TypefinderIgnore]` → no file. A `JsonApiResource` gets a type only from an attribute (2 or 3).
2. `#[TypefinderResource(shape: [...])]`.
3. `#[TypefinderResource(model: X::class, omit: [...], extend: [...])]`. An `extend` key replaces the model's key.
4. PHPDoc `@return array{…}` on `toArray()` (`@typefinder-return` > `@phpstan-return` > `@psalm-return` > `@return`; use the first for a shape that static analysis rejects, with class names fully qualified). Applies even with `infer_from_model_name` off; never to abstract classes. `array<string, mixed>` (the `make:resource` stub), plain `array` and `list<…>` are not shapes and fall through. Classes inside the shape resolve only to generated models, enums and resources; `Carbon`/`DateTimeInterface` become `string`, collections become arrays, `stdClass` becomes `Record<string, unknown>`; any other class becomes `unknown` with a warning. A bare `AnonymousResourceCollection` has the type of the `XResource::collection(…)` call that builds the key. Without a `@return` shape on the resource's own `toArray()`, a body whose every `return` is built only from documented helpers (`$this->m()`, `self::m()`, `static::m()`; an undocumented helper is composed from its own body), a documented or composed `parent::toArray()` (not `JsonResource`'s own) and literal keys is composed into a shape: with spreads, `array_merge()` and literal keys a later key wins; a key repeated in a return that uses `+`, `merge()`, `mergeWhen()` or `mergeUnless()`, a later optional/conditional key over an earlier one, an open helper shape that is not the first part of its return (or sits beside `+` / a merge call), a merge call inside a helper or parent `toArray()` without a `@return` shape, `+` together with a merge call, or a merge call that may add nothing (an empty array, a helper whose keys are all optional) followed by more keys means no composition. Keys inside `mergeWhen()` / `mergeUnless()`, `when*()` / `unless()` / `transform()` values without a default and keys missing from some return are optional. Literal keys are `unknown` with one warning per resource (`… composes a shape but "k" has no documented type — add @return array{…} to toArray()`). At least one delegated part is needed (a purely literal body falls through), at most 3 delegations deep; any untypeable part (variable, foreign call, computed key) means no composition. No composition always falls back as before (name convention or skipped), silently. Helper docs resolve names in the helper's declaring file.
5. A `ResourceCollection` that does not override `toArray()` (or only returns the parent's) → a list of the resource it collects (`#[Collects]`, `$collects`, or its name).
6. Name convention `{Model}Resource` → `{Model}` (only when `infer_from_model_name` is true and the model has a generated type).
7. A `toArray()` that returns only literal keys → those keys, with values typed where certain (`unknown` otherwise). `new XResource(…)` over a relation that may be empty adds `| null`; `XResource::collection(…)` is `XResource[]`, or `XResource[] | Record<string, XResource>` when the resource preserves its keys.
8. Otherwise skipped with a warning.

A `@return array{…}` on `with()` gives a second type `{Name}With`; combine it with a response wrapper: `WrappedResource<PostResource> & PostResourceWith`.

## Pages

- A resource class-string prop is typed in its wrapper, as Inertia sends it: `'post' => PostResource::class` → `post: WrappedResource<PostResource>`. A prop passed as `->resolve()` is not wrapped; when a helper or base controller does that, list it in `resolved: ['post']`. Declare a list with a helper: `'posts' => 'PaginatedResourceCollection<'.PostResource::class.'>'`.
- Several actions may render one component: a prop only some of them declare is optional, and one declared with different types fails the run.
- `SharedPageProps` has `errors` and the keys of `share()` and `shareOnce()` in middleware that extends `Inertia\Middleware`, directly or through a class of the app. Keys are `unknown` until a `@return array{…}` or `@typefinder-return array{…}` documents them. `PageProps` does not include them: use `Omit<SharedPageProps, keyof PageProps[N]> & PageProps[N]` for a page `N`, as a page's own prop wins.
- A prop in `Inertia::optional()`, `defer()` or `lazy()` is missing from the first response, so make it optional. A dotted key (`'auth.user'`) is nested.

## Rector rules

With `rector/rector` installed, `Pentacore\Typefinder\Rector\TypefinderSetList::TYPEFINDER` and `::INERTIA` keep the PHPDoc shapes, `#[TypefinderPage]` attributes and shared props in line with the code. Prefer running them over fixing many drift warnings by hand.

## Drift checks

Generation warns (key names only; types are not compared) when a resource's declared shape (attribute or PHPDoc) and the literal keys of its own-file `toArray()` disagree, and, with Inertia enabled, when a `#[TypefinderPage]`'s props and the props the same action passes to `Inertia::render()` / `inertia()` (with chained `->with()`) disagree. A resource typed as a model (name convention or `#[TypefinderResource(model:)]`) is compared with the model type (columns required, relations optional, less `omit`, plus `extend`; hidden columns are not in it) and gets one aggregated warning: `{R}::toArray() does not match the {M} model type it is typed as (by name): returns undeclared "a"; never returns "b"; … — adjust it with #[TypefinderResource(model: …, omit: …, extend: …)], declare its shape with #[TypefinderResource(shape: …)] or a PHPDoc @return array{…} on toArray(), or set typefinder.resources.infer_from_model_name to false` (attribute: `adjust omit/extend in #[TypefinderResource] or declare a shape instead`). Default and `parent::toArray()` bodies are not checked. `--only` / watch runs read the model from the extraction cache; with a cold cache they are full runs. Repeated `#[TypefinderPage]` attributes for one component on one action are merged first. When the code is not fully literal only "undeclared key" warnings are emitted; only renders the action makes directly are read (not those in a helper method or base controller): if every return is such a call there are no page warnings, and if the action also returns something other than a direct render of the page (helper call, redirect, another page), only undeclared-prop warnings remain. Shared props (`errors`, keys returned by `share()` and `shareOnce()` in `app/Http/Middleware` classes extending `Inertia\Middleware`, and every prop of an action that calls `Inertia::share()`) are never reported as not passed. `--strict` fails the run on them. Fix the declaration (or add the key to `optional` / mark it `?`), not the generated file.

## Type resolution precedence — casts

Inside the cast resolver, priority (highest first):

1. `Typefinder::registerCast(...)` runtime registrations.
2. `typefinder.casts.type_map` config array.
3. `#[TypefinderCast('T')]` attribute on the cast class.
4. Built-in name map (`'datetime'`, `'boolean'`, …) and class map (`AsCollection::class`, …).
5. Enum detection.
6. The same steps for the part before the first `:`.
7. Fallback to `unknown` with a warning.

## JSON output shape

```json
{
  "success": true,
  "duration_ms": 47,
  "output_path": "/abs/path/to/resources/js/typefinder",
  "counts": { "models": 3, "enums": 2, "requests": 2, "resources": 1 },
  "files": [
    { "path": "models/Post.d.ts", "written": true, "removed": false },
    { "path": "resources/OldResource.d.ts", "written": false, "removed": true }
  ],
  "warnings": [],
  "errors": []
}
```

`files` has only the files the run wrote or removed. `counts` counts every type, changed or not.

## Generated file layout

@verbatim
```
{output_path}/              # default: resources/js/typefinder/
├── helpers.d.ts            # always emitted — generic response wrappers
├── models/                 # Eloquent models + derived pivots
│   ├── {ModelName}.d.ts    # includes the Read, Create, and Update types
│   ├── {PivotName}Pivot.d.ts
│   └── index.d.ts          # barrel — re-exports every model, write shape + pivot
├── enums/                  # `.ts` when enums.emit_values is on
│   ├── {EnumName}.d.ts
│   └── index.d.ts          # barrel
├── requests/
│   ├── {RequestName}.d.ts  # plus {RequestName}Query for rule keys tagged @query
│   └── index.d.ts          # barrel — re-exports every request, query type + nested type
├── resources/
│   ├── {ResourceName}.d.ts
│   └── index.d.ts          # barrel
├── pages.d.ts              # opt-in — Inertia PageProps map
├── broadcasting.d.ts       # opt-in — Echo channel + event types
└── index.d.ts              # top-level barrel
```
@endverbatim

Stale generated files are removed on each run. Files without the generated header are never removed, but one with the name of a generated file is overwritten.

## Config keys

All live under `config/typefinder.php`:

```php
return [
    'output_path' => resource_path('js/typefinder'),
    'gitignore_generated' => true,

    'models' => [
        'enabled' => true,
        'paths' => [app_path('Models')],
        'include_relationships' => true,
        'emit_write_shapes' => true,
        'respect_mass_assignment' => true,
        'immutable_on_update' => ['id', 'created_at', 'updated_at', 'deleted_at'],
        'type_map' => [], // TS types for models with no generated type, e.g. from a package
    ],

    'enums' => [
        'enabled' => true,
        'paths' => [app_path('Enums')],
        'emit_values' => false,
    ],

    'requests' => [
        'enabled' => true,
        'paths' => [app_path('Http/Requests')], // a string key is a type-name prefix: ['Api' => …]
        'extract_nested' => false,
    ],

    'resources' => [
        'enabled' => true,
        'paths' => [app_path('Http/Resources')],
        'infer_from_model_name' => true, // false: undeclared resources warn instead of getting the model's type
    ],

    'inertia' => [
        'enabled' => false,
        'paths' => [app_path('Http/Controllers')],
    ],

    'broadcasting' => [
        'enabled' => false,
        'paths' => [app_path('Events')],
    ],

    'casts' => [
        'type_map' => [],
    ],

    'watch' => [
        'worker_timeout' => 300, // seconds; 0 = no limit
    ],
];
```
