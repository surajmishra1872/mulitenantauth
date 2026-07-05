<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $connection = 'master';

    protected $fillable = [
        'client_code',
        'db_server',
        'db_port',
        'db_name',
        'db_user',
        'db_password',
    ];

    protected $hidden = [
        'db_password',
    ];
}