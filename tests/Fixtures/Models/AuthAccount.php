<?php

declare(strict_types=1);

namespace Tests\Fixtures\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** The app's user model, extending the base class a vendor relation names (#264). */
class AuthAccount extends Authenticatable
{
    protected $table = 'users';
}
