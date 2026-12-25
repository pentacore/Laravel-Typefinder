# Project guidelines

## What this is

Laravel Typefinder — a Laravel package that scans Models, Enums, Casts, and Form Requests and emits matching TypeScript `.d.ts` definitions. Published as:

- Composer: `pentacore/laravel-typefinder` (Packagist; root `composer.json`).
- npm: `@pentacore/vite-plugin-laravel-typefinder` (npm registry; `packages/vite-plugin-laravel-typefinder/`).

Both are versioned in lockstep by semantic-release.

## Repo layout

```
.                                   root composer package lives here
├── packages/
│   ├── laravel-typefinder/src/     PHP source (namespace Pentacore\Typefinder\*)
│   │   ├── Analysis/               reads source: Inertia shared props, @query keys, drift checks, page merging
│   │   ├── Cache/                  ExtractionCache and its keys
│   │   ├── Protocol/               NDJSON messages between typefinder:watch and the Vite plugin
│   │   ├── Commands/               typefinder:generate + typefinder:watch artisan commands
│   │   ├── Attributes/             class-level attributes (see Attributes below)
│   │   ├── Extractors/             Model / Enum / Request AST→metadata
│   │   ├── Renderers/              TypeScriptRenderer emits the .d.ts strings
│   │   ├── Rector/                 Rector rules + TypefinderSetList for apps (rector/rector is only suggested)
│   │   ├── Resolvers/              column / cast / morph / pivot resolvers
│   │   ├── Services/               Generator (run + emit), FileExtractor, OutputTree
│   │   └── Support/                Categories, ClassDiscovery, parsing helpers
│   ├── laravel-typefinder/config/  default typefinder.php
│   └── vite-plugin-laravel-typefinder/  npm package (the Vite plugin)
├── resources/boost/                Laravel Boost guideline + skill, for AI agents in projects that use the package
├── tests/                          PHPUnit (Unit + Feature suites)
├── workbench/                      Testbench fixture Laravel app
│   ├── app/{Models,Enums,Http,Casts,Events}  fixture classes for tests
│   └── database/migrations/        fixture migrations (SQLite :memory:)
├── scripts/sync-php-version.mjs    semantic-release → root composer.json + Version.php
└── docs/                           gitignored; local specs/plans live here
```

## Core conventions

- **Namespace:** `Pentacore\Typefinder\…` (psr-4 maps it to `packages/laravel-typefinder/src/`).
- **Minimum PHP:** 8.4 (8.3 and Laravel 11 were dropped in v5.0 via `feat!:`). PHP 8.5 pipe operator (`|>`) is **not** allowed in source — it parses only on 8.5 and breaks the matrix.
- **Laravel matrix tested in CI:** 12 / 13 × PHP 8.4 / 8.5. See `.github/workflows/tests.yml`.
- **Local PHP may be 8.5+.** That means local `phpunit` passes version-specific code that CI rejects. When touching syntax, think "does this parse on 8.4?"
- **Test suite is Testbench-based.** Tests extend `Tests\TestCase` (`tests/TestCase.php`) which loads `workbench/database/migrations/` automatically. Use `workbench_path()` from `Orchestra\Testbench` to point at fixture files.
- **Feature suite vs Unit suite:** files under `tests/Feature/` are the Feature suite; everything else under `tests/` is the Unit suite. PHPUnit config is `phpunit.xml.dist`.

## Pre-commit checks (mandatory)

Run these from the repo root before `git commit`:

1. `vendor/bin/pint` — apply PHP code style fixes.
2. `vendor/bin/rector process` — apply Rector refactorings.
3. `vendor/bin/phpstan analyse`.
4. If any staged changes touch `packages/vite-plugin-laravel-typefinder/`, run `npm run lint` (root-level — uses the workspace) and fix issues.

Re-stage any files modified by these tools before committing. CI runs `--test` / `--dry-run` variants and fails on drift, so fixing locally is cheaper.

## Docs to update with a change in behaviour

