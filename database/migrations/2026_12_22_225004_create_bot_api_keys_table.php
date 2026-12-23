<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bot_api_keys', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bot_api_client_id')
                ->constrained('bot_api_clients')
                ->cascadeOnDelete();

            $table->string('key_id', 100)->unique();

            // Secret HMAC chiffré avec Laravel Crypt
            $table->text('encrypted_secret');

            $table->string('status', 20)->default('active');

            $table->timestamp('activated_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();

            $table->timestamps();

            $table->index(['bot_api_client_id', 'status']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_api_keys');
    }
};
