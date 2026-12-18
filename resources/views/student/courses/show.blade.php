<x-app-layout :title="$course->name">
    <x-page-header :title="$course->name" :subtitle="$course->description" :back="route('student.courses.index')" back-label="Mata kuliah">
        <x-slot:eyebrow>{{ $course->code }}, {{ $course->lecturer?->name ?? 'Dosen belum ditetapkan' }}</x-slot:eyebrow>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
        <section class="card self-start">
            <div class="card-header"><h2 class="section-title">Materi <span class="font-normal text-faint tabular-nums">{{ $course->materials->count() }}</span></h2></div>
            @if ($course->materials->isEmpty())
                <x-empty-state icon="file" title="Belum ada materi" text="Dosen belum mengunggah materi untuk mata kuliah ini." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($course->materials as $m)
                        <li class="flex gap-4 px-5 py-4">
                            <div class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-md bg-accent-soft text-accent">
                                <x-icon :name="$m->file_path ? 'file' : ($m->link_url ? 'link' : 'book')" :size="18" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="font-medium">{{ $m->title }}</div>
                                @if ($m->description)<p class="mt-0.5 text-sm text-muted">{{ $m->description }}</p>@endif
                                <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px]">
                                    @if ($m->file_path)
                                        <a href="{{ route('materials.download', $m) }}" class="link inline-flex items-center gap-1"><x-icon name="download" :size="14" /> Unduh {{ strtoupper($m->file_extension) }}</a>
                                        <span class="text-faint">{{ $m->readable_size }}</span>
                                    @endif
                                    @if ($m->link_url)
                                        <a href="{{ $m->link_url }}" target="_blank" rel="noopener" class="link inline-flex items-center gap-1"><x-icon name="link" :size="14" /> Buka tautan</a>
                                    @endif
                                    <span class="text-faint">{{ $m->created_at->translatedFormat('d M Y') }}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card self-start">
            <div class="card-header"><h2 class="section-title">Ujian</h2></div>
            @if ($exams->isEmpty())
                <x-empty-state icon="clipboard" title="Belum ada ujian" text="Ujian dari dosen akan muncul di sini." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($exams as $exam)
                        @include('student._exam-row', ['status' => $sessions[$exam->id]->status ?? null, 'sessionId' => $sessions[$exam->id]->id ?? null])
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-app-layout>
