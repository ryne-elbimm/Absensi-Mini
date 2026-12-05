<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_department', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();

            $table->unique(['task_id', 'department_id'], 'task_department_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_department');
    }
};
