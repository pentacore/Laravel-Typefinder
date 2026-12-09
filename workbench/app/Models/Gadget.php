<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gadget extends Model
{
    /**
     * Laravel's "nothing is guarded" form, as Passport's models use it (#260).
     *
     * @var array<string>|bool
     */
    protected $guarded = false;
}
