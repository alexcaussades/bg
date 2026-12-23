<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_nonces', function (Blueprint $table) {
            $table->id();

            $table->string('key_id', 100);

            $table->string('nonce', 128);

            $table->timestamp('expires_at');

            $table->timestamp('created_at')->useCurrent();

            $table->foreign('key_id')
                ->references('key_id')
                ->on('bot_api_keys')
                ->cascadeOnDelete();

            // Empêche deux utilisations du même nonce
            $table->unique(['key_id', 'nonce']);

            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_nonces');
    }
};
