<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('created_by_teacher_id')
                ->nullable()
                ->after('role')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('student_pin_encrypted')->nullable()->after('password');
        });

        // Isi PIN terenkripsi untuk siswa DEMO bawaan agar bisa langsung dicek guru
        DB::table('users')
            ->where('role', 'student')
            ->where('is_demo', true)
            ->whereNull('student_pin_encrypted')
            ->update([
                'student_pin_encrypted' => Crypt::encryptString('demo1234'),
            ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_teacher_id');
            $table->dropColumn('student_pin_encrypted');
        });
    }
};