- `packages/laravel-typefinder/README.md`, or the Vite plugin's README: the user documentation.
- `resources/boost/guidelines/core.blade.php` and `resources/boost/skills/typefinder-development/{SKILL,REFERENCE}.blade.php`: what agents in users' projects read. `tests/Feature/BoostDocsTest.php` renders them with Boost and checks the config keys, casts and helpers they list; the rest is on you. Do not use `$assist` inside `@verbatim`: Blade leaves it as is (#416).
- This file, when the structure, a category, an attribute or a convention changes.

## Commit messages

- Conventional Commits (`feat:`, `fix:`, `chore:`, `test:`, `docs:`, `refactor:`, `ci:`, `style:`, `perf:`, `build:`). `feat!:` or `BREAKING CHANGE:` for breaks.
- One-line subject, no extended body unless genuinely needed.
- **Never** add `Co-Authored-By` trailers.
- **Never** use `--no-verify`.

## Feature gating discipline

Gate behind an opt-in config flag **only** when the feature:

1. Depends on an optional third-party package or stack the user may not have installed (e.g. Inertia, Laravel Echo / broadcasting), **or**
2. Requires a newer Laravel version than the package's current minimum (so users on older Laravel don't regress).

Features that work for every supported Laravel version and don't need extra dependencies should just ship on. Adding a flag "just in case" is clutter — default-on is the right call when the feature is universally applicable.

