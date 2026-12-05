<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_number', 50)->unique()->after('id');
            $table->string('email', 150)->nullable()->change();
            $table->string('role', 20)->default('member')->after('password');
            $table->string('phone', 30)->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('phone');
            $table->timestamp('archived_at')->nullable()->after('is_active');

            $table->index(['role', 'is_active'], 'users_role_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_active_idx');
            $table->dropUnique(['identity_number']);
            $table->dropColumn(['identity_number', 'role', 'phone', 'is_active', 'archived_at']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
