<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotApiKey extends Model
{
    protected $fillable = [
        'bot_api_client_id',
        'key_id',
        'encrypted_secret',
        'status',
        'activated_at',
        'expires_at',
        'revoked_at',
        'last_used_at',
    ];
    protected $hidden = [
        'encrypted_secret',
    ];
    protected function casts(): array
    {
        return [
            'encrypted_secret' => 'encrypted',
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(BotApiClient::class, 'bot_api_client_id');
    }
}
