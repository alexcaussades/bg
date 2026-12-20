<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pointages', function (Blueprint $table) {
            $table->unsignedSmallInteger('pause_minutes')->default(60)->after('ended_at');
        });
    }

    public function down(): void
    {
        Schema::table('pointages', function (Blueprint $table) {
            $table->dropColumn('pause_minutes');
        });
    }
};
