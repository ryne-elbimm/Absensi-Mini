<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_request_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained('leave_requests')->cascadeOnDelete();
            $table->foreignId('work_schedule_id')->constrained('work_schedules')->restrictOnDelete();

            $table->unique(['leave_request_id', 'work_schedule_id'], 'leave_req_sched_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_request_schedules');
    }
};
