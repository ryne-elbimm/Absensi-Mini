<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->restrictOnDelete();
            $table->unsignedBigInteger('work_schedule_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status', 20)->default('pending')->index('task_assignments_status_idx');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['task_id', 'work_schedule_id'], 'task_assignments_task_schedule_unique');
            $table->index('work_schedule_id');
            $table->index('user_id');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();

            $table->foreign(['work_schedule_id', 'user_id'], 'task_assignments_schedule_user_fk')
                ->references(['id', 'user_id'])
                ->on('work_schedules')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_assignments');
    }
};
