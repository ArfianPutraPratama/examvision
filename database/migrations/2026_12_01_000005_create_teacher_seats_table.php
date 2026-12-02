<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->string('seat_number', 20);
            $table->timestamps();

            $table->unique(['teacher_id', 'seat_number']);
        });

        // Salin nomor kursi yang sudah terlanjur dipakai di kelas milik guru
        $existingSeats = DB::table('class_members')
            ->join('classes', 'classes.id', '=', 'class_members.class_id')
            ->whereNotNull('classes.teacher_id')
            ->whereNotNull('class_members.seat_number')
            ->where('class_members.seat_number', '!=', '')
            ->select('classes.teacher_id', 'class_members.seat_number')
            ->distinct()
            ->get();

        $now = now();
        foreach ($existingSeats as $row) {
            DB::table('teacher_seats')->updateOrInsert(
                [
                    'teacher_id' => $row->teacher_id,
                    'seat_number' => strtoupper(trim((string) $row->seat_number)),
                ],
                [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_seats');
    }
};
