<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Pentacore\Typefinder\Attributes\TypefinderOverrides;
use Pentacore\Typefinder\Attributes\TypefinderWriteShape;
use Tests\Fixtures\Casts\AsMappedMoney;
use Tests\Fixtures\Casts\AsMoney;

/**
 * Fillable attributes that are no column of the table (#302).
 *
 * @property string $nickname
 */
#[TypefinderOverrides(['discount' => 'number | null'])]
#[TypefinderWriteShape(serverFilled: ['computed'])]
final class UnstoredFillable extends Model
{
    protected $table = 'tags';

    protected $fillable = [
        'name', 'price', 'amount', 'discount', 'nickname', 'alias', 'legacy', 'computed', 'typo', 'name->first',
    ];

    protected $casts = [
        'price' => AsMappedMoney::class.':price_minor,price_currency',
        'amount' => AsMoney::class.':amount_minor,amount_currency',
        'discount' => AsMoney::class.':discount_minor,discount_currency',
        'legacy' => 'array',
    ];

    protected function nickname(): Attribute
    {
        return Attribute::make(set: static fn (string $value): array => ['name' => $value]);
    }

    public function setAliasAttribute(string $value): void
    {
        $this->attributes['name'] = $value;
    }
}
