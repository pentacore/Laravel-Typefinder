<?php

declare(strict_types=1);

namespace Tests\Feature;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Pentacore\Typefinder\Services\RegenResult;
use Tests\TestCase;

/**
 * Types generated from small apps written by each test: ordinary Laravel
 * code whose type was wrong or did not compile.
 */
final class ScratchAppTypesTest extends TestCase
{
    private string $root;

    private string $namespace;

    private Closure $autoload;

    protected function setUp(): void
    {
        parent::setUp();
        $id = str_replace('.', '', uniqid('', true));
        $this->root = sys_get_temp_dir().'/typefinder-scratch-'.$id;
        $this->namespace = 'Scratch'.$id;

        $config = ['typefinder.output_path' => $this->root.'/out', 'typefinder.inertia.enabled' => true, 'typefinder.broadcasting.enabled' => true];
        foreach (['models' => 'Models', 'enums' => 'Enums', 'requests' => 'Requests', 'resources' => 'Resources', 'inertia' => 'Controllers', 'broadcasting' => 'Events'] as $category => $directory) {
            File::ensureDirectoryExists($this->root.'/'.$directory);
            $config[sprintf('typefinder.%s.paths', $category)] = [$this->root.'/'.$directory];
        }

        config($config);
        $this->app->useAppPath($this->root);

        $this->autoload = function (string $class): void {
            $file = $this->root.'/'.str_replace('\\', '/', substr($class, strlen($this->namespace) + 1)).'.php';
            if (str_starts_with($class, $this->namespace.'\\') && is_file($file)) {
                require_once $file;
            }
        };
        spl_autoload_register($this->autoload);
    }

    protected function tearDown(): void
    {
        spl_autoload_unregister($this->autoload);
        File::deleteDirectory($this->root);
        @unlink(storage_path('framework/cache/typefinder/extractions.json'));
        parent::tearDown();
    }

    /** #308: `attributesToArray()` applies an accessor and then skips the cast. */
    public function test_a_column_with_an_accessor_has_the_accessors_type_when_read(): void
    {
        Schema::create('scratch_products', function (Blueprint $table): void {
            $table->integer('price');
            $table->integer('stock')->nullable();
            $table->string('title');
            $table->string('sku');
            $table->string('note');
            $table->json('options');
        });
        $this->write('Models/Product', <<<'PHP'
            use Illuminate\Database\Eloquent\Casts\Attribute;

            /** @property list<string> $options */
            #[\Pentacore\Typefinder\Attributes\TypefinderOverrides(['note' => "'a' | 'b'"])]
            class Product extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_products';
                protected $guarded = [];
                protected $casts = ['options' => 'array'];

                protected function price(): Attribute
                {
                    return Attribute::make(get: fn (int $v): string => number_format($v / 100, 2));
                }

                public function getStockAttribute($value): bool
                {
                    return $value > 0;
                }

                protected function title(): Attribute
                {
                    return Attribute::make(get: fn ($value) => ucfirst($value));
                }

                protected function sku(): Attribute
                {
                    return Attribute::make(set: fn (int $value): int => $value);
                }

                protected function note(): Attribute
                {
                    return Attribute::make(get: fn (): int => 1);
                }

                protected function options(): Attribute
                {
                    return Attribute::make(get: fn ($value): array => (array) json_decode($value));
                }
            }
            PHP);

        $regenResult = app(Generator::class)->generateFull();
        $output = $this->generated('models/Product');

        $this->assertStringContainsString(<<<'TS'
            export type Product = {
              price: string;
              stock: boolean;
              title: string;
              sku: string;
              note: 'a' | 'b';
              options: string[];
            };
            TS, $output);
        $this->assertStringContainsString(<<<'TS'
            export type ProductCreate = {
              price: number;
              stock?: number | null;
              title: string;
              sku: string;
              note: 'a' | 'b';
              options: string[];
            };
            TS, $output);

