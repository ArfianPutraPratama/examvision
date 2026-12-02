<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_number', 50)->nullable()->unique()->after('email');
            $table->string('role', 20)->default('student')->index()->after('identity_number');
            $table->boolean('is_demo')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['identity_number']);
            $table->dropIndex(['role']);
            $table->dropColumn(['identity_number', 'role', 'is_demo']);
        });
    }
};
