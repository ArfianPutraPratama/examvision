<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'code', 'academic_year', 'teacher_id', 'is_demo'])]
class SchoolClass extends Model
{
    protected $table = 'classes';

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_members', 'class_id', 'user_id')
            ->withPivot('seat_number')
            ->withTimestamps();
    }

    public function examAssignments(): HasMany
    {
        return $this->hasMany(ExamAssignment::class, 'class_id');
    }

    /**
     * Find an existing class owned by the teacher or create a new one from a manual class name.
     */
    public static function resolveOrCreateForTeacher(User $teacher, string $rawName): self
    {
        $cleanName = trim($rawName);
        $lower = mb_strtolower($cleanName);

        $existing = self::query()
            ->where('teacher_id', $teacher->id)
            ->where(function ($query) use ($lower): void {
                $query->whereRaw('LOWER(name) = ?', [$lower])
                    ->orWhereRaw('LOWER(code) = ?', [$lower]);
            })
            ->first();

        if ($existing) {
            return $existing;
        }

        return self::query()->create([
            'name' => $cleanName,
            'code' => self::generateUniqueCode($cleanName),
            'academic_year' => '2026/2027',
            'teacher_id' => $teacher->id,
            'is_demo' => false,
        ]);
    }

    public static function generateUniqueCode(string $rawName): string
    {
        $baseCode = Str::upper(Str::slug($rawName)) ?: 'KELAS';
        $baseCode = Str::limit($baseCode, 32, '');
        $code = $baseCode;

        while (self::query()->where('code', $code)->exists()) {
            $code = Str::limit($baseCode, 26, '').'-'.Str::upper(Str::random(4));
        }

        return $code;
    }
}
