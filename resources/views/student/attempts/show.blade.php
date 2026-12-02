<x-layouts::student :title="'Ujian — ' . $attempt->exam->title">
    <livewire:student.exam-runner :attempt="$attempt" />
</x-layouts::student>
