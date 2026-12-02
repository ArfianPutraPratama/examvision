<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['teacher_id', 'seat_number'])]
class TeacherSeat extends Model
{
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public static function normalizeSeatNumber(string $rawSeat): string
    {
        $clean = trim((string) preg_replace('/^(?:no\.?\s*kursi|kursi|seat)\s*:\s*/i', '', trim($rawSeat)));

        return strtoupper((string) preg_replace('/\s+/', '-', $clean));
    }
}
