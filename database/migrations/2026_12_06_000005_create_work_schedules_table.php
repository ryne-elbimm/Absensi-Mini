<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->date('work_date');
            $table->dateTime('scheduled_start_at');
            $table->dateTime('scheduled_end_at');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'work_date'], 'work_schedules_user_date_unique');
            $table->unique(['id', 'user_id'], 'work_schedules_id_user_unique');
            $table->index(['work_date', 'shift_id'], 'work_schedules_date_shift_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};