Examples:
- Write-shape emission — pure Eloquent, works on every supported Laravel. Would not have needed a flag if added today (the existing `emit_write_shapes: false` is historical; leave it but don't treat it as precedent).
- Inertia page prop typing — gated, because users without Inertia shouldn't pay the AST-walk cost or get irrelevant config noise.
- Broadcasting / Echo events — gated, same reason.

## What gets emitted

Every generation run produces a tree under `output_path` (default `resources/js/typefinder/`). Categories:

| Category | Path | Default | Source |
| --- | --- | --- | --- |
| Models | `models/{Name}.d.ts` (includes `{Name}Create` + `{Name}Update`) | on | `app/Models/*` |
| Enums | `enums/{Name}.d.ts` (or `.ts` with `as const` values when `enums.emit_values` is on) | on | `app/Enums/*` (backed enums) |
| Form Requests | `requests/{Name}.d.ts` (plus `{Name}Query` for rule keys tagged `@query`, read by `Analysis\QueryRuleKeys` from `rules()` and the methods / other classes it takes rules from) | on | `app/Http/Requests/*` |
| Pivots | `models/{Name}Pivot.d.ts` (alongside models — derived, not a separate category) | on | derived from `belongsToMany`/`morphToMany` |
| Resources | `resources/{Name}.d.ts` | on | `app/Http/Resources/*` (`JsonResource` subclasses) |
| Pages | `pages.d.ts` (single file, plus `SharedPageProps` from `Analysis\InertiaSharedProps::shape()`; written whenever enabled, `PageProps = {}` with no tagged action) | **off** | controller actions tagged `#[TypefinderPage]` |
| Broadcasting | `broadcasting.d.ts` (single file) | **off** | classes implementing `ShouldBroadcast` |
| Helpers | `helpers.d.ts` (single file) | always | eleven generic response wrappers (`WrappedResource`, `WrappedResourceCollection`, three resource paginators, `PaginatedModel` + `PaginationFields`, `SimplePaginatedModel`, `CursorPaginatedModel`, `ValidationErrorResponse`, `ErrorResponse`) — see README |
| Category barrels | `{category}/index.d.ts` | with the category | re-export every type of every file, companions included (`Generator::barrelExports()` leaves out a companion name another file also exports, with a warning) |
| Top-level barrel | `index.d.ts` | always | re-exports every emitted category |

Default-off categories are gated because they depend on optional Laravel features (Inertia, broadcasting). The rest default on per the gating rule above.

Drift checks: `Analysis\KeyDriftDetector` (over `Analysis\ResourceDrift` and `Analysis\PageDrift`, which share `Analysis\DriftComparer::compare()`; run from `Generator`, full and incremental) warns when a resource's declared shape, a model-typed resource's model type (one aggregated warning; incremental runs take the model from the extraction cache) or a `#[TypefinderPage]` disagrees with the literal keys `toArray()` / `Inertia::render()` produce; never changes emitted types. Shared Inertia props come from `Analysis\InertiaSharedProps` (parses the `share()` and `shareOnce()` of the middleware in `app/Http/Middleware`, and of the app classes it extends). The type of a list of resources comes from `Support\ResourceList` everywhere, the wrapper of a resource page prop from `Support\ResourceWrapper`.

## Generation pipeline

`Services\Generator` runs every generation in two steps, and full and incremental (`--only`, watch) runs share both:

1. **Extract** into `Cache\ExtractionCache` (one entry per category and source file; `null` for a file that yields no type). `Services\FileExtractor::extract($file, $category)` is the only place a file becomes an extraction. A full run extracts every file. An incremental run extracts the files it was given plus any without a fresh cache entry, and is a full run when no cache could be restored.
2. **Emit** the whole tree from the cache (`Generator::emit()` through `Services\OutputTree`, which writes only what differs): morph targets, pivots, name checks, barrels and pruning all happen here.

Shared pieces: `Support\Categories` is the one definition of the categories (extraction order, which are opt-in, their directories); `Support\ClassDiscovery` lists the files of a directory and loads the class each declares; every extractor's `isEmittable($class)` is the one filter for its category (`extractFromDirectory()` and `FileExtractor` both call it). `Resolvers\PivotResolver` and `Analysis\PageMerger` derive pivots and merged pages for the emit step.

The two modes differ only in what happens when a file cannot be extracted: a full run aborts, an incremental run reports it in `RegenResult::$failed` and keeps the cached entry. Do not add a write path or a filter that only one mode goes through; that is how #110 and #111 happened. `tests/Feature/IncrementalParityTest.php` holds the invariant (an incremental run leaves the output of a full run).

`typefinder:watch` never extracts in its own process: PHP cannot reload a class, so a process that has loaded one keeps its enum cases, `rules()`, `$casts` and attributes (#124). `Services\RegenWorker` answers each request in a fork of the watcher, or in a new `typefinder:watch --in-process` process when it cannot fork (no pcntl) or a class loaded while booting has changed. Both run `Generator::generatePaths()`. `tests/Feature/WatchFreshClassesTest.php` covers it with real watcher processes.

## Attributes

All under `Pentacore\Typefinder\Attributes\`. Detected via reflection; no trait inheritance involved.

- `#[TypefinderIgnore]` — skip any model/enum/request/resource/controller/event.
- `#[TypefinderOverrides(['col' => 'TSType'])]` — override or add fields on a model or form request.
- `#[TypefinderWriteShape(serverFilled: [...], respectMassAssignment: null, immutableOnUpdate: [...])]` — tune the Create/Update companion shapes.
- `#[TypefinderResource(shape / model / omit / extend)]` — declare a JSON resource's shape. Without the attribute, a PHPDoc `@return array{…}` on `toArray()` declares it (beats the name convention, applies even with `infer_from_model_name` off), or, with no shape on its own `toArray()`, `Resolvers\PhpDocShapeResolver` composes one from the documented helpers / `parent::toArray()` that body returns (`Resolvers\ShapeComposer`; doc parsing and scopes live in `Resolvers\PhpDocReader`); then a `ResourceCollection` subclass is a list of the resource it collects; then the class-name convention (`UserResource` → `User`); a `JsonApiResource` stops at the attribute (#334); last, `Resolvers\LiteralShapeResolver` types a literal-key `toArray()` from its keys. Bare class names in the type strings of every attribute (`shape` / `extend`, page props, overrides, broadcast payloads) are qualified by `Resolvers\BareClassNames` in the extractor, so the renderer imports them (#278, #297, #299).
- `#[TypefinderPage(component, props, optional, resolved)]` — tag a controller action method as an Inertia page (repeatable). A prop type that is a PHPDoc type (`array{id: int}`, `list<User>`) is converted to TS by `Resolvers\PagePropType` (in `ControllerExtractor`); a mixed or invalid one becomes `unknown` with a warning. `resolved` lists props a helper passes as `->resolve()` arrays (typed unwrapped, #289); not followed automatically, because the extraction cache does not track helper files.
- `#[TypefinderBroadcast(payload, as, channel, channelType, channels)]` — override reflection for broadcast events with dynamic `broadcastOn()`/`broadcastWith()` (`channels` is a name → type map for several channels; a model property in a channel name is prefilled as `{property}`). Without it, a PHPDoc `@return array{…}` shape on `broadcastWith()` types the payload, before the values it returns.
- `#[TypefinderCast('{ … }')]` — declare the TS shape for a custom cast class you own. For third-party casts, use `Typefinder::registerCast()` from a service provider instead.

Workbench fixtures demonstrate each: `Post.php` (overrides), `Invoice.php` (write-shape), `Article.php`/`Product.php` (fillable/guarded), `LegacyModel.php` (ignore), `Http/Resources/*` (resources), `Http/Controllers/*` (pages), `Events/*` (broadcasting), `Casts/SettingsCast.php` (cast attribute).

## Rector rules

`Rector\` holds rules for apps that use Typefinder, grouped in `TypefinderSetList::TYPEFINDER` / `INERTIA` (set files in `Rector/config/`). Rector is a `suggest`, not a dependency, so nothing outside `Rector\` may reference Rector classes. The rules reuse the analysis Typefinder runs: `AddTypefinderPageRector` reads renders with `PageDrift::render()`, and the two shape rules apply `DriftComparer::compare()` through `Rector\Support\ShapeDocSync`, so a synced doc reports no drift. Doc edits go through `Rector\Support\DocTokens` (phpdoc-parser tokens with indexes), which changes only the edited tokens. Tests are Rector fixture tests under `tests/Rector/` (`*.php.inc`, before and after `-----`).

## Cast type resolution

When a model uses `protected $casts = ['foo' => SomeCast::class]`, the generator resolves the TS shape in this order:

1. `Typefinder::registerCast(SomeCast::class, '…')` runtime registrations (facade-bound singleton).
2. `config('typefinder.casts.type_map')` array.
3. `#[TypefinderCast('…')]` attribute on `SomeCast`.
4. Built-in name/class map (`datetime`, `AsCollection`, etc.).
5. Enum detection → a reference to the generated type of a backed enum, the union of the case names of a pure one.
6. The same steps for the part before the first `:` of a cast with parameters.
7. Fallback to `unknown` with a warning.

## Releases

- Semantic-release runs on every push to `master` after `Tests` is green. Config: `.releaserc.json`. Workflow: `.github/workflows/release.yml`.
- Version sync: `scripts/sync-php-version.mjs` writes the next version into root `composer.json` and `packages/laravel-typefinder/src/Version.php`. Root composer.json carries `"version"` so Packagist doesn't need a retag.
- Additive features (most of what we ship) → `feat:` → minor bump. Only platform floor changes or breaking type-output changes justify a major.
- Packagist is pinged via the `update-package` API after publish. The first package registration has to be done manually at https://packagist.org/packages/submit.

## Specs and plans

`docs/` is gitignored on purpose. Session-specific design docs and implementation plans live under:

- `docs/superpowers/specs/` — design specs (problem, approach, decisions).
- `docs/superpowers/plans/` — bite-sized implementation plans derived from specs.

These are working documents, not shipped artifacts. When writing them, don't assume they'll be readable by anyone outside the current session — they're for checkpointing, not for users.

Active roadmap: `docs/superpowers/specs/2026-04-14-typefinder-next-features.md` (write-shape split, Inertia and broadcasting have all shipped). Deferred backlog: `docs/superpowers/specs/2026-04-13-typefinder-deferred-backlog.md`.

## Safety notes (GitHub Actions)

Workflow files trigger a security reminder hook warning about command injection. The pattern to follow:

```yaml
env:
  SOMETHING: ${{ github.event.… }}
run: |
  echo "$SOMETHING"   # safe — never inline ${{ github.event.… }} in a run: block
```

Already applied in `release.yml`. Keep it that way when editing workflows.
