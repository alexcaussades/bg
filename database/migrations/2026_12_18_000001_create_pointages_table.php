<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pointages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->dateTime('started_at')->nullable();
            $table->dateTime('break_started_at')->nullable();
            $table->dateTime('break_ended_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->time('planned_end_time')->default('16:00:00');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pointages');
    }
};
