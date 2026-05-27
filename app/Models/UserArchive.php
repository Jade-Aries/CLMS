<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserArchive extends Model
{
    protected $table = 'users_archive';

    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'username',
        'role',
        'status',
        'email',
        'email_verified_at',
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'remember_token',
        'archived_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'archived_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
