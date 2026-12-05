<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->date('task_date');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['task_date', 'shift_id'], 'tasks_date_shift_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
