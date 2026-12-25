<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

final class OneKeyResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'name' => 'x', 'slug' => 'y'];
    }
}

final class OneKeyLeftResource extends JsonResource
{
    /**
     * @return array{ // shown in the list
     *     id: int,
     *     gone: string
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'name' => 'x'];
    }
}
?>
-----
<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

final class OneKeyResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'name' => 'x', 'slug' => 'y'];
    }
}

final class OneKeyLeftResource extends JsonResource
{
    /**
     * @return array{ // shown in the list
     *     id: int,
     *     name: string
     * }
     */
    public function toArray($request): array
    {
        return ['id' => 1, 'name' => 'x'];
    }
}
?>
