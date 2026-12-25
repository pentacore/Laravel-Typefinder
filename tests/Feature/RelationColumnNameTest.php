<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pentacore\Typefinder\Services\Generator;
use Tests\ScratchAppTestCase;

/** #310: a relation with the key of a column replaces its value when it is loaded. */
final class RelationColumnNameTest extends ScratchAppTestCase
{
    public function test_a_relation_and_a_column_with_the_same_key_are_one_member(): void
    {
        Schema::create('scratch_posts', function (Blueprint $table): void {
            $table->string('category');
            $table->integer('category_id')->nullable();
            $table->string('tags')->nullable();
        });
        $this->write('Models/Category', 'class __CLASS extends \Illuminate\Database\Eloquent\Model { protected $table = "scratch_posts"; protected $guarded = ["*"]; }');
        $this->write('Models/Post', <<<'PHP'
            class Post extends \Illuminate\Database\Eloquent\Model
            {
                protected $table = 'scratch_posts';
                protected $guarded = ['*'];
                protected $appends = ['parent'];
                public function getParentAttribute(): int { return 1; }
                public function category() { return $this->belongsTo(Category::class); }
                public function tags() { return $this->hasMany(Category::class); }
                public function parent() { return $this->belongsTo(Category::class); }
            }
            PHP);

        app(Generator::class)->generateFull();

        $this->assertStringContainsString(<<<'TS'
            export type Post = {
              category: string | Category | null;
              category_id: number | null;
              tags: string | Category[] | null;
              parent: number | Category | null;
            };
            TS, $this->generated('models/Post'));
    }
}
