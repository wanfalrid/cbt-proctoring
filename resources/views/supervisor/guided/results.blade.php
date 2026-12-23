@php
    $pct = fn ($v) => $v === null ? '-' : number_format($v * 100, 1, ',', '').'%';
    $steps = \App\Support\GuidedTest::STEPS;
    $types = \App\Support\GuidedTest::TYPES;
    $m = $summary['matrix'];
@endphp
<x-app-layout :title="'Hasil: '.$exam->title">
    <x-page-header :title="$exam->title" subtitle="Aba-aba yang diberikan dibandingkan otomatis dengan kejadian yang dicatat sistem." :back="route('supervisor.exams.show', $exam)" back-label="Detail ujian">
        <x-slot:eyebrow>Hasil uji terpandu</x-slot:eyebrow>
        @if ($sessions->isNotEmpty())
            <a href="{{ route('supervisor.guided.export', $exam) }}" class="btn btn-secondary"><x-icon name="download" :size="16" /> Unduh CSV</a>
        @endif
    </x-page-header>

    <section class="card mb-8">
        <div class="card-header">
            <h2 class="section-title">Link peserta</h2>
            <form method="POST" action="{{ route('supervisor.guided.link', $exam) }}">@csrf @method('PATCH')
                <button class="btn btn-sm btn-ghost">{{ $exam->is_active ? 'Tutup link' : 'Buka link' }}</button>
            </form>
        </div>
        <div class="card-body space-y-4 text-sm">
            @if ($exam->isAvailable())
                <p class="text-muted">Peserta membukanya di laptop masing-masing, tanpa login. Kode P01, P02, dan seterusnya dibuat otomatis.</p>
                @foreach (['Untuk peserta' => route('guided.show', $exam->guided_token), 'Untuk uji coba, tidak dihitung' => route('guided.show', [$exam->guided_token, 'coba' => 1])] as $label => $url)
                    <div>
                        <label class="label" for="link-{{ $loop->index }}">{{ $label }}</label>
                        <div class="flex gap-2">
                            <input id="link-{{ $loop->index }}" class="input" readonly value="{{ $url }}" onclick="this.select()">
                            <button type="button" class="btn btn-secondary shrink-0" onclick="navigator.clipboard?.writeText(this.previousElementSibling.value); this.previousElementSibling.select(); this.textContent = 'Tersalin'">Salin</button>
                        </div>
                    </div>
                @endforeach
            @else
                <p class="text-muted">Link sedang ditutup, jadi peserta baru tidak bisa mulai. Hasil yang sudah ada tidak berubah.</p>
            @endif
        </div>
    </section>

    @if ($sessions->isEmpty())
        <div class="card"><x-empty-state icon="users" title="Belum ada peserta" text="Bagikan link di atas. Hasil muncul di sini setelah peserta selesai." /></div>
    @else
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
            <x-stat label="Peserta dihitung" :value="$counted->count()" :hint="'dari '.$sessions->count().' sesi'" />
            <x-stat label="Akurasi" :value="$pct($summary['accuracy'])" :hint="($m['TP'] + $m['TN']).' dari '.$summary['steps'].' langkah benar'" tone="accent" />
            <x-stat label="Precision" :value="$pct($summary['all']['precision'])" />
            <x-stat label="Recall" :value="$pct($summary['all']['recall'])" />
            <x-stat label="F1-score" :value="$pct($summary['all']['f1'])" />
        </div>

        <div class="mt-8 space-y-6">
            <section class="card overflow-hidden">
                <div class="card-header"><h2 class="section-title">Hasil per jenis kejadian</h2></div>
                <div class="overflow-x-auto">
                    <table class="table tabular-nums">
                        <thead><tr><th>Jenis</th><th class="text-right">Terdeteksi (TP)</th><th class="text-right">Terlewat (FN)</th><th class="text-right">Alarm keliru (FP)</th><th class="text-right">Precision</th><th class="text-right">Recall</th><th class="text-right">F1</th></tr></thead>
                        <tbody>
                            @foreach ($summary['types'] + ['all' => $summary['all']] as $type => $r)
                                <tr @class(['font-semibold' => $type === 'all'])>
                                    <td>{{ $types[$type] ?? 'Semua jenis' }}</td>
                                    <td class="text-right">{{ $r['tp'] }}</td><td class="text-right">{{ $r['fn'] }}</td><td class="text-right">{{ $r['fp'] }}</td>
                                    <td class="text-right">{{ $pct($r['precision']) }}</td><td class="text-right">{{ $pct($r['recall']) }}</td><td class="text-right">{{ $pct($r['f1']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-line px-5 py-3 text-[13px] text-muted">Alarm keliru mencakup alarm pada langkah normal, alarm jenis lain, dan alarm di sela langkah.</p>
            </section>

            <div class="grid items-start gap-6 lg:grid-cols-2">
                <section class="card overflow-hidden">
                    <div class="card-header"><h2 class="section-title">Confusion matrix per langkah</h2></div>
                    <table class="table tabular-nums">
                        <thead><tr><th></th><th class="text-right">Sistem mencatat</th><th class="text-right">Tidak mencatat</th></tr></thead>
                        <tbody>
                            <tr><td>Ada gerakan sasaran</td><td class="text-right font-semibold text-success">{{ $m['TP'] }}</td><td class="text-right font-semibold text-danger">{{ $m['FN'] }}</td></tr>
                            <tr><td>Tidak ada</td><td class="text-right font-semibold text-danger">{{ $m['FP'] }}</td><td class="text-right font-semibold text-success">{{ $m['TN'] }}</td></tr>
                        </tbody>
                    </table>
                </section>
                @if ($summary['groups'])
                    <section class="card overflow-hidden">
                        <div class="card-header"><h2 class="section-title">Akurasi menurut kondisi</h2></div>
                        <table class="table tabular-nums">
                            <tbody>
                                @foreach ($summary['groups'] as $factor => $values)
                                    @foreach ($values as $value => $g)
                                        <tr><td class="text-muted">{{ $factor }}</td><td>{{ $value }}</td><td class="text-right font-medium">{{ $pct($g['correct'] / $g['total']) }}</td><td class="text-right text-[13px] text-faint">{{ $g['correct'] }}/{{ $g['total'] }}</td></tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </section>
                @endif
            </div>
        </div>

        <section class="card mt-8 overflow-hidden">
            <div class="card-header">
                <h2 class="section-title">Peserta</h2>
                <span class="text-[13px] text-muted">Hijau: benar. Merah: salah. Abu-abu: tidak dihitung.</span>
            </div>
            <div class="overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Kondisi</th><th>Langkah 1 sampai {{ count($steps) }}</th><th class="text-right">Skor</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($sessions as $s)
                            @php $info = $s->test_info ?? []; $eval = $evaluations[$s->id]; $isCounted = $counted->contains('id', $s->id); @endphp
                            <tr>
                                <td class="whitespace-nowrap"><div class="font-medium">{{ $info['code'] ?? '-' }}</div><div class="text-[13px] text-muted">{{ $s->participant?->name }}</div></td>
                                <td class="text-[13px] whitespace-nowrap text-muted">{{ ! empty($info['glasses']) ? 'Kacamata' : 'Tanpa kacamata' }}, {{ $info['lighting'] ?? '-' }}, {{ strtolower(strtok(\App\Support\GuidedTest::distance($info), ',')) }}</td>
                                <td>
                                    <div class="flex gap-1">
                                        @foreach (array_values($steps) as $n => $def)
                                            @php $row = $eval['steps'][array_keys($steps)[$n]] ?? null; $ok = $row && in_array($row['outcome'], ['TP', 'TN']); @endphp
                                            <span title="{{ $n + 1 }}. {{ $def['label'] }}: {{ ! $row ? 'belum dijalankan' : (! $row['step']->is_valid ? 'tidak dihitung' : ($ok ? 'benar' : 'salah')) }}"
                                                @class(['flex size-6 items-center justify-center rounded text-[12px] font-semibold tabular-nums',
                                                    'bg-paper text-faint ring-1 ring-line' => ! $row || ! $row['step']->is_valid,
                                                    'bg-success-soft text-success' => $row && $row['step']->is_valid && $ok,
                                                    'bg-danger text-white' => $row && $row['step']->is_valid && ! $ok])>{{ $n + 1 }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="text-right tabular-nums">{{ $s->proctoring_score }}</td>
                                <td>
                                    @if ($isCounted)<x-badge tone="success">Dihitung</x-badge>
                                    @elseif ($s->isInProgress())<x-badge tone="accent">Berjalan</x-badge>
                                    @elseif (! empty($info['excluded']))<x-badge>Dikecualikan</x-badge>
                                    @else<x-badge tone="warning">Tidak lengkap</x-badge>@endif
                                </td>
                                <td class="text-right"><a href="{{ route('supervisor.guided.session', $s) }}" class="btn btn-sm btn-ghost">Rincian</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-[13px] text-muted">
                <span>Nama dan email hanya terlihat di sini. Hasil dan CSV memakai kode saja.</span>
                <x-confirm-delete :action="route('supervisor.guided.identities.destroy', $exam)" message="Hapus nama dan email semua peserta? Hasil uji tetap ada, tetapi nama tidak bisa dikembalikan." label="Hapus semua nama dan email" />
            </div>
        </section>
    @endif
</x-app-layout>
