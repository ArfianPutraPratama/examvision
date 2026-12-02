<?php

namespace App\Livewire\Teacher;

use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\QuestionOption;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ExamQuestionsManager extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $examId;

    public string $prompt = '';

    public int $points = 10;

    public string $optionA = '';

    public string $optionB = '';

    public string $optionC = '';

    public string $optionD = '';

    public string $correctLabel = 'A';

    public ?string $statusMessage = null;

    public function mount(Exam $exam): void
    {
        $this->authorize('update', $exam);
        $this->examId = $exam->id;
    }

    public function addQuestion(): void
    {
        $exam = $this->loadExam();
        $this->authorize('update', $exam);

        $validated = $this->validate([
            'prompt' => ['required', 'string', 'min:5', 'max:2000'],
            'points' => ['required', 'integer', 'min:1', 'max:100'],
            'optionA' => ['required', 'string', 'max:500'],
            'optionB' => ['required', 'string', 'max:500'],
            'optionC' => ['required', 'string', 'max:500'],
            'optionD' => ['required', 'string', 'max:500'],
            'correctLabel' => ['required', 'in:A,B,C,D'],
        ], [
            'prompt.required' => 'Teks pertanyaan wajib diisi.',
            'optionA.required' => 'Pilihan A wajib diisi.',
            'optionB.required' => 'Pilihan B wajib diisi.',
            'optionC.required' => 'Pilihan C wajib diisi.',
            'optionD.required' => 'Pilihan D wajib diisi.',
        ]);

        DB::transaction(function () use ($exam, $validated): void {
            $nextOrder = ((int) $exam->questions()->max('sort_order')) + 1;

            $question = ExamQuestion::query()->create([
                'exam_id' => $exam->id,
                'sort_order' => $nextOrder,
                'type' => ExamQuestion::TYPE_MULTIPLE_CHOICE,
                'prompt' => $validated['prompt'],
                'points' => (int) $validated['points'],
            ]);

            $options = [
                'A' => $validated['optionA'],
                'B' => $validated['optionB'],
                'C' => $validated['optionC'],
                'D' => $validated['optionD'],
            ];

            $sort = 1;
            foreach ($options as $label => $text) {
                QuestionOption::query()->create([
                    'exam_question_id' => $question->id,
                    'label' => $label,
                    'option_text' => $text,
                    'is_correct' => $validated['correctLabel'] === $label,
                    'sort_order' => $sort++,
                ]);
            }
        });

        $this->reset(['prompt', 'optionA', 'optionB', 'optionC', 'optionD']);
        $this->points = 10;
        $this->correctLabel = 'A';
        $this->statusMessage = 'Soal pilihan ganda baru berhasil ditambahkan.';
    }

    public function deleteQuestion(int $questionId): void
    {
        $exam = $this->loadExam();
        $this->authorize('update', $exam);

        DB::transaction(function () use ($exam, $questionId): void {
            ExamQuestion::query()
                ->where('id', $questionId)
                ->where('exam_id', $exam->id)
                ->delete();

            // Re-sequence sort_order cleanly without unique index collision
            $remaining = $exam->questions()->orderBy('sort_order')->get();
            foreach ($remaining as $idx => $item) {
                $item->update(['sort_order' => 10000 + $idx + 1]);
            }
            foreach ($remaining as $idx => $item) {
                $item->update(['sort_order' => $idx + 1]);
            }
        });

        $this->statusMessage = 'Soal berhasil dihapus dan nomor soal telah dirapikan.';
    }

    public function render(): View
    {
        $exam = $this->loadExam();
        $questions = $exam->questions()->with('options')->orderBy('sort_order')->get();

        return view('livewire.teacher.exam-questions-manager', [
            'exam' => $exam,
            'questions' => $questions,
        ]);
    }

    private function loadExam(): Exam
    {
        return Exam::query()->findOrFail($this->examId);
    }
}
