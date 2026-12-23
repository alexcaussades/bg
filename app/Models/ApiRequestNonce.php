<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiRequestNonce extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'key_id',
        'nonce',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
