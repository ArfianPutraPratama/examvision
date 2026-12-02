<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table): void {
            $table->string('ai_model_key', 80)->default('vggface-fer2013');
        });

        Schema::table('exam_attempts', function (Blueprint $table): void {
            $table->boolean('face_detected')->default(false);
            $table->unsignedSmallInteger('face_count')->nullable();
            $table->json('bounding_box')->nullable();
            $table->float('face_confidence')->nullable();
            $table->string('emotion_label', 32)->nullable();
            $table->float('emotion_confidence')->nullable();
            $table->string('ai_model_key', 80)->nullable();
            $table->timestamp('ai_captured_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table): void {
            $table->dropColumn([
                'face_detected',
                'face_count',
                'bounding_box',
                'face_confidence',
                'emotion_label',
                'emotion_confidence',
                'ai_model_key',
                'ai_captured_at',
            ]);
        });

        Schema::table('exams', function (Blueprint $table): void {
            $table->dropColumn('ai_model_key');
        });
    }
};
