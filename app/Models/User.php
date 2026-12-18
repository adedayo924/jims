<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = ['store_id', 'name', 'email', 'password', 'role', 'is_active', 'two_factor_secret', 'two_factor_enabled', 'two_factor_recovery_codes', 'last_login_at', 'password_changed_at'];
}

