<?php

namespace Database\Seeders;

use App\Models\AttemptAnswer;
use App\Models\ClassMember;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamAttempt;
use App\Models\ExamEvent;
use App\Models\ExamQuestion;
use App\Models\QuestionOption;
use App\Models\SchoolClass;
use App\Models\TeacherSeat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoExamSeeder extends Seeder
{
    /**
     * Seed explicitly labeled DEMO teachers, students, classes, and exams.
     */
    public function run(): void
    {
        $teacher = User::query()->updateOrCreate(
            ['email' => 'guru@demo.examvision.local'],
            [
                'name' => 'Ibu Ratna Dewi, S.Pd. (DEMO)',
                'identity_number' => 'GURU-DEMO-01',
                'role' => User::ROLE_TEACHER,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_demo' => true,
            ]
        );

        $secondTeacher = User::query()->updateOrCreate(
            ['email' => 'guru2@demo.examvision.local'],
            [
                'name' => 'Pak Hendra Wijaya, M.Pd. (DEMO)',
                'identity_number' => 'GURU-DEMO-02',
                'role' => User::ROLE_TEACHER,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_demo' => true,
            ]
        );

        $schoolClass = SchoolClass::query()->updateOrCreate(
            ['code' => 'XII-IPA-1-DEMO'],
            [
                'name' => 'XII IPA 1 (DEMO)',
                'academic_year' => '2026/2027',
                'teacher_id' => $teacher->id,
                'is_demo' => true,
            ]
        );

        $studentNames = [
            '2026001' => 'Andi Pratama (DEMO)',
            '2026002' => 'Budi Santoso (DEMO)',
            '2026003' => 'Citra Lestari (DEMO)',
            '2026004' => 'Dimas Saputra (DEMO)',
            '2026005' => 'Eka Putri (DEMO)',
            '2026006' => 'Fajar Nugroho (DEMO)',
            '2026007' => 'Gita Maharani (DEMO)',
            '2026008' => 'Hendra Kusuma (DEMO)',
            '2026009' => 'Intan Permata (DEMO)',
            '2026010' => 'Joko Prabowo (DEMO)',
        ];

        $students = [];
        $seat = 1;
        foreach ($studentNames as $nis => $name) {
            $student = User::query()->updateOrCreate(
                ['identity_number' => $nis],
                [
                    'name' => $name,
                    'email' => $nis.'@demo.examvision.local',
                    'role' => User::ROLE_STUDENT,
                    'created_by_teacher_id' => $teacher->id,
                    'password' => Hash::make('demo1234'),
                    'student_pin_encrypted' => 'demo1234',
                    'email_verified_at' => now(),
                    'is_demo' => true,
                ]
            );

            $seatLabel = sprintf('PC-%02d', $seat);

            TeacherSeat::query()->updateOrCreate([
                'teacher_id' => $teacher->id,
                'seat_number' => $seatLabel,
            ]);

            ClassMember::query()->updateOrCreate(
                [
                    'class_id' => $schoolClass->id,
                    'user_id' => $student->id,
                ],
                [
                    'seat_number' => $seatLabel,
                ]
            );

            $students[$nis] = $student;
            $seat++;
        }

        $exam = Exam::query()->updateOrCreate(
            ['code' => 'DEMO-MAT-10'],
            [
                'teacher_id' => $teacher->id,
                'title' => 'Simulasi Ujian Matematika Wajib — Kelas XII (DEMO)',
                'subject' => 'Matematika Wajib',
                'instructions' => "1. Bacalah setiap soal pilihan ganda dengan teliti sebelum memilih jawaban.\n"
                    ."2. Jawaban Anda tersimpan otomatis ke server setiap kali memilih opsi.\n"
                    ."3. Kamera dan berbagi layar pada tahap DEMO ini menggunakan placeholder (LiveKit akan diaktifkan di Tahap 3).\n"
                    .'4. Klik "Kumpulkan Ujian" jika sudah selesai atau tunggu hingga timer berakhir.',
                'duration_minutes' => 45,
                'starts_at' => now()->subMinutes(15),
                'ends_at' => now()->addHours(4),
                'status' => Exam::STATUS_PUBLISHED,
                'allow_teacher_answer_key' => false,
                'show_score_after_submit' => false,
                'is_demo' => true,
            ]
        );

        ExamAssignment::query()->updateOrCreate(
            [
                'exam_id' => $exam->id,
                'class_id' => $schoolClass->id,
                'user_id' => null,
            ],
            [
                'assigned_at' => now(),
            ]
        );

        $questionsData = [
            [
                'prompt' => 'Jika f(x) = 3x + 5 dan g(x) = x - 2, maka nilai dari (f o g)(4) adalah ...',
                'options' => [
                    ['A', '9', false],
                    ['B', '11', true],
                    ['C', '15', false],
                    ['D', '17', false],
                ],
            ],
            [
                'prompt' => 'Turunan pertama dari fungsi f(x) = 2x^3 - 5x^2 + 4x - 7 adalah ...',
                'options' => [
                    ['A', '6x^2 - 10x + 4', true],
                    ['B', '6x^2 - 5x + 4', false],
                    ['C', '2x^2 - 10x + 4', false],
                    ['D', '6x^2 - 10x - 7', false],
                ],
            ],
            [
                'prompt' => 'Diketahui barisan aritmetika dengan suku pertama U1 = 4 dan beda b = 3. Suku ke-10 barisan tersebut adalah ...',
                'options' => [
                    ['A', '28', false],
                    ['B', '30', false],
                    ['C', '31', true],
                    ['D', '34', false],
                ],
            ],
            [
                'prompt' => 'Nilai dari lim (x -> 2) (x^2 - 4) / (x - 2) adalah ...',
                'options' => [
                    ['A', '0', false],
                    ['B', '2', false],
                    ['C', '4', true],
                    ['D', '8', false],
                ],
            ],
            [
                'prompt' => 'Sebuah dadu bersisi enam dilempar satu kali. Peluang munculnya mata dadu bilangan prima adalah ...',
                'options' => [
                    ['A', '1/6', false],
                    ['B', '1/3', false],
                    ['C', '1/2', true],
                    ['D', '2/3', false],
                ],
            ],
            [
                'prompt' => 'Jika log_2(x) = 5, maka nilai x yang memenuhi persamaan tersebut adalah ...',
                'options' => [
                    ['A', '10', false],
                    ['B', '25', false],
                    ['C', '32', true],
                    ['D', '64', false],
                ],
            ],
            [
                'prompt' => 'Diketahui vektor a = (3, -4). Panjang (besar) vektor a adalah ...',
                'options' => [
                    ['A', '5', true],
                    ['B', '7', false],
                    ['C', '12', false],
                    ['D', '25', false],
                ],
            ],
            [
                'prompt' => 'Persamaan garis yang melalui titik (0, 3) dengan gradien m = 2 adalah ...',
                'options' => [
                    ['A', 'y = 2x - 3', false],
                    ['B', 'y = 2x + 3', true],
                    ['C', 'y = 3x + 2', false],
                    ['D', 'y = -2x + 3', false],
                ],
            ],
            [
                'prompt' => 'Nilai rata-rata dari data: 6, 8, 7, 9, 10 adalah ...',
                'options' => [
                    ['A', '7,5', false],
                    ['B', '8,0', true],
                    ['C', '8,5', false],
                    ['D', '9,0', false],
                ],
            ],
            [
                'prompt' => 'Integral tak tentu dari ∫ (4x + 3) dx adalah ...',
                'options' => [
                    ['A', '4x^2 + 3x + C', false],
                    ['B', '2x^2 + 3x + C', true],
                    ['C', '2x^2 + 3 + C', false],
                    ['D', '4x + 3 + C', false],
                ],
            ],
        ];

        $seededQuestions = [];
        foreach ($questionsData as $index => $qData) {
            $sortOrder = $index + 1;
            $question = ExamQuestion::query()->updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'sort_order' => $sortOrder,
                ],
                [
                    'type' => ExamQuestion::TYPE_MULTIPLE_CHOICE,
                    'prompt' => $qData['prompt'],
                    'points' => 10,
                ]
            );

            foreach ($qData['options'] as $optIndex => [$label, $text, $isCorrect]) {
                QuestionOption::query()->updateOrCreate(
                    [
                        'exam_question_id' => $question->id,
                        'label' => $label,
                    ],
                    [
                        'option_text' => $text,
                        'is_correct' => $isCorrect,
                        'sort_order' => $optIndex + 1,
                    ]
                );
            }

            $seededQuestions[$sortOrder] = $question->load('options');
        }

        $this->seedSampleAttempts($exam, $students, $seededQuestions);

        $draftExam = Exam::query()->updateOrCreate(
            ['code' => 'DEMO-INF-05'],
            [
                'teacher_id' => $teacher->id,
                'title' => 'Latihan Informatika & Logika Pemrograman (DEMO DRAFT)',
                'subject' => 'Informatika',
                'instructions' => 'Draft simulasi ujian pilihan ganda untuk pengujian manajemen soal guru (DEMO).',
                'duration_minutes' => 30,
                'status' => Exam::STATUS_DRAFT,
                'allow_teacher_answer_key' => false,
                'show_score_after_submit' => true,
                'is_demo' => true,
            ]
        );

        ExamAssignment::query()->updateOrCreate(
            [
                'exam_id' => $draftExam->id,
                'class_id' => $schoolClass->id,
                'user_id' => null,
            ],
            [
                'assigned_at' => now(),
            ]
        );

        $draftQuestions = [
            [
                'prompt' => 'Struktur data yang bekerja menggunakan prinsip LIFO (Last In, First Out) adalah ...',
                'options' => [
                    ['A', 'Queue', false],
                    ['B', 'Stack', true],
                    ['C', 'Linked List', false],
                    ['D', 'Hash Table', false],
                ],
            ],
            [
                'prompt' => 'Port standar yang digunakan oleh protokol HTTPS adalah ...',
                'options' => [
                    ['A', '80', false],
                    ['B', '443', true],
                    ['C', '3306', false],
                    ['D', '8080', false],
                ],
            ],
            [
                'prompt' => 'Di MySQL, pengkodean karakter yang direkomendasikan agar mendukung penuh Unicode dan emoji adalah ...',
                'options' => [
                    ['A', 'latin1', false],
                    ['B', 'ascii', false],
                    ['C', 'utf8mb4', true],
                    ['D', 'cp1252', false],
                ],
            ],
        ];

        foreach ($draftQuestions as $index => $qData) {
            $question = ExamQuestion::query()->updateOrCreate(
                [
                    'exam_id' => $draftExam->id,
                    'sort_order' => $index + 1,
                ],
                [
                    'type' => ExamQuestion::TYPE_MULTIPLE_CHOICE,
                    'prompt' => $qData['prompt'],
                    'points' => 10,
                ]
            );

            foreach ($qData['options'] as $optIndex => [$label, $text, $isCorrect]) {
                QuestionOption::query()->updateOrCreate(
                    [
                        'exam_question_id' => $question->id,
                        'label' => $label,
                    ],
                    [
                        'option_text' => $text,
                        'is_correct' => $isCorrect,
                        'sort_order' => $optIndex + 1,
                    ]
                );
            }
        }

        // Secondary teacher class/exam to verify isolation policy in demos & tests
        $otherClass = SchoolClass::query()->updateOrCreate(
            ['code' => 'XII-IPS-1-DEMO'],
            [
                'name' => 'XII IPS 1 (DEMO)',
                'academic_year' => '2026/2027',
                'teacher_id' => $secondTeacher->id,
                'is_demo' => true,
            ]
        );

        Exam::query()->updateOrCreate(
            ['code' => 'DEMO-EKO-01'],
            [
                'teacher_id' => $secondTeacher->id,
                'title' => 'Simulasi Ekonomi Terpadu (DEMO Guru Lain)',
                'subject' => 'Ekonomi',
                'instructions' => 'Ujian demo milik guru kedua untuk pengujian isolasi akses antar guru.',
                'duration_minutes' => 40,
                'status' => Exam::STATUS_DRAFT,
                'is_demo' => true,
            ]
        );
    }

    /**
     * Seed realistic varied DEMO monitoring states for selected students while leaving 2026001/2026002 fresh.
     *
     * @param  array<string, User>  $students
     * @param  array<int, ExamQuestion>  $questions
     */
    private function seedSampleAttempts(Exam $exam, array $students, array $questions): void
    {
        $profiles = [
            '2026003' => [
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'current_question_number' => 4,
                'answered_until' => 3,
                'connection_status' => ExamAttempt::CONNECTION_ONLINE,
                'camera_status' => ExamAttempt::CAMERA_DEMO_PLACEHOLDER,
                'screen_share_status' => ExamAttempt::SCREEN_DEMO_PLACEHOLDER,
                'last_seen_seconds_ago' => 3,
            ],
            '2026004' => [
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'current_question_number' => 7,
                'answered_until' => 6,
                'connection_status' => ExamAttempt::CONNECTION_ONLINE,
                'camera_status' => ExamAttempt::CAMERA_DEMO_PLACEHOLDER,
                'screen_share_status' => ExamAttempt::SCREEN_ACTIVE,
                'last_seen_seconds_ago' => 5,
            ],
            '2026005' => [
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'current_question_number' => 5,
                'answered_until' => 4,
                'connection_status' => ExamAttempt::CONNECTION_RECONNECTING,
                'camera_status' => ExamAttempt::CAMERA_DEMO_PLACEHOLDER,
                'screen_share_status' => ExamAttempt::SCREEN_DEMO_PLACEHOLDER,
                'last_seen_seconds_ago' => 18,
            ],
            '2026006' => [
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'current_question_number' => 2,
                'answered_until' => 1,
                'connection_status' => ExamAttempt::CONNECTION_OFFLINE,
                'camera_status' => ExamAttempt::CAMERA_DEMO_PLACEHOLDER,
                'screen_share_status' => ExamAttempt::SCREEN_INACTIVE,
                'last_seen_seconds_ago' => 95,
            ],
            '2026007' => [
                'status' => ExamAttempt::STATUS_IN_PROGRESS,
                'current_question_number' => 6,
                'answered_until' => 5,
                'connection_status' => ExamAttempt::CONNECTION_ONLINE,
                'camera_status' => ExamAttempt::CAMERA_DENIED,
                'screen_share_status' => ExamAttempt::SCREEN_DEMO_PLACEHOLDER,
                'last_seen_seconds_ago' => 4,
            ],
            '2026008' => [
                'status' => ExamAttempt::STATUS_SUBMITTED,
                'current_question_number' => 10,
                'answered_until' => 10,
                'connection_status' => ExamAttempt::CONNECTION_ONLINE,
                'camera_status' => ExamAttempt::CAMERA_DEMO_PLACEHOLDER,
                'screen_share_status' => ExamAttempt::SCREEN_STOPPED,
                'last_seen_seconds_ago' => 120,
            ],
        ];

        foreach ($profiles as $nis => $profile) {
            $student = $students[$nis] ?? null;
            if (! $student) {
                continue;
            }

            $startedAt = now()->subMinutes(12);
            $expiresAt = $startedAt->copy()->addMinutes($exam->duration_minutes);
            $submittedAt = $profile['status'] === ExamAttempt::STATUS_SUBMITTED ? now()->subMinutes(2) : null;

            $attempt = ExamAttempt::query()->updateOrCreate(
                [
                    'exam_id' => $exam->id,
                    'user_id' => $student->id,
                ],
                [
                    'status' => $profile['status'],
                    'started_at' => $startedAt,
                    'expires_at' => $expiresAt,
                    'submitted_at' => $submittedAt,
                    'current_question_number' => $profile['current_question_number'],
                    'answered_count' => $profile['answered_until'],
                    'connection_status' => $profile['connection_status'],
                    'camera_status' => $profile['camera_status'],
                    'screen_share_status' => $profile['screen_share_status'],
                    'last_seen_at' => now()->subSeconds($profile['last_seen_seconds_ago']),
                    'score' => $profile['status'] === ExamAttempt::STATUS_SUBMITTED ? 80.00 : null,
                    'is_demo' => true,
                ]
            );

            for ($qNum = 1; $qNum <= $profile['answered_until']; $qNum++) {
                $question = $questions[$qNum] ?? null;
                if (! $question) {
                    continue;
                }

                $option = $question->options->first();
                if (! $option) {
                    continue;
                }

                AttemptAnswer::query()->updateOrCreate(
                    [
                        'exam_attempt_id' => $attempt->id,
                        'exam_question_id' => $question->id,
                    ],
                    [
                        'question_option_id' => $option->id,
                        'question_number' => $qNum,
                        'answered_at' => now()->subMinutes(10 - min($qNum, 9)),
                    ]
                );
            }

            if ($attempt->events()->count() === 0) {
                ExamEvent::query()->create([
                    'exam_attempt_id' => $attempt->id,
                    'user_id' => $student->id,
                    'event_type' => 'start',
                    'payload' => ['source' => 'demo_seeder'],
                    'occurred_at' => $startedAt,
                ]);
            }
        }
    }
}