        $warnings = implode("\n", $regenResult->warnings);
        $this->assertStringContainsString('Product.title: ', $warnings);
        $this->assertStringNotContainsString('Product.price: ', $warnings);
    }

    /** #309 */
    public function test_a_pivot_table_name_gives_a_valid_type_name(): void
    {
        foreach (['scratch_as', 'scratch_bs'] as $name) {
            Schema::create($name, fn (Blueprint $table) => $table->id());
        }

        $this->write('Models/B', "class B extends \Illuminate\Database\Eloquent\Model { protected \$table = 'scratch_bs'; }");
        $this->write('Models/A', <<<'PHP'
            use Illuminate\Database\Eloquent\Relations\BelongsToMany;

            class A extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_as';
                public function dotted(): BelongsToMany { return $this->belongsToMany(B::class, 'main.a_b'); }
                public function dashed(): BelongsToMany { return $this->belongsToMany(B::class, 'a-b_link'); }
                public function digit(): BelongsToMany { return $this->belongsToMany(B::class, '2fa_b'); }
            }
            PHP);

        app(Generator::class)->generateFull();

        foreach (['MainABPivot', 'ABLinkPivot', '_2faBPivot'] as $name) {
            $this->assertStringContainsString("export type {$name} = {", $this->generated('models/'.$name));
            $this->assertStringContainsString("import type { {$name} } from './{$name}';", $this->generated('models/A'));
            $this->assertStringContainsString($name, $this->generated('models/index'));
        }
    }

    /** #311: a default that leads back to its own type is `TS2716: Type parameter 'T' has a circular default`. */
    public function test_a_morph_to_that_can_reach_its_own_model_has_no_circular_default(): void
    {
        foreach (['scratch_comments', 'scratch_notes', 'scratch_tasks'] as $name) {
            Schema::create($name, fn (Blueprint $table) => $table->id());
        }

        $this->write('Models/Comment', <<<'PHP'
            class Comment extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_comments';
                public function commentable(): \Illuminate\Database\Eloquent\Relations\MorphTo { return $this->morphTo(); }
                public function author(): \Illuminate\Database\Eloquent\Relations\MorphTo { return $this->morphTo(); }
                public function replies(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Comment::class, 'commentable'); }
            }
            PHP);
        // Two models that are each other's target.
        $this->write('Models/Note', <<<'PHP'
            class Note extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_notes';
                public function subject(): \Illuminate\Database\Eloquent\Relations\MorphTo { return $this->morphTo(); }
                public function tasks(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Task::class, 'origin'); }
                public function comments(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Comment::class, 'commentable'); }
            }
            PHP);
        $this->write('Models/Task', <<<'PHP'
            class Task extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_tasks';
                public function origin(): \Illuminate\Database\Eloquent\Relations\MorphTo { return $this->morphTo(); }
                public function notes(): \Illuminate\Database\Eloquent\Relations\MorphMany { return $this->morphMany(Note::class, 'subject'); }
            }
            PHP);

        app(Generator::class)->generateFull();

        // Note does not lead back to Comment, so it keeps its own default.
        $this->assertStringContainsString(
            'export type Comment<TCommentable extends Comment<any, any> | Note = Comment<any, any> | Note, TAuthor = unknown> = {',
            $this->generated('models/Comment'),
        );
        $this->assertStringNotContainsString("from './Comment'", $this->generated('models/Comment'));
        $this->assertStringContainsString('export type Note<T extends Task<any> = Task<any>> = {', $this->generated('models/Note'));
        $this->assertStringContainsString('export type Task<T extends Note<any> = Note<any>> = {', $this->generated('models/Task'));
    }

    /** #318: an import with a name the file declares is `TS2440`. */
    public function test_an_import_named_as_a_type_of_the_file_is_aliased(): void
    {
        config(['typefinder.requests.extract_nested' => true]);
        Schema::create('scratch_posts', function (Blueprint $table): void {
            $table->id();
            $table->string('kind');
        });
        $this->write('Enums/Status', "enum Status: string { case On = 'on'; }");
        $this->write('Enums/OrderStatus', "enum OrderStatus: string { case Open = 'open'; }");
        $this->write('Enums/Post', "enum Post: string { case Draft = 'draft'; }");
        $this->write('Models/Post', <<<PHP
            class Post extends \Illuminate\Database\Eloquent\Model
            {
                protected \$table = 'scratch_posts';
                protected \$casts = ['kind' => \\{$this->namespace}\\Enums\\Post::class];
            }
            PHP);
        $this->write('Requests/Status', $this->request("'s' => ['required', Rule::enum(\\{$this->namespace}\\Enums\\Status::class)]"));
        $this->write('Requests/Order', $this->request("'status.code' => ['required', Rule::enum(\\{$this->namespace}\\Enums\\OrderStatus::class)]"));
        $this->write('Resources/Post', <<<PHP
            #[\Pentacore\Typefinder\Attributes\TypefinderResource(shape: [
                'post' => '\\{$this->namespace}\\Models\\Post',
                'kind' => '\\{$this->namespace}\\Enums\\Post',
                'parent' => '\\{$this->namespace}\\Resources\\Post | null',
            ])]
            class Post extends \Illuminate\Http\Resources\Json\JsonResource {}
            PHP);
        // Two classes of one name in a file that declares neither.
        $this->write('Resources/PairResource', <<<PHP
            #[\Pentacore\Typefinder\Attributes\TypefinderResource(shape: [
                'model' => '\\{$this->namespace}\\Models\\Post[]',
                'resource' => '\\{$this->namespace}\\Resources\\Post',
            ])]
            class PairResource extends \Illuminate\Http\Resources\Json\JsonResource {}
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringEndsWith("import type { Status as StatusEnum } from '../enums';\n\nexport type Status = {\n  s: StatusEnum;\n};\n", $this->generated('requests/Status'));

        $order = $this->generated('requests/Order');
        $this->assertStringContainsString("import type { OrderStatus as OrderStatusEnum } from '../enums';", $order);
        $this->assertStringContainsString("export type OrderStatus = {\n  code: OrderStatusEnum;\n};", $order);

        $this->assertStringContainsString("import type { Post as PostEnum } from '../enums';", $this->generated('models/Post'));
        $this->assertStringContainsString('  kind: PostEnum;', $this->generated('models/Post'));

        $resource = $this->generated('resources/Post');
        $this->assertStringContainsString("import type { Post as PostEnum } from '../enums';\nimport type { Post as PostModel } from '../models';", $resource);
        $this->assertStringContainsString("  post: PostModel;\n  kind: PostEnum;\n  parent: Post | null;\n", $resource);

        $pair = $this->generated('resources/PairResource');
        $this->assertStringContainsString("import type { Post as PostModel } from '../models';\nimport type { Post as PostResource } from './Post';", $pair);
        $this->assertStringContainsString("  model: PostModel[];\n  resource: PostResource;\n", $pair);
    }

    /** #319: Laravel reads a rule name in any case, and `int` / `bool` as aliases. */
    public function test_rule_names_are_read_as_laravel_reads_them(): void
    {
        $this->write('Requests/Aliases', $this->request(<<<'PHP'
            'a' => ['required', 'int'],
            'b' => 'required|bool',
            'c' => ['Required', 'String', 'Nullable'],
            'd' => 'required | integer',
            'e' => ['required', 'Array:Name,email'],
            'f' => ['required', 'In:X,Y'],
            PHP));

        app(Generator::class)->generateFull();

        $output = $this->generated('requests/Aliases');
        foreach (['  a: number;', '  b: boolean;', '  c: string | null;', '  d: number;', "  f: 'X' | 'Y';"] as $line) {
            $this->assertStringContainsString($line."\n", $output);
        }

        $this->assertStringContainsString('Name', $output);
    }

    /** #331 */
    public function test_the_with_type_of_a_resource_imports_what_it_uses(): void
    {
        $this->write('Enums/State', "enum State: string { case On = 'on'; }");
        $this->write('Resources/BookResource', <<<PHP
            #[\Pentacore\Typefinder\Attributes\TypefinderResource(shape: ['id' => 'number'])]
            class BookResource extends \Illuminate\Http\Resources\Json\JsonResource
            {
                /** @return array{links: list<\\{$this->namespace}\\Enums\\State>} */
                public function with(\$request): array { return ['links' => []]; }
            }
            PHP);

        app(Generator::class)->generateFull();

        $output = $this->generated('resources/BookResource');
        $this->assertStringContainsString("import type { State } from '../enums';", $output);
        $this->assertStringContainsString("export type BookResourceWith = {\n  links: State[];\n};", $output);
    }

    /** #332 */
    public function test_a_conditional_value_includes_its_default(): void
    {
        $this->write('Resources/WhenResource', <<<'PHP'
            class WhenResource extends \Illuminate\Http\Resources\Json\JsonResource
            {
                public function toArray($request): array
                {
                    return [
                        'a' => $this->when($request->x, 'yes', 5),
                        'b' => $this->when($request->x, true, null),
                        'c' => $this->whenLoaded('posts', fn () => 1, default: 'none'),
                        'd' => $this->when($request->x, 'yes', fn () => 'no'),
                        'e' => $this->when($request->x, 'yes', $request->fallback),
                        'f' => $this->when($request->x, 'yes'),
                        'g' => $this->whenNotNull((int) $request->y, 'none'),
                    ];
                }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type WhenResource = {
              a: string | number;
              b: boolean | null;
              c: number | string;
              d: string;
              e: unknown;
              f?: string;
              g: number | string;
            };
            TS, $this->generated('resources/WhenResource'));
    }

    /** #333: a type may name a resource added or ignored since it was extracted. */
    public function test_an_incremental_run_that_adds_a_resource_leaves_the_full_output(): void
    {
        $this->write('Resources/ABookResource', "class ABookResource extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray(\$request): array { return ['w' => new WidgetResource(\$request)]; } }");
        $this->write('Resources/WidgetCollection', 'class WidgetCollection extends \Illuminate\Http\Resources\Json\ResourceCollection {}');
        $this->write('Requests/Attach', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderOverrides(['widget' => 'WidgetResource'])]
            class Attach extends \Illuminate\Foundation\Http\FormRequest { public function rules(): array { return ['widget' => 'required']; } }
            PHP);
        $this->write('Controllers/BookController', <<<'PHP'
            class BookController
            {
                #[\Pentacore\Typefinder\Attributes\TypefinderPage('Book', ['widgets' => 'WidgetResource[]'])]
                public function show(): void {}
            }
            PHP);

        $generator = app(Generator::class);
        $generator->generateFull();
        $this->assertStringContainsString('  w: unknown;', $this->generated('resources/ABookResource'));

        $widget = $this->write('Resources/WidgetResource', "class WidgetResource extends \Illuminate\Http\Resources\Json\JsonResource { public function toArray(\$request): array { return ['id' => 1]; } }");
        $regenResult = $generator->generatePaths([$widget]);
        $incremental = $this->tree();

        $this->assertSame([], $regenResult->failed);
        $this->assertStringContainsString('  w: WidgetResource;', $this->generated('resources/ABookResource'));

        $this->assertInstanceOf(RegenResult::class, $generator->generateFull());
        $this->assertSame($this->tree(), $incremental);
    }

    /** #348: Inertia unpacks a dotted prop into an object. */
    public function test_dotted_inertia_props_are_nested(): void
    {
        $this->write('Http/Middleware/HandleInertiaRequests', <<<'PHP'
            class HandleInertiaRequests extends \Inertia\Middleware
            {
                /** @return array{auth: array{user: string}, 'site.name': string} */
                public function share($request): array
                {
                    return [
                        ...parent::share($request),
                        'auth.user' => fn () => $request->user(),
                        'auth.roles' => fn () => [],
                        'site.name' => 'x',
                        'flash' => null,
                        'flash.message' => null,
                    ];
                }
            }
            PHP);
        $this->write('Controllers/HomeController', <<<'PHP'
            class HomeController
            {
                #[\Pentacore\Typefinder\Attributes\TypefinderPage(
                    'Home',
                    ['title' => 'string', 'stats.posts.total' => 'number', 'stats.users' => 'number', 'meta' => '{ a: string } | null', 'meta.b' => 'number'],
                    optional: ['stats.users'],
                )]
                public function show(): void {}
            }
            PHP);

        app(Generator::class)->generateFull();

        $output = $this->generated('pages');
        $this->assertStringContainsString(<<<'TS'
            export type SharedPageProps = {
              errors: Record<string, string>;
              auth: { user: string; roles: unknown };
              site: { name: string };
              flash: unknown;
            };
            TS, $output);
        $this->assertStringContainsString(
            "  'Home': { title: string; stats: { posts: { total: number }; users?: number }; meta: ({ a: string } | null) & { b: number } };",
            $output,
        );
    }

    /** #349: Echo joins one with `encryptedPrivate('orders.1')`. */
    public function test_an_encrypted_channel_has_a_map_of_its_own(): void
    {
        $this->write('Events/OrderPaid', <<<'PHP'
            class OrderPaid implements \Illuminate\Contracts\Broadcasting\ShouldBroadcast
            {
                public function __construct(public int $orderId) {}
                public function broadcastOn(): \Illuminate\Broadcasting\Channel { return new \Illuminate\Broadcasting\EncryptedPrivateChannel('orders.'.$this->orderId); }
            }
            PHP);
        $this->write('Events/OrderNoted', <<<'PHP'
            #[\Pentacore\Typefinder\Attributes\TypefinderBroadcast(channel: 'notes.{id}', channelType: 'encrypted')]
            class OrderNoted implements \Illuminate\Contracts\Broadcasting\ShouldBroadcast
            {
                public function broadcastOn(): array { return []; }
            }
            PHP);

        app(Generator::class)->generateFull();

        $output = $this->generated('broadcasting');
        $this->assertStringContainsString('export type BroadcastPublicChannels = Record<string, never>;', $output);
        $this->assertStringContainsString('export type BroadcastPrivateChannels = Record<string, never>;', $output);
        $this->assertStringContainsString(<<<'TS'
            export type BroadcastEncryptedPrivateChannels = {
              'notes.{id}': { 'OrderNoted': Record<string, never> };
              'orders.{orderId}': { 'OrderPaid': { orderId: number } };
            };
            TS, $output);
    }

    private function request(string $rules): string
    {
        return "use Illuminate\Validation\Rule;\nclass __CLASS extends \Illuminate\Foundation\Http\FormRequest { public function rules(): array { return [{$rules}]; } }";
    }

    /** Write a class of the scratch app; `__CLASS` stands for its name. */
    private function write(string $path, string $body): string
    {
        $file = $this->root.'/'.$path.'.php';
        File::ensureDirectoryExists(dirname($file));
        File::put($file, sprintf(
            "<?php\n\nnamespace %s\\%s;\n\n%s\n",
            $this->namespace,
            str_replace('/', '\\', dirname($path)),
            str_replace('__CLASS', basename($path), $body),
        ));

        return (string) realpath($file);
    }

    private function generated(string $path): string
    {
        return File::get(sprintf('%s/out/%s.d.ts', $this->root, $path));
    }

    /** @return array<string, string> */
    private function tree(): array
    {
        $tree = [];
        foreach (File::allFiles($this->root.'/out') as $file) {
            $tree[$file->getRelativePathname()] = $file->getContents();
        }

        ksort($tree);

        return $tree;
    }
}
