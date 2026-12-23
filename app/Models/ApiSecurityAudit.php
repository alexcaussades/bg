<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiSecurityAudit extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'bot_api_client_id',
        'key_id',
        'event',
        'severity',
        'ip_address',
        'http_method',
        'request_path',
        'status_code',
        'details',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
