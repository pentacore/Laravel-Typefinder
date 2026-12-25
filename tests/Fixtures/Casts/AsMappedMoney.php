<?php

declare(strict_types=1);

namespace Tests\Fixtures\Casts;

use Pentacore\Typefinder\Attributes\TypefinderCast;

#[TypefinderCast('{ minor: number; currency: string }')]
class AsMappedMoney extends AsMoney {}
