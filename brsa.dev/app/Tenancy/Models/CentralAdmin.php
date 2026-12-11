<?php

namespace App\Tenancy\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Compte d'administration centrale (landlord), totalement séparé des
 * utilisateurs des tenants : il vit dans la base centrale et utilise le guard
 * `central`.
 */
class CentralAdmin extends Authenticatable
{
    use Notifiable;

    protected $connection = 'central';

    protected $table = 'central_admins';

    protected $fillable = ['name', 'email', 'password', 'mfa_secret', 'role', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'mfa_secret'];

    protected $casts = [
        'is_active' => 'bool',
        'last_login_at' => 'datetime',
    ];
}
