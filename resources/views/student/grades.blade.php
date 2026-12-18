<x-app-layout title="Nilai saya">
    <x-page-header title="Nilai saya" subtitle="Semua ujian yang sudah Anda kumpulkan, dikelompokkan per mata kuliah." />

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat label="Ujian dikumpulkan" :value="$summary['count']" />
        <x-stat label="Rata-rata nilai" :value="$summary['count'] ? str_replace('.', ',', $summary['average']) : '-'" />
        <x-stat label="Lulus" :value="$summary['passed']" tone="success" />
        <x-stat label="Ditandai pengawasan" :value="$summary['flagged']" :tone="$summary['flagged'] ? 'danger' : 'default'" />
    </div>

    @if ($sessions->isEmpty())
        <div class="card mt-8"><x-empty-state icon="award" title="Belum ada nilai" text="Nilai muncul setelah Anda mengumpulkan ujian pertama." /></div>
    @else
        <div class="mt-8 space-y-6">
            @foreach ($byCourse as $courseName => $list)
                <section class="card overflow-hidden">
                    <div class="card-header"><h2 class="section-title">{{ $courseName }}</h2></div>
                    <div class="overflow-x-auto">
                        <table class="table">
                            <thead><tr><th>Ujian</th><th>Tanggal</th><th class="text-right">Nilai</th><th>Keterangan</th><th class="text-right">Skor pelanggaran</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($list as $s)
                                    <tr>
                                        <td class="font-medium">{{ $s->exam->title }}</td>
                                        <td class="text-muted">{{ $s->ended_at?->translatedFormat('d M Y') }}</td>
                                        <td class="text-right text-base font-semibold tabular-nums {{ $s->isPassed() ? '' : 'text-danger' }}">{{ rtrim(rtrim(number_format($s->percentage_score, 1, ',', ''), '0'), ',') }}</td>
                                        <td>
                                            @if ($s->status === 'flagged')<x-badge tone="danger">Ditinjau dosen</x-badge>
                                            @elseif ($s->isPassed())<x-badge tone="success">Lulus</x-badge>
                                            @else<x-badge tone="warning">Belum lulus</x-badge>@endif
                                        </td>
                                        <td class="text-right tabular-nums text-muted">{{ $s->proctoring_score }}</td>
                                        <td class="text-right"><a href="{{ route('student.exams.result', $s) }}" class="btn btn-sm btn-ghost">Detail</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</x-app-layout>
