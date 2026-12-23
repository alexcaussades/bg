<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_security_audits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('bot_api_client_id')
                ->nullable()
                ->constrained('bot_api_clients')
                ->nullOnDelete();

            $table->string('key_id', 100)->nullable();

            $table->string('event', 100);

            $table->string('severity', 20)->default('info');

            $table->string('ip_address', 45)->nullable();

            $table->string('http_method', 10)->nullable();

            $table->string('request_path')->nullable();

            $table->unsignedSmallInteger('status_code')->nullable();

            $table->json('details')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['event', 'created_at']);
            $table->index(['severity', 'created_at']);
            $table->index('key_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_security_audits');
    }
};
