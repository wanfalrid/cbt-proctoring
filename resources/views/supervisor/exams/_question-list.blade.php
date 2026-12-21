{{-- Daftar soal; $deletable menampilkan tombol hapus --}}
<ol class="divide-y divide-line">
    @foreach ($exam->questions as $i => $q)
        <li class="flex gap-4 px-5 py-5">
            <div class="w-7 shrink-0 pt-0.5 font-serif text-lg font-semibold text-accent tabular-nums">{{ $i + 1 }}</div>
            <div class="min-w-0 flex-1">
                <p class="font-medium whitespace-pre-line">{{ $q->question_text }}</p>
                <ul class="mt-3 grid gap-1.5 sm:grid-cols-2">
                    @foreach ($q->options as $oi => $opt)
                        <li @class(['flex items-start gap-2 rounded-md px-2.5 py-1.5 text-sm', 'bg-success-soft text-success font-medium' => $oi === $q->correct_option, 'text-muted' => $oi !== $q->correct_option])>
                            <span class="w-4 shrink-0 font-semibold">{{ chr(65 + $oi) }}</span>
                            <span class="min-w-0">{{ $opt }}</span>
                            @if ($oi === $q->correct_option)<x-icon name="check" :size="16" class="ml-auto mt-0.5" /><span class="sr-only">(kunci)</span>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-2">
                <span class="text-[13px] text-muted tabular-nums">{{ $q->points }} poin</span>
                @if ($deletable ?? false)
                    <x-confirm-delete :action="route('supervisor.exams.questions.destroy', [$exam, $q])" message="Hapus soal ini?" label="Hapus soal" icon-only />
                @endif
            </div>
        </li>
    @endforeach
</ol>
