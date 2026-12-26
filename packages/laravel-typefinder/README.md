# laravel-typefinder

[![Packagist Version](https://img.shields.io/packagist/v/pentacore/laravel-typefinder?logo=packagist&logoColor=white)](https://packagist.org/packages/pentacore/laravel-typefinder)
[![Packagist Downloads](https://img.shields.io/packagist/dt/pentacore/laravel-typefinder?logo=packagist&logoColor=white)](https://packagist.org/packages/pentacore/laravel-typefinder/stats)
[![PHP Version](https://img.shields.io/packagist/php-v/pentacore/laravel-typefinder?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Tests](https://github.com/pentacore/Laravel-Typefinder/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/pentacore/Laravel-Typefinder/actions/workflows/tests.yml)
[![codecov](https://codecov.io/github/pentacore/Laravel-Typefinder/graph/badge.svg?token=QZGUJ8XF9D&component=Laravel%20Typefinder)](https://codecov.io/github/pentacore/Laravel-Typefinder)
[![License](https://img.shields.io/github/license/pentacore/Laravel-Typefinder)](../../LICENSE)

Auto-generate TypeScript type definitions from your Laravel application's Models, Enums, Form Requests, API Resources, Inertia pages, and broadcast events.

Laravel Typefinder introspects your database schema, `$casts` declarations, validation rules, Eloquent relationships, controller attributes, and broadcast events to emit accurate `.d.ts` files into your frontend source tree. Types stay in sync without any manual maintenance — run the artisan command or let the Vite plugin do it on every HMR change.

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Publishing config](#publishing-config)
- [Usage](#usage)
- [What gets generated](#what-gets-generated)
  - [Models](#models)
  - [Enums](#enums)
  - [Form Requests](#form-requests)
  - [Pivots](#pivots)
  - [Resources](#resources-default-on)
  - [Pages](#pages-opt-in-typefinderinertiaenabled)
  - [Broadcasting](#broadcasting-opt-in-typefinderbroadcastingenabled)
  - [Helpers](#helpers-always-emitted)
  - [Drift checks](#drift-checks)
- [Attribute reference](#attribute-reference)
- [Custom casts](#custom-casts)
- [Rector rules](#rector-rules)
- [Configuration](#configuration)
- [JSON output shape](#json-output-shape---json)
- [AI agent skill (Laravel Boost)](#ai-agent-skill-laravel-boost)
- [Testing](#testing)
- [License](#license)

## Requirements

- PHP 8.4+
- Laravel 12 or 13

> `Rule::anyOf()` support in Form Request generation requires Laravel 13+. The package works on older Laravel versions — that rule is simply not specially handled.

## Installation

```bash
composer require pentacore/laravel-typefinder
```

The service provider is auto-discovered.

## Publishing config

```bash
php artisan vendor:publish --tag=typefinder-config
```

This copies `config/typefinder.php` into your application's `config/` directory.

## Usage

### Generating types

```bash
php artisan typefinder:generate
```

Scans configured directories, resolves types, and writes `.d.ts` files to `output_path`. Only files whose content has changed are rewritten; stale generated files are pruned automatically. Files without the generated header are never deleted, so your own files can sit next to the generated ones, but one with the name of a generated file (`index.d.ts`, `models/User.d.ts`) is overwritten. By default the `output_path` is added to your project `.gitignore` on first run (`gitignore_generated`), unless it is outside the project directory. The output of a category you disable is removed on the next run. Decide whether to commit the output before setting up CI; see [Using typefinder in CI](#using-typefinder-in-ci). Warnings from the run (unknown column types, skipped classes, and so on) are printed as `[typefinder] warning: …` lines.

### Flags

| Flag | Description |
|---|---|
| `--check` | Dry-run: generate into a temp directory, compare against the on-disk output, exit non-zero if they differ. A CI gate for **committed** output only. See [Using typefinder in CI](#using-typefinder-in-ci). |
| `--debug` | Print line-oriented diagnostic output prefixed with `[typefinder]`. Includes per-class parsing lines so you can pinpoint a failing class. |
| `--json` | Output a single JSON object to stdout (machine-readable, used by the Vite plugin). |
| `--strict` | Exit non-zero when the run produced any warning (unknown column types, casts with no TypeScript mapping, PHPDoc fields emitted as `unknown`, skipped classes, …). Combine with `--check` for a CI gate on committed output, or add it to the regular generate step in CI. |
| `--only=<path>` | Re-extract the given absolute paths, plus any source file that changed since the last run, instead of every file, then rewrite what that changes in the output. Repeatable (`--only=/a/Foo.php --only=/a/Bar.php`). A cached file is also extracted again when a parent class, a trait, (for a model) a cast class or (for a form request) an enum it uses changed, and every resource is extracted again when the set of models or enums that get a type changed. A change to the migrations (a migration file written or edited, or one the database ran) makes it a full run, as does a missing cache of an earlier run. What it does not see: a schema change made without a migration, `Typefinder::registerCast()` calls and the `casts.type_map` of a running watcher (they are read when the process boots), and a class an extraction reads that is none of the above (an imported `@phpstan-type` alias). Run a full `typefinder:generate` after those. A file that cannot be extracted keeps the type it had, is reported as an error and makes the command exit non-zero. Used by the Vite plugin's watch loop for incremental regeneration; rarely useful by hand. |

### Watching for changes

```bash
php artisan typefinder:watch
```

Starts a long-lived generator process that reads incremental regeneration requests from stdin (NDJSON) and emits status lines on stdout. Not intended for direct interactive use — the [Vite plugin](../vite-plugin-laravel-typefinder/) spawns and drives it during `vite dev` for 20–60ms per-change latency. Exits on `SIGINT` / `SIGTERM`.

Each request is answered by a fork of the watcher, so an edited class is read from its file as it is now (a PHP process cannot reload a class it has loaded). Without the `pcntl` extension, or once a class the application loads while booting has been edited, each request starts a new PHP process instead: the same output, a Laravel boot slower. A worker that has not answered after `watch.worker_timeout` seconds (default 300, `0` for no limit) is stopped and the request is reported as failed, so one hung extraction does not block the later ones.

### Using typefinder in CI

`--strict` works with both workflows below. Existing benign warnings (unknown column types, unmapped casts, PHPDoc fields emitted as `unknown`, skipped classes) must be fixed, or the classes ignored with `#[TypefinderIgnore]`, before enabling it.

Choose one of two workflows. They differ in whether the generated files are committed, and `--check` only makes sense in the first.

**1. Committed output.** Set `'gitignore_generated' => false` and commit `output_path`.

- Run `php artisan typefinder:generate --check` in CI. It fails when someone changed a model, enum, request or resource without regenerating. The job needs a migrated database, since model columns are read from the schema.
- Add `--strict` to also fail on warnings (`typefinder:generate --check --strict`).
- Frontend-only jobs and Docker image builds (no PHP runtime or no database) can type-check and build against the committed files. Set `TYPEFINDER_SKIP_BUILD=1` there (or the Vite plugin's `buildCommand: false`), e.g. `RUN npm ci && TYPEFINDER_SKIP_BUILD=1 npm run build`.

```yaml
- run: php artisan migrate --force
- run: php artisan typefinder:generate --check
```

**2. Ignored output (the default).** Keep `'gitignore_generated' => true`; the files exist only after a generation run.

- Generate before anything that type-checks: `php artisan typefinder:generate`, or let the Vite plugin do it in `vite build` (its default `buildCommand`). The job needs PHP, the app's Composer dependencies and a database connection with the schema migrated, because model columns are read from the schema.
- Do not use `--check` here. A fresh checkout has nothing on disk to compare against, so it fails with a hint that the output path does not exist. Generating first and then running `--check` only compares the generator with itself.
- `--strict` works here too (`typefinder:generate --strict`): the files are still written, but the command exits non-zero if any warning was produced.

```yaml
- run: php artisan migrate --force
- run: php artisan typefinder:generate
- run: npm run build   # or: npx tsc --noEmit
```

## What gets generated

Every run produces a single tree under `output_path` (default `resources/js/typefinder/`). The categories below are each gated by config — most are default-on, the ones that depend on optional packages are opt-in.

Each type is named after its class's short name, so two classes with the same short name in one category (for example `Api\StoreUserRequest` and `Web\StoreUserRequest`) would produce the same file. The run fails with both class names instead; rename one, mark one `#[TypefinderIgnore]`, or narrow that category's `paths`. For form requests, [keyed paths](#same-name-requests-in-several-directories) emit both under prefixed names. The same name in two different categories (a `Role` model and a `Role` enum) only warns, because the top-level `index.d.ts` then exports `Role` twice. Import it from its category barrel instead.

Every category has a barrel (`models/index.d.ts`, …) that re-exports every type of every file, so the companion types are importable from it too:

```typescript
import type { User, UserCreate, UserUpdate } from '@/typefinder/models';
```

A companion type (`{Model}Create` / `{Model}Update`, `{Request}Query`, an extracted nested request type) can have the name of another type in its category: a `PostCreate` model next to the `PostCreate` write shape of `Post`. The barrel then re-exports the type whose file has that name, or neither when no file has it, and the run warns. The left-out type is still importable from its own file (`models/Post`). A companion with the name of a type in another category warns like the `Role` case above.

```
resources/js/typefinder/
├── index.d.ts                  top-level barrel — re-exports every category
├── helpers.d.ts                generic response wrappers (always emitted)
├── models/                     Eloquent models + derived pivots
│   ├── User.d.ts               contains User, UserCreate, UserUpdate
│   ├── UserRolePivot.d.ts      pivots live alongside their models
│   └── index.d.ts              category barrel — re-exports every type of every file
├── enums/                      backed PHP enums (`.ts` when emit_values is on)
│   ├── PostStatus.d.ts
│   └── index.d.ts
├── requests/                   FormRequest classes
│   ├── StorePostRequest.d.ts
│   └── index.d.ts
├── resources/                  JsonResource subclasses
│   ├── UserResource.d.ts
│   └── index.d.ts
├── pages.d.ts                  Inertia PageProps map (opt-in)
└── broadcasting.d.ts           Echo channel + event types (opt-in)
```

### Models

Types represent the default JSON-serializable shape of an Eloquent model — the shape you get when you return a model directly from a controller or `toArray()`. Relationships are optional (present only when eagerly loaded) and keyed as `toArray()` serialises them: snake-cased (`blogPosts()` → `blog_posts`) unless the model sets `public static $snakeAttributes = false`, in which case the method name is kept. `$hidden`/`$visible` are respected (they list a relation by its method name, as in Laravel). A `#[TypefinderOverrides]` key or a resource `omit` entry may name a relation by its method name or its snake-cased key.

A column with an accessor has the accessor's type in the read type, as `toArray()` applies it: the return type of `getFooAttribute()`, or of the `get` closure of an `Attribute`. An accessor that does not declare one keeps the column's type, with a warning. The write types always have the column's type.

Relations are found by calling each relation method on a blank model. A method that throws there (it reads the model's data or another relation, as Passport's `Token::user()` does) is typed from its `@return` tag instead, such as `@return BelongsTo<User, $this>`; without one it is left out with a warning. The tag cannot stand in for a `morphTo` or a `belongsToMany` / `morphToMany`, which need the relation itself. A relation to a model with no generated type is typed as the one generated model that extends it, if there is exactly one: `BelongsTo<Illuminate\Foundation\Auth\User, $this>` becomes your `User`.

Any other model with no generated type, such as a vendor model (`Laravel\Passkeys\Passkey` behind Fortify's `passkeys()` relation), is `unknown` with a warning, which fails `--strict`. Give it a type in `typefinder.models.type_map`; a reference to it (a relation, a resource shape, a page prop) is then that type, with no warning. Map it to `'unknown'` to keep it unknown and only silence the warning:

```php
'models' => [
    'type_map' => [
        \Laravel\Passkeys\Passkey::class => '{ id: number; name: string; created_at: string | null }',
    ],
],
```

Each model file also contains `{Model}Create` and `{Model}Update` companion types derived from the same metadata (unless you disable `emit_write_shapes` in config). Create shapes omit server-filled fields (primary key, timestamps, generated columns). A column that nothing fills in is not omitted: `created_at` of a model without `$timestamps`, or a primary key the app assigns itself (not incrementing, no `HasUuids` / `HasUlids`, and listed in `$fillable`), which is in Create only. Create shapes make a column optional when it is nullable or has a default (a database default, or a non-null entry in the model's `$attributes`); Update shapes make every field optional and drop immutable columns.

A fillable attribute that is no column is in both shapes when a class cast (a value object stored in several columns) or a mutator writes it, or a `#[TypefinderOverrides]` entry declares it. Its type is the override, else what the cast maps to or, for a mutator, the class-level `@property` tag, else `unknown` with a warning. A `@property` tag that includes `null` makes it nullable, and optional in Create. It is required in the Create shape; list it in `#[TypefinderWriteShape(serverFilled: [...])]` to leave it out. Any other fillable name that is no column is left out with a warning.

```typescript
import type { PostStatus } from '../enums';
import type { User } from './User';

export type Post = {
  id: number;
  title: string;
  status: PostStatus;
  published_at: string | null;
  user?: User | null;
};

export type PostCreate = {
  title: string;
  status: PostStatus;
  published_at?: string | null;
};

export type PostUpdate = {
  title?: string;
  status?: PostStatus;
  published_at?: string | null;
};
```

### Enums

Backed PHP enums become TypeScript string or number literal union types:

```typescript
export type PostStatus = 'draft' | 'published' | 'archived';
export type Priority = 1 | 2 | 3;
```

Set `enums.emit_values: true` to emit `.ts` files with both an `as const` object (for runtime iteration) and the matching union type:

```typescript
export const PostStatus = {
  Draft: 'draft',
  Published: 'published',
  Archived: 'archived',
} as const;

export type PostStatus = typeof PostStatus[keyof typeof PostStatus];
```

Handy for `<select options={Object.values(PostStatus)}>` and similar runtime patterns. Opt-in because it switches the file extension and the barrel's re-export style.

### Form Requests

Validation rules map to TypeScript types. `required` and `present` → non-optional; `nullable` → adds `| null`; `sometimes` (also next to `required` or `present`) and conditional `required_*` / `present_*` rules → optional. Fields without `required` or `present` are optional. `prohibited` and `missing` → `never` (the key may only be missing or empty); the conditional `prohibited_if` / `missing_if` / … keep the type of the key's other rules. `accepted` and `declined` make the key required and allow only the values they accept: `true | 'yes' | 'on' | 1 | '1' | 'true'` (and the `false | 'no' | …` mirror).

A primitive rule (`string`, `integer`, `numeric`, `boolean`, `array`, `list`, `file`, `image`) decides the type wherever it sits in the list; a format rule (`digits`, `regex`, `email`, `date_format`, `mimes`, `extensions`, …) only when there is none, so `['digits:4', 'string']` is a `string`. Laravel's rule objects are typed like their string form: `Rule::date()`, `Rule::numeric()`, `Rule::email()`, `Rule::url()`, `Password::defaults()`, `File::image()`, …. `Rule::when()` is the union of both branches, optional unless both require the key; `Rule::forEach()` is called with no item value to read its rules. `rules()` is called through the container, so its parameters are injected; a request without `rules()` is `Record<string, never>`.

```typescript
import type { PostStatus } from '../enums';

export type StorePostRequest = {
  title: string;
  body: string;
  status: PostStatus;
  tags?: string[];
  metadata?: { key?: string };
};
```

`Rule::enum(PostStatus::class)` is the enum's type. Narrowed with `->only([...])` or `->except([...])` it is the same subset the rule accepts: `Extract<PostStatus, 'draft' | 'published'>` or `Exclude<PostStatus, 'archived'>`.

`Rule::in([...])` and `in:a,b` give a union of the listed values: `'a' | 'b'`, or `1 | 2` on a numeric field (`integer`, `numeric`, …). `Rule::in()` keeps the values' own types (`Rule::in([1, 2])` is `1 | 2`, `Rule::in([true, false])` is `boolean`, the cases of one backed enum are that enum narrowed with `Extract<>`). On the `.*` items of an array they type the items: `('a' | 'b')[]`. Like `Rule::enum()`, they narrow the field wherever they sit in the rule list, so `['string', Rule::in([...])]` and `[Rule::in([...]), 'string']` give the same type.

Dotted rule names nest to any depth, and a `*` segment types every item of an array:

```php
'request' => ['required', 'array'],
'request.headers' => ['sometimes', 'list'],
'request.headers.*.name' => ['required', 'string'],
'request.headers.*.value' => ['nullable', 'string'],
'tags.*' => ['string'],
'matrix.*.*' => ['integer'],
/** @var array<string, string|null> */
'labels' => ['required', 'array'],
'labels.*' => ['nullable', 'string'],
'cells' => ['required', 'array'],
'cells.*' => ['integer'],
```

```typescript
export type StoreWebhookRequest = {
  request: {
    headers?: {
      name: string;
      value?: string | null;
    }[];
  };
  tags?: string[];
  matrix?: number[][];
  labels: Record<string, string | null>;
  cells: number[] | Record<string, number>;
};
```

- An `array` rule (without `list`) accepts a list or an object with string keys, so a key with `array` and `.*` rules is either: `number[] | Record<string, number>`. A `@var` PHPDoc on the key picks one: `array<string, V>` is a map (`Record<string, …>`), `list<V>` or `array<int, V>` a list. The `.*` rules still type the items; the `@var` only picks the container, and `null` in it is ignored: `nullable` decides. `list`, or no rule of its own (`tags.*` without `tags`), is a list.
- An `array` or `list` rule with no rules for its items or keys takes its type from the key's `@var` PHPDoc, when that is an array type: `/** @var array<string, array<string, string>> */ 'values' => ['array']` gives `values: Record<string, Record<string, string>>`, and `array{…}` shapes work too. Class names and `@phpstan-type` aliases are read in the file the rule is written in. `array<V>` and `V[]` are a list or a map (a list with the `list` rule), and `null` in the type is ignored: `nullable` decides. Without a `@var` it is `unknown[] | Record<string, unknown>` (`unknown[]` for `list`).

- A parent with no rule of its own (`address.city` without `address`) is still emitted. It is required when one of its keys is.
- `nullable` on a `.*` item makes the items nullable: `(string | null)[]`, `({ a: string } | null)[]`.
- `array:a,b` allows only the listed keys: each is an optional key of the object, `unknown` when no rule names it. With `.*` rules (`'g' => 'array:anime,tv'`, `'g.*.notes' => …`) each listed key takes the `.*` shape.
- `confirmed` adds the key it compares with: `{key}_confirmation` beside the key (nested keys too), or the key named by `confirmed:other`. It takes the key's type and is required and nullable as the key is.
- A key that is not a TypeScript identifier is quoted (`'content-type'?: string`). An escaped dot (`'config.app\.name'`) stays one key (`'app.name'`).
- Two shapes cannot be expressed and produce a warning (so `--strict` fails): a wildcard at the top level (`'*.name'`, the body itself is a list) is left out, and a parent with both `parent.*` and named keys keeps the array shape and drops the named keys. Use `#[TypefinderOverrides]` for those fields.
- `rules()` runs with no user or route bound. When it fails, it runs again with `$this->user()` and `$this->route()` returning a stand-in on which every property or method call is harmless. When that fails as well (a value read from it is passed to a typed parameter, like `$this->rulesFor($this->user()->id)` with `?int $userId`), it runs a third time with both returning `null` and a property read on `null` giving `null`. A request whose `rules()` fails all three times falls back to `#[TypefinderOverrides]`, or is skipped with a warning.
- A `rules()` that branches on request state (`$this->route()`, `$this->user()`, `request()`, … in the condition of an `if`, a ternary, a `match` or a `switch`, or in a local variable used in one) is typed from the branch taken with no route, user or input bound, with a warning. Declaring the fields with `#[TypefinderOverrides]` on the request acknowledges it and silences the warning (or write the branch as `Rule::when()`, which is typed from both branches). A branch whose value only configures a rule gives no warning: in `Rule::unique('users')->ignore($user ? $user->id : null)`, in the arguments of your own rule class (`new FreeEmail($user ? $user->id : null)`), or in the parameter of a string rule that says nothing about the type (`'after:'.($user ? $user->since : '2000-01-01')`; not `in:`, `array:` or `required_if:`). That also goes when the value gets there through a local variable or an argument of a helper method, of the request (`$this->emailRules($user ? $user->id : null)`) or a static one of another class (`PostRules::owned($user ? $user->id : null)`).

`#[TypefinderOverrides]` on a request replaces the type of a key and adds keys no rule names (required). A key ending in `?` is optional: `'password?' => 'string'` gives `password?: string`. Dotted keys reach nested fields: `'user.name' => 'Foo'`, `'lines.*.sku' => 'string'`.

With `extract_nested: true`, every nested object becomes a named type, named after its path (`StorePostRequestMetadata`, `StoreWebhookRequestRequestHeaders`).

#### Query-string parameters

A form request can validate query-string parameters next to the body fields (`PUT /things/{key}?scope=a`). Tag those rule keys with a `@query` PHPDoc tag (the tag [Scramble](https://scramble.dedoc.co) reads for the same purpose) and they move out of the request type into a `{Name}Query` type in the same file:

```php
public function rules(): array
{
    return [
        'value' => ['required', 'string'],
        /** @query */
        'scope' => ['sometimes', 'string', 'max:100'],
    ];
}
```

```typescript
export type SetValueRequest = {
  value: string;
};

export type SetValueRequestQuery = {
  scope?: string;
};
```

- The tag is read from the source of the `rules()` method the request uses (its own, an inherited one or one from a trait), on array items with a string-literal key. A tag on any other key (a constant, an expression) is ignored with a warning.
- A tag on a spread item (`/** @query */ ...$this->targetRules()`) tags every key the spread brings in, for this request only: another request that spreads the same helper without the tag keeps those keys in its body. The keys are read from the array literals the spread method returns (a nested spread, `array_merge(…)` and `return $this->other()` are followed, through the same calls as below). A spread whose keys cannot be read that way (a method that returns a variable) is ignored with a warning.
- Tags are also read from the methods that `rules()` takes rules from: `parent::rules()`, a helper called as `$this->m()`, `self::m()` or `static::m()`, and the `rules()` of another class written as `new X()->rules()`, `X::createFrom($this)->rules()` (any static factory of `X`), `app(X::class)->rules()` or `resolve(X::class)->rules()`. A call that does not name the class (`$other->rules()`) is not followed.
- A tagged key takes its whole top-level field along: tagging `filter` or `filter.status` puts all of `filter` in the query type. An untagged key that goes along this way (`filter.page` beside a tagged `filter.status`) is reported with a warning; the keys below a tagged key are not. The confirmation key of a tagged `confirmed` key goes along too.
- A request without tagged keys gets no `{Name}Query` type. One with only tagged keys gets `Record<string, never>` as its request type.
- `{Name}Query` lives in the request's file and is re-exported by the `requests` barrel, like the `{Model}Create` / `{Model}Update` companions of a model.

#### Same-name requests in several directories

Requests are named after their short name, so `Api\StoreUserRequest` and `Web\StoreUserRequest` collide and fail the run. Give their directories a string key in `requests.paths` and the key becomes a prefix of every request under that directory:

```php
'requests' => [
    'paths' => [
        'Api' => app_path('Http/Requests/Api'),
        'Web' => app_path('Http/Requests/Web'),
    ],
],
```

This emits `requests/ApiStoreUserRequest.d.ts` (`ApiStoreUserRequest`, and `ApiStoreUserRequestQuery` and nested types named from it) and `requests/WebStoreUserRequest.d.ts`. A list entry keeps the short name, and keyed and list entries can be mixed; when directories nest, the innermost one decides. A key must be a valid TypeScript identifier.

### Pivots

Pivot types are derived from `belongsToMany` / `morphToMany` declarations. They're written into the same `models/` directory as their parent types — no separate `pivots/` subdirectory — so a relationship field like `roles?: (Role & { pivot: UserRolePivot })[];` resolves with a simple sibling import:

```typescript
export type UserRolePivot = {
  user_id: number;
  role_id: number;
  assigned_at: string | null;
};
```

There is one pivot type per table. When several relations over the same table read different `withPivot()` columns, the type has all of them, and a column that only some relations read is optional; each of those relations requires the ones it reads:

```typescript
posts?: (Post & { pivot: LabelPostPivot })[];                                        // Label::posts(), no withPivot()
labels?: (Label & { placement: LabelPostPivot & Required<Pick<LabelPostPivot, 'position'>> })[]; // Post::labels()
```

### Resources (default-on)

Classes extending `JsonResource`. The type comes from the first of these that applies:

1. **Explicit shape** via `#[TypefinderResource(shape: [...])]`.
2. **Model extension** via `#[TypefinderResource(model: User::class, omit: [...], extend: [...])]` → `Omit<User, ...> & { ... }`. An `extend` key that the model has replaces it.
3. **PHPDoc array shape** on `toArray()` — `@return array{…}` (or `@phpstan-return` / `@psalm-return`, which take precedence, or `@typefinder-return`, which beats them all and is checked by no analyser — for a shape PHPStan or Psalm would reject; with Rector, see [Rector rules](#rector-rules) for a class used only in it), or one composed from documented helpers / a documented parent `toArray()` (see [Composed shapes](#composed-shapes)). A union of shapes, `@return array{key: string}|array{restricted: true}`, becomes `{ key: string } | { restricted: true }`. Applies whether or not the name convention is on.
4. **Resource collection** — a `ResourceCollection` subclass that does not override `toArray()`, or only returns `parent::toArray($request)` in it, is a list of the resource it collects, found as Laravel finds it: `#[Collects]`, `$collects`, or `UserCollection` → `User` / `UserResource` in the same namespace. `export type UserCollection = UserResource[];` (the `{ data: … }` envelope is left to the `Wrapped*` / `*Paginated*` helpers).
5. **Name convention** — `UserResource` → `User` automatically, when `User` is one of the models typefinder generates (found under `models.paths` and not ignored). Models from other packages and models outside `models.paths` are never matched.
6. **Literal keys** — a `toArray()` declared in the resource itself that returns only literal-key arrays (no spread, helper call or computed key) is typed from those keys. `when*()`, `whenLoaded()`, `mergeWhen()` keys, and keys missing from another `return`, are optional. Values are typed where it is cheap and certain, otherwise `unknown`: scalar literals and casts, `new XResource(…)` / `XResource::make(…)` (`XResource`, `| null` around a relation to one model, which may be empty), `XResource::collection(…)` (`XResource[]`, or `XResource[] | Record<string, XResource>` when `XResource` preserves its keys), nested literal arrays (an empty one is `never[]`), the value of `when($condition, $value)` (with a default, either of the two), and `$this->column` (`User['column']`) when the class docblock says `@mixin User` for a generated model.
7. Otherwise the resource is skipped with a warning.

`#[TypefinderIgnore]` skips a resource before any of these run. A `JsonApiResource` gets a type only from 1 or 2, as its response is a JSON:API document; without one it is skipped with a warning.

In a documented shape, a key typed as a bare `AnonymousResourceCollection` (or another collection with no generic argument) takes its element from the `XResource::collection(…)` call that builds it in `toArray()`, so `versions?: AnonymousResourceCollection` with `'versions' => VersionResource::collection(…)` is `versions?: VersionResource[]`. `AnonymousResourceCollection<VersionResource>` works too.

The top-level keys a resource's `with()` adds to the response are typed from a `@return array{…}` shape on it, as a second type in the file named `{Name}With`. Combine it with the helper for the response you send; keys such as `meta` merge with the helper's:

```php
final class PostCollection extends ResourceCollection
{
    /** @return array{meta: array{points: float, next_key: string|null}} */
    public function with(Request $request): array { /* … */ }
}
```

```ts
export type PostCollection = PostResource[];

export type PostCollectionWith = {
  meta: { points: number; next_key: string | null };
};

// at the fetch site
type Response = PaginatedResourceCollection<PostResource> & PostCollectionWith;
```

Data added at runtime with `->additional([...])` has no type.

A documented shape is what the API returns, so it beats the name convention:

```php
class CommentResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     body: non-empty-string,
     *     author: UserResource,
     *     status: CommentStatus,
     *     replies: list<CommentResource>|MissingValue,
     *     created_at: string|null,
     * }
     */
    public function toArray(Request $request): array { /* … */ }
}
```

```typescript
import type { CommentStatus } from '../enums';
import type { UserResource } from './UserResource';

export type CommentResource = {
  id: number;
  body: string;
  author: UserResource;
  status: CommentStatus;
  replies?: CommentResource[];
  created_at: string | null;
};
```

Only an `array{…}` (or `object{…}`) shape counts. The `make:resource` stub's `@return array<string, mixed>`, a plain `array`, `list<…>` and other generics fall through to the name convention, unchanged. Nested shapes, lists, `array<string, T>` (→ `Record<string, T>`; an `array-key` key → `T[] | Record<string, T>`, since sequential keys serialise as a JSON array; an enum or literal key such as `array<value-of<Status>, bool>` → `Partial<Record<Status, boolean>>`), unions, literals, `?T`, collections (`Collection<int, X>` → `X[]`), Carbon/`DateTimeInterface` (→ `string`), `@phpstan-type` aliases and `@phpstan-import-type` are understood. A `X|MissingValue` field (the `whenLoaded()` / `when()` idiom) becomes optional. A `toArray()` provided by a trait is read from the trait's file. A subclass that does not override `toArray()`, or whose override has no doc or only `{@inheritDoc}` and does not compose (below), uses its parent's doc; `static` in it refers to the subclass. An abstract resource never takes a PHPDoc shape (it falls through to the attribute/name-convention tiers as before).

Only types typefinder generates resolve: models it generates, backed enums under `enums.paths`, and resources under `resources.paths`. Any other class (a vendor model, a plain value object), and types with no JSON equivalent (`callable`, `Closure`, …), become `unknown` with a warning naming the resource and field.

The same holds outside PHPDoc: a class-string in a `#[TypefinderResource]` `shape` / `extend` / `model`, a `#[TypefinderPage]` or `#[TypefinderBroadcast]` prop, a `#[TypefinderOverrides]` entry, or a model relation that names a model, resource or enum with no generated type (`#[TypefinderIgnore]`d, outside the configured paths, or skipped) becomes `unknown` with a warning, never an import of a file that does not exist.

The name convention assumes the resource returns the model's attributes. If your resources rename fields, flatten relations or add computed keys, the inferred type is wrong and nothing flags it. Set `'resources.infer_from_model_name' => false` to turn the convention off; every resource then needs an attribute, a PHPDoc shape or a literal-key `toArray()` (or `#[TypefinderIgnore]`), and the others are reported as warnings.

#### Composed shapes

When the resource's own `toArray()` has no `@return` shape, typefinder reads its body. If every `return` is built only from calls to documented helper methods (`$this->m()`, `self::m()`, `static::m()`), `parent::toArray($request)` with a documented (or itself composed) parent, and literal keys, combined with `[...]` spreads, `array_merge()`, `+`, `$this->merge()`, `$this->mergeWhen()` and `$this->mergeUnless()`, the type is composed from those parts:

```php
class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [...$this->base(), ...$this->counts(), 'note' => $this->note];
    }

    /** @return array{id: int, title: string, status: PostStatus} */
    private function base(): array { /* … */ }

    /** @return array{comments_count: int, author?: UserResource} */
    private function counts(): array { /* … */ }
}
```

```typescript
export type PostResource = {
  id: number;
  title: string;
  status: PostStatus;
  comments_count: number;
  author?: UserResource;
  note: unknown;
};
```

- A helper's doc is read in its declaring class or trait file (its imports and aliases); `static` / `self` in it mean the resource. A helper without a `@return` shape is composed from its own body the same way.
- Precedence: with spreads, `array_merge()` and literal keys, a later key wins. A key that appears twice in a `return` that uses `+`, `merge()`, `mergeWhen()` or `mergeUnless()` (Laravel keeps the earliest there) → not composed.
- A later optional or conditional key over an earlier one → not composed (a missing value removes the key; the earlier value does not come back).
- Optional: every key inside `mergeWhen()` / `mergeUnless()`, and `when*()` / `unless()` / `transform()` values without a default. A key missing from some `return` is optional; its types across returns are unioned.
- An open helper shape (`array{…, ...}`) composes only as the first part of a `return`, and not in one that uses `+` or a merge call; the result is open.
- Merge calls (`merge()`, `mergeWhen()`, `mergeUnless()`) → not composed when they appear in a helper or parent `toArray()` without a `@return` shape, in a `return` that also uses `+`, or when one may add nothing (an empty array, or a helper whose keys are all optional) and more keys follow it.
- A literal key (`'note' => …`) has no documented type: it is `unknown`, and the run warns once per resource: `{R}::toArray() composes a shape but "note" has no documented type — add @return array{…} to toArray()`.
- A body made only of literal keys is not composed (the name convention applies, then the literal-keys tier), nor is `parent::toArray()` when the parent is `JsonResource` itself (that is the model's attributes). If any part cannot be typed — a variable, a call on another object, a computed key, an undocumented helper that does not compose — nothing is composed. "Not composed" always means the resource falls back as before (next tier: name convention, or skipped), with no warning.

**Upgrading (composed shapes):** a resource whose undocumented `toArray()` returns parts of documented helper methods or of a documented parent `toArray()` is now typed from the composed shape instead of the name convention or the parent's doc. Add an explicit `@return array{…}` to `toArray()`, or `#[TypefinderResource(model: User::class)]`, to control the type.

**Upgrading:** a resource that already documents `@return array{…}` on `toArray()` and has no `#[TypefinderResource]` attribute now gets that shape instead of the same-named model. To keep the old type, add `#[TypefinderResource(model: User::class)]`. This release also adds `nikic/php-parser` ^5 and `phpstan/phpdoc-parser` ^2 as dependencies; apps pinned to phpdoc-parser ^1 must upgrade.

**Known limits:** in watch / `--only` runs, editing a class that defines an imported `@phpstan-type` alias does not re-render the resources that use it; run a full `typefinder:generate` to refresh. (An edited parent resource or trait does: the resources that extend or use it are extracted again.) Trait conflict resolution (`insteadof` / `as`) is not considered: the first trait in `use` order that declares `toArray()` (or a helper) is read. Composition follows only `$this->m()`, `self::m()`, `static::m()` and `parent::toArray()` calls, at most 3 delegations deep from `toArray()` (a recursive helper is not composed), and only a `toArray()` declared in the resource class itself, not an inherited or trait-provided one.

### Pages (opt-in, `typefinder.inertia.enabled`)

Consolidated `pages.d.ts` with a `PageProps` map keyed by Inertia component name. Controllers declare their pages via `#[TypefinderPage(component: ..., props: [...])]` on action methods.

Several actions can render the same component, for example `create` and `edit` sharing a form page, or the tabs of one page spread across actions or controllers. Their declarations merge into one `PageProps` entry:

- A prop that every action declares, and none lists in `optional`, is required.
- A prop that only some actions declare, or that any action marks optional, becomes optional (`post?: …`).
- One prop declared with different types in different actions fails the run, naming each `Class::method` and its type. If the type really varies, declare the union in every action.

Inertia sends a `JsonResource` prop the way the resource's response serialises it, in its wrapper. So a resource class-string that is a prop's type (or a member of its union) is typed wrapped, like the response: `'post' => PostResource::class` becomes `post: WrappedResource<PostResource>`. The wrapper is read from the booted app when the types are generated:

- `JsonResource::withoutWrapping()` in a service provider, or `public static $wrap = null` on the resource: `post: PostResource`.
- Another key (`JsonResource::wrap('item')` or `public static $wrap = 'item'`): `post: { item: PostResource }`.
- A resource whose shape always has the wrapper key itself is not wrapped again, as in Laravel (unless wrapping is forced).
- With keys added by the resource's `with()`, the prop has those too, `post: WrappedResource<PostResource> & PostResourceWith`, and it is wrapped in `data` when there is no wrapper, as in Laravel.
- A prop the action passes as the resource's array, `'post' => PostResource::make($post)->resolve()`, has no wrapper: `post: PostResource`. This is read from the action's own `Inertia::render()` / `inertia()` call, and the value may also be `null`, a ternary, `??` or `match` of such calls, or a closure returning one (in `Inertia::optional()`, `defer()` and so on). Every render of the page in that action must pass the prop this way. A prop resolved elsewhere (a helper or a base controller builds the props) is not seen: list it in `resolved`, `#[TypefinderPage('posts/Show', props: ['post' => PostResource::class], resolved: ['post'])]`, for the same type.

A resource in a list or generic (`PostResource::class.'[]'`) is left as written, as what the page gets depends on what the action passes: `PostResource::collection($posts)` is one wrapped list. Declare that prop with a helper, for example `'posts' => 'WrappedResourceCollection<'.PostResource::class.'>'` or `PaginatedResourceCollection<…>` for a paginator.

A prop's type can also be written as a PHPDoc type. It is converted to TypeScript, with short class names resolved through the controller file's `use` imports (an import used only inside such a string looks unused to code-style tools, which may remove it; a class-string such as `'list<'.User::class.'>'` avoids that):

```php
#[TypefinderPage(component: 'Posts/Index', props: [
    'filters' => 'array{search?: string, page: int}', // → filters: { search?: string; page: number }
    'counts' => 'array<string, int>',                 // → counts: Record<string, number>
    'authors' => 'list<User>',                        // → authors: User[]
    'editor' => '?UserResource',                      // → editor: WrappedResource<UserResource> | null
])]
```

A type is read as PHPDoc only when it uses PHPDoc-only syntax (an array shape, `?T`, `int`, `float`, `bool`, `mixed`, `list<…>`, `array<…>`, a hyphenated keyword such as `non-empty-string`) and no TypeScript-only name (`number`, `unknown`, `Record<…>`, a helper type); otherwise it is TypeScript and written as-is, except that a bare model, enum or resource name in it (`'team' => 'TeamResource'`, `'Record<string, User>'`) is resolved like a class-string and imported: through the controller's imports, else as the one generated type of that name. A type that mixes the two (`array<string, number>`), is empty or has unbalanced brackets becomes `unknown` with a warning, so `--strict` fails on it, as does a PHPDoc type Typefinder cannot express (`callable`).

`pages.d.ts` also declares `SharedPageProps`, the props every page gets: Inertia's `errors` (`Record<string, string>`) and each key the `share()` and `shareOnce()` methods of your Inertia middleware (classes under `app/Http/Middleware` extending `Inertia\Middleware`, directly or through a class of your own) return. It is written whenever the Inertia category is enabled, with an empty `PageProps` when no action is tagged, so `SharedPageProps` can be used without `#[TypefinderPage]`. With several such middlewares, a key that not all of them share is optional, as a page gets the props of one (an abstract one does not count). A key wrapped in `Inertia::optional()`, `defer()` or `lazy()` is optional, as the first response lacks it. Keys are `unknown` unless `share()` documents them:

```php
/**
 * @return array{auth: array{user: User|null}, flash: array{message: string|null}}
 */
public function share(Request $request): array
```

What the frontend gets is the serialised props, which can differ from what `share()` returns in PHP: Inertia resolves lazy closures (`'nav' => fn (): array => …`), and a `...parent::share($request)` spread is only `array<string, mixed>` to an analyser. A `@return` shape that describes the serialised props then fails PHPStan or Psalm. Use `@typefinder-return` instead: Typefinder reads it before `@phpstan-return` / `@psalm-return` / `@return`, and no analyser checks it against the body:

```php
/**
 * @typefinder-return array{name: string, nav: array{unread: int}}
 *
 * @return array<string, mixed>
 */
public function share(Request $request): array
```

Static analysers and Rector do not read `@typefinder-return`, so a class used only in it counts as an unused import: Rector's import cleanup (`withImportNames(removeUnusedImports: true)`) removes its `use` line, and the short name then resolves to the wrong class or to `unknown`. Write such a class fully qualified in the tag (`array<value-of<\App\Enums\Ability>, bool>`), or let `QualifyTypefinderReturnRector` do it (see [Rector rules](#rector-rules)). This applies to a resource's `toArray()` too.

A dotted prop key is nested, as Inertia unpacks it: `'auth.user' => …` is `auth: { user: … }`, in `SharedPageProps` and `PageProps` alike.

`PageProps` entries do not include the shared props. Combine them where you read the props; a page's own prop wins over a shared one of the same name, as in Inertia:

```typescript
import type { PageName, PageProps, SharedPageProps } from '@/typefinder';

type Props<N extends PageName> = Omit<SharedPageProps, keyof PageProps[N]> & PageProps[N];

const { auth, post } = usePage<Props<'Posts/Show'>>().props;
```

### Broadcasting (opt-in, `typefinder.broadcasting.enabled`)

Consolidated `broadcasting.d.ts` with four maps: `BroadcastPublicChannels`, `BroadcastPrivateChannels`, `BroadcastPresenceChannels`, and a flat `BroadcastEvents` keyed by broadcast name. When an event uses an `EncryptedPrivateChannel` (or declares the channel type `'encrypted'`), a fifth, `BroadcastEncryptedPrivateChannels`, lists those channels under the names Echo's `encryptedPrivate()` takes. Classes implementing `ShouldBroadcast` are discovered automatically; `#[TypefinderBroadcast(payload: [...], channel: ...)]` overrides reflection for the tricky cases.

An event's payload is typed, first match wins, from:

1. `#[TypefinderBroadcast(payload: [...])]`.
2. A PHPDoc `@return array{…}` shape on `broadcastWith()` (also `@phpstan-return` / `@psalm-return` and type aliases), read like a resource's `toArray()` shape. Class names resolve through the event file's imports; a key marked `key?:` is optional.
3. The values `broadcastWith()` returns when it runs on an instance built without the constructor, or, when it cannot run, the literal keys it returns, typed `unknown` with a warning.
4. Without `broadcastWith()`, the event's public properties.

```php
/** @return array{id: int, status: PostStatus, note?: string} */
public function broadcastWith(): array { … }   // → { id: number; status: PostStatus; note?: string }
```

Channels come from `broadcastOn()`, called on an instance built without the constructor, whose public properties that are null are filled with a placeholder. When that fails, it runs again with the uninitialized ones filled too. So a property used in a channel name gives `{name}`: `'orders.'.$this->orderId` gives `orders.{orderId}`, and for a model property, `'posts.'.$this->post->id` (or its `getKey()` / route key) gives `posts.{post}`. The name `broadcastAs()` returns is read the same way: `'order.'.$this->kind` is the event `order.{kind}`; one that cannot be evaluated is listed under its class name, with a warning. An event whose channels still cannot be resolved, a conditional list for example, declares them on the attribute, `channel` + `channelType` for one, `channels` for several:

```php
#[TypefinderBroadcast(channels: ['admin.attempts' => 'private', 'admin.attempts.{attempt}' => 'private'])]
```

### Helpers (always emitted)

`helpers.d.ts` ships eleven generic response wrappers that work with *any* generated type:

```typescript
// JsonResource / ResourceCollection envelopes
WrappedResource<T>                      { data: T }
WrappedResourceCollection<T>            { data: T[] }

// Paginated JsonResource collections
PaginatedResourceCollection<T>          paginate()       — adds links + full meta
CursorPaginatedResourceCollection<T>    cursorPaginate() — adds links (no first/last) + meta (next/prev cursor)
SimplePaginatedResourceCollection<T>    simplePaginate() — adds links (no last) + meta (no total)

// Raw model paginators (returned without a Resource)
PaginatedModel<T>                       paginate()       — PaginationFields & { data: T[] }
PaginationFields                        current_page, last_page, total, links, …
SimplePaginatedModel<T>                 simplePaginate() — current_page, current_page_url, next_page_url, …
CursorPaginatedModel<T>                 cursorPaginate() — next_cursor, prev_cursor, next_page_url, …

// Error envelopes
ValidationErrorResponse                 { message: string; errors: Record<string, string[]> }
ErrorResponse                           { message: string }
```

Consumers write `WrappedResource<UserResource>` or `PaginatedResourceCollection<PostResource>` at the fetch site. When you return a raw paginator from `Model::paginate()` without wrapping in a Resource, use `PaginatedModel<User>` instead (`SimplePaginatedModel<User>` / `CursorPaginatedModel<User>` for `simplePaginate()` / `cursorPaginate()`).

### Drift checks

Generation compares what you declare with what your code actually produces, by key name only (types are never compared), and reports mismatches as warnings:

- **Resources:** the keys of a declared shape (`#[TypefinderResource(shape: [...])]`, or a PHPDoc `@return array{…}`) against the literal keys returned by the `toArray()` in the resource's own file. Inherited or trait-provided `toArray()` methods are not read.
- **Model-typed resources:** a resource typed as a model (by the `{Model}Resource` name convention or `#[TypefinderResource(model: …)]`) against that model's type: columns (required, nullable or not), relations (optional), less `omit`, plus `extend`. Hidden columns are not in the model type, so returning one is reported. The resource's default `toArray()` and `return parent::toArray($request);` are not checked. Incremental runs (`--only`, watch) read the model's type from the extraction cache, which every run brings up to date with the model files first. A migration, or an edited parent model or trait, makes the models that depend on it extracted again.
- **Pages:** the props of a `#[TypefinderPage]` against the props the same action passes to `Inertia::render()` or the `inertia()` helper for that component (literal arrays, `compact()`, chained `->with()` calls, and `Inertia::optional|lazy|defer` wrappers). Several `#[TypefinderPage]` attributes for one component on one action are merged first, as in the generated type: a prop is optional when any of them leaves it out or lists it in `optional`. Only with `typefinder.inertia.enabled`.

The checks favour precision. When the code is not fully literal (a spread, `parent::toArray()`, a computed key), only "undeclared key" warnings are reported, since a key that is certainly returned and not declared is still a fact, while a missing key cannot be proven. Only renders the action makes directly are read, not renders in a helper method or a base controller: an action whose every return is such a call gets no page warnings, and an action that also returns anything other than a direct render of the page (a helper call, a redirect, another page, a bare `return;`) gets only "undeclared prop" warnings. A key is called conditional only when it is conditional everywhere it appears (`$this->when*()`, `unless()` or `transform()` without a default, `mergeWhen()`, `mergeUnless()`). An early `return [];` guard in `toArray()` does not make the other keys "not always returned". A file that fails to parse produces no drift warnings.

Shared Inertia props are never reported as not passed: `errors` (shared by Inertia itself), the literal keys returned by `share()` and `shareOnce()` in middleware under `app/Http/Middleware` that extends `Inertia\Middleware` (`return array_merge(parent::share($request), [...])` or `[...parent::share($request), ...]`), and, in an action that calls `Inertia::share()` itself, every prop. Passing a shared prop explicitly without declaring it is still reported.

Warnings (`{R}` is the resource class, `{C}::{m}` the controller method):

- `{R}::toArray() returns key "k" not declared in #[TypefinderResource] shape` (or `PHPDoc @return shape`)
- `{R}::toArray(): #[TypefinderResource] shape declares "k" but toArray() never returns it`
- `{R}::toArray(): … declares "k" as required but toArray() does not always return it (make it optional?)`
- `{R}::toArray(): "k" is conditional in code but required in …`
- `{R}::toArray() does not match the {M} model type it is typed as (by name): returns undeclared "a"; never returns "b"; does not always return "c"; "d" is conditional but required — …`: one warning per model-typed resource, clauses left out when empty; `(by name)` is `(#[TypefinderResource(model:)])` for an attribute. The remedy is to adjust it with `#[TypefinderResource(model: …, omit: …, extend: …)]`, declare its shape with `#[TypefinderResource(shape: …)]` or a PHPDoc `@return array{…}` on `toArray()`, or set `typefinder.resources.infer_from_model_name` to `false` (attribute: adjust `omit` / `extend`, or declare a shape).
- `{R}: #[TypefinderResource] shape and PHPDoc @return shape disagree (only in attribute: {…}; only in PHPDoc: {…})`
- `{C}::{m}() passes prop "k" to Inertia page "X" but #[TypefinderPage] does not declare it`
- `{C}::{m}(): #[TypefinderPage] declares prop "k" for "X" but it is never passed`
- `{C}::{m}(): #[TypefinderPage] declares prop "k" for "X" as required but it is not always passed (add it to optional?)`
- `{C}::{m}(): prop "k" of "X" is optional or deferred in code but required in #[TypefinderPage] (add it to optional?)`

Drift never changes the emitted types. Full, `--only` and watch runs report it for the files they process; add `--strict` to turn these warnings into a failing exit code.

## Attribute reference

All attributes live under `Pentacore\Typefinder\Attributes\`.

| Attribute | Target | Purpose |
|---|---|---|
| `#[TypefinderIgnore]` | class | Skip any model, enum, form request, resource, controller, or event. |
| `#[TypefinderOverrides(['col' => 'T'])]` | model, form request | Override or add fields. Highest priority in type resolution. |
| `#[TypefinderWriteShape(serverFilled, respectMassAssignment, immutableOnUpdate)]` | model | Tune the Create/Update companions. |
| `#[TypefinderResource(shape / model / omit / extend)]` | `JsonResource` subclass | Declare a resource's TS shape or model extension. Takes precedence over a PHPDoc `@return array{…}` on `toArray()` and the name convention. |
| `#[TypefinderPage(component, props, optional, resolved)]` | controller action method | Map the method to an Inertia page component. Repeatable. |
| `#[TypefinderBroadcast(payload, as, channel, channelType, channels)]` | broadcast event class | Override reflection for events with dynamic `broadcastOn()`/`broadcastWith()`. |
| `#[TypefinderCast('T')]` | custom cast class | Declare the TS shape for a cast you own. |

Type values in `TypefinderOverrides`, `TypefinderResource` (`shape` and `extend`), `TypefinderPage` and `TypefinderBroadcast` can be TypeScript strings or class-strings. A model, enum or `JsonResource` class-string resolves to its generated type, with the import added for you, also inside unions and arrays:

```php
#[TypefinderPage(component: 'Posts/Show', props: [
    'post' => PostResource::class,
    'author' => User::class.' | null',  // → author: User | null
    'tags' => Tag::class.'[]',          // → tags: Tag[]
])]
```

A bare name works too: `'status' => 'Status | null'` is resolved through the file's imports, else as the one generated type of that name, and imported. In a form request's overrides, `File` and `Blob` are always the browser's types; write `File::class` for a model of that name. Class names that are none of these are written as-is.

## Custom casts

### Your own casts — `#[TypefinderCast]`

For cast classes you control, tag them with the attribute:

```php
use Pentacore\Typefinder\Attributes\TypefinderCast;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

#[TypefinderCast('{ theme: string; notifications: boolean }')]
class SettingsCast implements CastsAttributes
{
    // ... get() / set() implementations
}
```

### Third-party casts — `Typefinder` facade

For casts you can't modify (Spatie, Cknow, etc.), register them from a service provider:

```php
// AppServiceProvider::boot()
use Pentacore\Typefinder\Facades\Typefinder;

Typefinder::registerCast(
    \Spatie\MediaLibrary\Cast::class,
    'Media[]',
);

// Closure form — useful when the shape depends on runtime config:
Typefinder::registerCast(
    \Cknow\Money\MoneyCast::class,
    fn () => config('app.strict_money')
        ? '{ amount: number; currency: string; formatted: string }'
        : '{ amount: number; currency: string }',
);
```

### Resolution priority

When a cast is encountered, the resolver tries in order:

1. Runtime registry (`Typefinder::registerCast(...)`).
2. Config overrides (`typefinder.casts.type_map`).
3. `#[TypefinderCast]` attribute on the cast class.
4. Built-in name map (`datetime`, `array`, etc.) and class map (`AsCollection::class`, etc.).
5. Enum detection → a reference to the generated type of a backed enum, or the union of the case names of a pure one.
6. Parameterised casts (`decimal:2`, `datetime:Y-m-d`, `MyCast::class.':arg'`) with no exact match: steps 1–5 retried with the part before the first `:`. `AsEnumCollection:` / `AsEnumArrayObject:` arguments emit the enum array type.
7. Fall back to `unknown` (emits a warning).

## Rector rules

Typefinder ships [Rector](https://getrector.com) rules that keep the code it reads in shape. Rector is not a dependency of Typefinder; install `rector/rector` (2.8 or later) to use them, then add one or both sets:

```php
use Pentacore\Typefinder\Rector\TypefinderSetList;

return RectorConfig::configure()
    ->withSets([
        TypefinderSetList::TYPEFINDER, // every app
        TypefinderSetList::INERTIA,    // with typefinder.inertia.enabled
    ]);
```

Or pick single rules with `->withRules([...])`. All of them live under `Pentacore\Typefinder\Rector\`.

| Rule | Set | What it does |
| --- | --- | --- |
| `QualifyTypefinderReturnRector` | `TYPEFINDER` | Writes the imported class names in a `@typefinder-return` type fully qualified. Rector does not read that tag, so with `removeUnusedImports` it drops an import used only there; this rule runs first, so the name still resolves. |
| `SyncResourceShapeRector` | `TYPEFINDER` | Brings the PHPDoc `array{…}` on a resource's `toArray()` in line with the literal keys it returns, so the [drift check](#drift-checks) has nothing to report: adds missing keys, removes required keys that are never returned, and makes conditional or not-always-returned keys optional. Resources with `#[TypefinderResource]` or `#[TypefinderIgnore]`, and docs without a shape, are left alone. |
| `MigrateLegacyTypefinderApiRector` | `TYPEFINDER` | Moves the APIs removed in v2 and v3 to their attributes: `HasTypeOverrides` + `typeOverrides()` → `#[TypefinderOverrides]`, `HasWriteShapeContract` + `typefinder*()` methods → `#[TypefinderWriteShape]`, `HasTypeDefinition` + `typeDefinition()` → `#[TypefinderCast]`. A method moves only when it returns one constant expression; the removed trait and interface are dropped either way. `typeOverrides()` and `typeDefinition()` move only in a class that names the trait or interface itself: move those of a class that inherits it by hand. |
| `AddTypefinderPageRector` | `INERTIA` | Adds `#[TypefinderPage]` to each public controller action that returns `Inertia::render('X', [...])` or `inertia('X', [...])`, one per component, with the props it passes. Props wrapped in `Inertia::optional()`, `lazy()` or `defer()`, or missing from some render of the component, go in `optional`. Skips actions that already have the attribute, `#[TypefinderIgnore]`, and components whose props are not a literal array. |
| `SyncSharedPropsShapeRector` | `INERTIA` | Documents what the `share()` and `shareOnce()` of your Inertia middleware return: adds a `@typefinder-return array{…}` of the literal keys to a method without a shape, or adds the missing keys to the shape it has. A key in `Inertia::optional()`, `defer()` or `lazy()` is optional. Keys from `parent::share()` are never removed. |

Added keys and props are typed where PHPStan is sure: strings, numbers, booleans, `null`, models and backed enums (`Post::class`, `User::class.' | null'`), and lists or collections of them. Anything else is `mixed` in a PHPDoc and `'unknown'` in a page prop, for you to fill in. A page prop that is a single resource is its class (`PostResource::class`), which is typed [in its wrapper](#pages-opt-in-typefinderinertiaenabled). A resource collection stays `'unknown'`, as its type depends on whether it is paginated: write `WrappedResourceCollection<…>` or `PaginatedResourceCollection<…>`. The doc rules change only the keys they add, remove or mark optional; the rest of the doc keeps its layout.

## Configuration

```php
// config/typefinder.php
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
        'type_map' => [],
    ],

    'enums' => [
        'enabled' => true,
        'paths' => [app_path('Enums')],
        'emit_values' => false,                         // true → `.ts` with `as const` runtime values
    ],

    'requests' => [
        'enabled' => true,
        'paths' => [app_path('Http/Requests')],
        'extract_nested' => false,
    ],

    'resources' => [
        'enabled' => true,                              // default-on; ships with Laravel core
        'paths' => [app_path('Http/Resources')],
        'infer_from_model_name' => true,                // UserResource → User when no attribute or PHPDoc shape
    ],

    'inertia' => [
        'enabled' => false,                             // opt-in
        'paths' => [app_path('Http/Controllers')],
    ],

    'broadcasting' => [
        'enabled' => false,                             // opt-in
        'paths' => [app_path('Events')],
    ],

    'casts' => [
        'type_map' => [],
    ],

    'watch' => [
        'worker_timeout' => 300,                        // seconds; 0 = no limit
    ],
];
```

## JSON output shape (`--json`)

```json
{
  "success": true,
  "duration_ms": 47,
  "output_path": "/abs/path/to/resources/js/typefinder",
  "counts": { "models": 4, "enums": 2, "requests": 2, "resources": 1 },
  "files": [
    { "path": "models/Post.d.ts", "written": true, "removed": false },
    { "path": "resources/OldResource.d.ts", "written": false, "removed": true }
  ],
  "warnings": ["skipped App\\Http\\Resources\\Foo: no shape, model, or name-match"],
  "errors": []
}
```

`counts` is the number of types each output directory or file holds after the run (`models` includes pivots; `pages` and `broadcasting` count pages and events), changed or not. It is `{}` when nothing is generated. `files` lists only the files the run wrote or removed.

## AI agent skill (Laravel Boost)

Optional. The package ships a [Laravel Boost](https://github.com/laravel/boost) guideline and a `typefinder-development` skill. They teach AI coding agents (Claude Code, Cursor, Codex and others Boost supports) when to regenerate, to run `php artisan typefinder:generate --json`, to parse the output and to act on its warnings.

Boost finds them in the installed package, so there is nothing to publish. With Boost installed, run:

```bash
php artisan boost:install
```

and pick Typefinder when it asks which third-party guidelines and skills to install. After updating Typefinder, refresh the installed copies with:

```bash
php artisan boost:update
```

## Testing

```bash
vendor/bin/phpunit
```

Tests use Orchestra Testbench with a real SQLite database and the `workbench/` Laravel application as fixtures.

## License

MIT — see [LICENSE](../../LICENSE).
