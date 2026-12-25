---
name: typefinder-development
description: Regenerate TypeScript type definitions when Laravel source that backs those types changes. Run after migrations, model edits, enum changes, form request rule changes, resource tweaks, or controller/event attribute additions.
license: MIT
metadata:
    author: Martin Claesson <contact@pentacore.se>
---
@php
    /** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
# Typefinder Development

## Documentation

The documentation for this project is in its README files:
- vendor/pentacore/laravel-typefinder/README.md
- vendor/pentacore/laravel-typefinder/packages/laravel-typefinder/README.md
- node_modules/@pentacore/vite-plugin-laravel-typefinder/README.md (the Vite plugin, when it is installed)

A deeper explanation of Typefinders workings can be found in the neighbouring REFERENCE file.

## Quick reference

### When to regenerate

Any of these changes should trigger a regenerate:

- A migration added, renamed, or retyped a column. Run the migration first: column types are read from the database.
- A model changed `$casts`, `$hidden`, `$visible`, `$fillable`, `$guarded`, `$attributes`, an accessor or mutator, a relationship method, or a `#[TypefinderOverrides]` / `#[TypefinderWriteShape]` attribute.
- A `FormRequest`'s `rules()` or `#[TypefinderOverrides]` changed.
- A backed enum was added, renamed, or had cases changed.
- A `JsonResource` or `ResourceCollection` was added, its `#[TypefinderResource]` attribute changed, the PHPDoc `@return array{…}` on its `toArray()` or `with()` changed, the keys an undocumented `toArray()` returns changed, or a documented helper (or parent `toArray()`) its undocumented `toArray()` returns changed.
- A controller action was tagged (or untagged) with `#[TypefinderPage]`, or the attribute changed.
- `share()` or `shareOnce()` of the Inertia middleware changed.
- A class implementing `ShouldBroadcast` was added, or its payload, channels or `broadcastAs()` name changed.
- A custom cast class was added/modified, or a `Typefinder::registerCast(...)` entry was added to a service provider.

### Generate Types

Run after any of the above criteria match if the vite plugin (`@pentacore/vite-plugin-laravel-typefinder`) isn't installed:
```bash
{{ $assist->artisanCommand('typefinder:generate --json') }}
```

The command emits a single JSON object on stdout. Relevant fields:

- `success` (bool) — if `false`, read `errors[]` and stop.
- `counts` — number of types per category after the run, changed or not (`models`, `enums`, `requests`, `resources`, `pages`, `broadcasting`).
- `files[]` — only the files the run changed, each `{ path, written, removed }`: `written: true` for a new or changed file, `removed: true` for a deleted one. An empty list means nothing in the backend changed in a way that affects frontend types.
- `warnings[]` — non-fatal notices. Surface these to the user verbatim.

For a CI-style regression check (fails when regeneration would change anything on disk) use `--check` instead of `--json`; it needs the generated output committed (`gitignore_generated` => false). Add `--strict` to either workflow to also fail when the run produced any warning, including drift warnings (a resource shape, a model-typed resource or a `#[TypefinderPage]` whose keys no longer match what `toArray()` / `Inertia::render()` actually return). For a human-readable step-by-step trace use `--debug`.

### Import Patterns
@boostsnippet("Typefinder type import", "typescript")
// Named type imports
import type { Post } from '@/typefinder/models/Post'
// A category barrel re-exports every type of every file, companions included
import type { PostCreate, PostUpdate } from '@/typefinder/models'
// Response wrappers
import type { PaginatedResourceCollection } from '@/typefinder/helpers'
@endboostsnippet

`@/` stands for `resources/js/`: use the alias the project has.

## After running

- If frontend code imports from the regenerated types, verify it still type-checks (`tsc --noEmit` or the project's build/check script).
- If `warnings[]` is non-empty, relay them. A typical warning is "`Model.column`: cast '…' has no TypeScript mapping — emitted as `unknown`". Fix it with one of: a `#[\Pentacore\Typefinder\Attributes\TypefinderCast('T')]` attribute on the cast class (if the user owns it), a `Typefinder::registerCast(...)` call from a service provider (for third-party casts), or an entry in `typefinder.casts.type_map` in `config/typefinder.php`. A model from a package that has no generated type gets one in `typefinder.models.type_map`.
- Do **not** edit files under the output path (default `resources/js/typefinder/`). They are regenerated on every run and edits will be lost. The correct escape hatch is an attribute on the source class: `#[TypefinderOverrides([...])]` on a model or form request, `#[TypefinderResource(...)]` on a resource, `#[TypefinderPage(...)]` on a controller action, `#[TypefinderBroadcast(...)]` on an event.

## Debug mode

`{{$assist->artisanCommand('typefinder:generate --debug')}}` prints `[typefinder]`-prefixed lines describing each extraction step. Useful when a generate run aborts — the last `parsing category=… class=…` line in the output identifies the class that triggered the failure.
