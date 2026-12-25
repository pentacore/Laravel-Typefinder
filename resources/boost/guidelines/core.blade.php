@php
    /** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
# Laravel Typefinder

This project uses `pentacore/laravel-typefinder` to auto-generate TypeScript type definitions from Laravel source. Generated files live under the configured `typefinder.output_path` (default: `resources/js/typefinder/`) and are kept in sync by running `{{$assist->artisanCommand('typefinder:generate')}}` — either manually, via the companion Vite plugin, or from CI.

## Config

The user can publish a config file with `{{$assist->artisanCommand('vendor:publish --tag=typefinder-config')}}`.
The values are available under the `typefinder` key.

## What gets emitted

- **Models** (`{{ $assist->appPath('Models/*') }}`) → `models/{Name}.d.ts`: the shape `toArray()` gives. It comes from the database schema, `$casts`, accessors and `$hidden` / `$visible`; relationships are optional fields. The file also has `{Name}Create` and `{Name}Update` (unless `typefinder.models.emit_write_shapes` is off), which follow `$fillable` / `$guarded`: a model without either gives an empty one.
- **Pivots** → `models/{Name}Pivot.d.ts`, derived from `belongsToMany` / `morphToMany` relationships.
- **Enums** (`{{ $assist->appPath('Enums/*') }}`) → `enums/{Name}.d.ts`, backed enums only. With `typefinder.enums.emit_values` on, a `.ts` file with an `as const` object and the union type.
- **Form Requests** (`{{ $assist->appPath('Http/Requests/*') }}`) → `requests/{Name}.d.ts`, from `rules()`. Rule keys tagged with a `@query` PHPDoc tag are query-string parameters: they go in `{Name}Query` in the same file.
- **Resources** (`{{ $assist->appPath('Http/Resources/*') }}`) → `resources/{Name}.d.ts`. The type comes from `#[TypefinderResource]`, else a PHPDoc `@return array{…}` on `toArray()`, else the resource a `ResourceCollection` collects, else the model of the same name (`UserResource` → `User`), else the literal keys of `toArray()`. A documented `with()` gives `{Name}With` in the same file.
- **Pages** (opt-in, `typefinder.inertia.enabled`, `{{ $assist->appPath('Http/Controllers/*') }}`) → `pages.d.ts`: `PageProps`, keyed by Inertia component, from actions tagged `#[TypefinderPage(component: ..., props: [...])]`, and `SharedPageProps`, from `share()` and `shareOnce()` of the Inertia middleware.
- **Broadcasting** (opt-in, `typefinder.broadcasting.enabled`, `{{ $assist->appPath('Events/*') }}`) → `broadcasting.d.ts`: a map per channel type (public, private, presence, encrypted private) and a flat `BroadcastEvents`, from classes implementing `ShouldBroadcast`.
- **Helpers** (always) → `helpers.d.ts`, generic response wrappers. Use these instead of writing envelopes by hand:
    - Resources: `WrappedResource<T>`, `WrappedResourceCollection<T>`, `PaginatedResourceCollection<T>`, `SimplePaginatedResourceCollection<T>`, `CursorPaginatedResourceCollection<T>`.
    - Paginators returned without a resource: `PaginatedModel<T>`, `SimplePaginatedModel<T>`, `CursorPaginatedModel<T>`, `PaginationFields`.
    - Errors: `ValidationErrorResponse`, `ErrorResponse`.
- **Barrels**: `index.d.ts` in every category directory re-exports every type of its files, companions included, and the top-level `index.d.ts` re-exports every active category.

Never edit these files: change the PHP source, or correct a type with an attribute (`#[TypefinderOverrides]` on a model or form request, `#[TypefinderResource]` on a resource).

## Custom cast types

For casts you own, tag the class:

```php
use Pentacore\Typefinder\Attributes\TypefinderCast;

#[TypefinderCast('{ theme: string; notifications: boolean }')]
class SettingsCast implements CastsAttributes { /* get() / set() */ }
```

For casts you can't modify (third-party packages), register them from a service provider:

```php
use Pentacore\Typefinder\Facades\Typefinder;

Typefinder::registerCast(\Spatie\MediaLibrary\Cast::class, 'Media[]');
```

`Typefinder::registerCast()` accepts a closure as the second argument when the type depends on runtime config.
