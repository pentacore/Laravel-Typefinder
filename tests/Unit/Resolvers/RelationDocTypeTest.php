<?php

declare(strict_types=1);

namespace Tests\Unit\Resolvers;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pentacore\Typefinder\Resolvers\RelationDocType;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\Fixtures\Models\RelationDocs;
use Tests\TestCase;

/** The relation a method's `@return` tag declares (#264). */
final class RelationDocTypeTest extends TestCase
{
    public function test_an_imported_name_resolves_in_the_declaring_file(): void
    {
        $this->assertSame(['relation' => BelongsTo::class, 'related' => User::class], $this->read('imported'));
    }

    public function test_a_qualified_phpstan_return_tag_is_read(): void
    {
        $this->assertSame(['relation' => HasMany::class, 'related' => Tag::class], $this->read('qualified'));
    }

    #[DataProvider('declined')]
    public function test_a_doc_that_does_not_name_a_relation_and_model_is_declined(string $method): void
    {
        $this->assertNull($this->read($method));
    }

    /** @return iterable<string, array{string}> */
    public static function declined(): iterable
    {
        yield 'no doc' => ['undocumented'];
        yield 'no generic types' => ['notGeneric'];
        yield 'morphTo needs the morph map' => ['subject'];
        yield 'a pivot relation needs the relation' => ['pivot'];
        yield 'the related class is not a model' => ['notAModel'];
        yield 'not a relation' => ['notARelation'];
    }

    /** @return ?array{relation: class-string, related: class-string} */
    private function read(string $method): ?array
    {
        return new RelationDocType()->read(new ReflectionMethod(RelationDocs::class, $method));
    }
}
