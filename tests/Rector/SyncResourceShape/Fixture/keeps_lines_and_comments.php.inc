<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

final class RenamedInlineResource extends JsonResource
{
    /** @return array{a: int,} */
    public function toArray($request): array
    {
        return ['c' => 'x'];
    }
}

final class RenamedLinesResource extends JsonResource
{
    /**
     * @return array{
     *     a: int, // old
     *     b: int,
     * }
     */
    public function toArray($request): array
    {
        return ['c' => 'x', 'd' => 'y'];
    }
}

final class RenamedLinesNoCommaResource extends JsonResource
{
    /**
     * @return array{
     *     a: int
     * }
     */
    public function toArray($request): array
    {
        return ['c' => 'x'];
    }
}

final class TrailingCommentsResource extends JsonResource
{
    /**
     * @return array{
     *     id: int, // the id
     *     more: int, // more
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'more' => 2, 'name' => 'x'];
    }
}

final class TrailingCommentsNoCommaResource extends JsonResource
{
    /**
     * @return array{
     *     id: int, // the id
     *     more: int // more
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'more' => 2, 'name' => 'x'];
    }
}

final class RemovesLastResource extends JsonResource
{
    /**
     * @return array{
     *     id: int, // the id
     *     gone: int // gone
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1];
    }
}

final class RemovesFirstResource extends JsonResource
{
    /**
     * @return array{
     *     // about gone
     *     gone: int, // gone
     *     // about id
     *     id: int, // the id
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1];
    }
}

final class RemovesAllResource extends JsonResource
{
    /**
     * @return array{
     *     gone: int,
     * }
     */
    public function toArray($request): array
    {
        return [];
    }
}

final class MixedLinesResource extends JsonResource
{
    /**
     * @return array{id: int, // the id
     *     more: int}
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'more' => 2, 'name' => 'x'];
    }
}
?>
-----
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

final class RenamedInlineResource extends JsonResource
{
    /** @return array{c: string} */
    public function toArray($request): array
    {
        return ['c' => 'x'];
    }
}

final class RenamedLinesResource extends JsonResource
{
    /**
     * @return array{
     *     c: string,
     *     d: string,
     * }
     */
    public function toArray($request): array
    {
        return ['c' => 'x', 'd' => 'y'];
    }
}

final class RenamedLinesNoCommaResource extends JsonResource
{
    /**
     * @return array{
     *     c: string
     * }
     */
    public function toArray($request): array
    {
        return ['c' => 'x'];
    }
}

final class TrailingCommentsResource extends JsonResource
{
    /**
     * @return array{
     *     id: int, // the id
     *     more: int, // more
     *     name: string,
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'more' => 2, 'name' => 'x'];
    }
}

final class TrailingCommentsNoCommaResource extends JsonResource
{
    /**
     * @return array{
     *     id: int, // the id
     *     more: int, // more
     *     name: string
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'more' => 2, 'name' => 'x'];
    }
}

final class RemovesLastResource extends JsonResource
{
    /**
     * @return array{
     *     id: int // the id
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1];
    }
}

final class RemovesFirstResource extends JsonResource
{
    /**
     * @return array{
     *     // about id
     *     id: int, // the id
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1];
    }
}

final class RemovesAllResource extends JsonResource
{
    /**
     * @return array{
     * }
     */
    public function toArray($request): array
    {
        return [];
    }
}

final class MixedLinesResource extends JsonResource
{
    /**
     * @return array{id: int, // the id
     *     more: int,
     *     name: string}
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'more' => 2, 'name' => 'x'];
    }
}
?>
