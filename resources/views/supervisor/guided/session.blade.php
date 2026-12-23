@php
    $info = $session->test_info ?? [];
    $types = \App\Support\GuidedTest::TYPES;
    $labels = ['TP' => ['Terdeteksi', 'success'], 'TN' => ['Benar', 'success'], 'FN' => ['Terlewat', 'danger'], 'FP' => ['Alarm keliru', 'danger']];
    $clock = fn (int $ms) => now()->setTimestamp(intdiv($ms, 1000))->format('H:i:s');
@endphp
<x-app-layout :title="'Peserta '.($info['code'] ?? '-')">
    <x-page-header :title="'Peserta '.($info['code'] ?? '-')" :back="route('supervisor.guided.results', $session->exam)" back-label="Hasil uji">
        <x-slot:eyebrow>{{ $session->started_at->translatedFormat('d M Y, H:i') }}, {{ ! empty($info['glasses']) ? 'memakai kacamata' : 'tanpa kacamata' }}, cahaya {{ $info['lighting'] ?? '-' }}, jarak {{ strtolower(\App\Support\GuidedTest::distance($info)) }}</x-slot:eyebrow>
        <a href="{{ route('supervisor.monitor.session', $session) }}" class="btn btn-secondary">Log lengkap</a>
    </x-page-header>

    @if ($session->participant || ! empty($info['laptop']))
        <dl class="card mb-6 grid gap-x-8 gap-y-3 px-5 py-4 text-sm sm:grid-cols-5">
            <div><dt class="text-muted">Nama</dt><dd class="font-medium">{{ $session->participant?->name ?? 'Sudah dihapus' }}</dd></div>
            <div><dt class="text-muted">Email</dt><dd class="font-medium break-all">{{ $session->participant?->email ?? '-' }}</dd></div>
            <div><dt class="text-muted">Laptop</dt><dd class="font-medium">{{ $info['laptop'] ?? '-' }}</dd></div>
            <div><dt class="text-muted">Wajah kedua</dt><dd class="font-medium">{{ \App\Support\GuidedTest::HELPERS[$info['helper'] ?? ''] ?? 'Tidak dicatat' }}</dd></div>
            <div><dt class="text-muted">Persetujuan</dt><dd class="font-medium">{{ $session->participant?->consented_at?->translatedFormat('d M Y, H:i') ?? '-' }}</dd></div>
        </dl>
    @endif

    <x-input-error :messages="$errors->get('reason')" class="mb-4" />

    <section class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="section-title">Aba-aba dan hasilnya</h2>
                <p class="text-[13px] text-muted">Kalau peserta salah mengikuti aba-aba, tandai langkahnya tidak sah. Hasil deteksi yang jelek bukan alasan.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Langkah</th><th>Seharusnya</th><th>Tercatat</th><th>Hasil</th><th>Kata peserta</th><th>Keabsahan</th></tr></thead>
                <tbody>
                    @foreach (array_values($evaluation['steps']) as $n => $row)
                        <tr @class(['opacity-60' => ! $row['step']->is_valid])>
                            <td class="font-medium whitespace-nowrap">{{ $n + 1 }}. {{ $row['def']['label'] }}<div class="text-[13px] font-normal tabular-nums text-muted">{{ $clock($row['step']->started_ms) }} s.d. {{ $clock($row['step']->ended_ms) }}</div></td>
                            <td>{{ $types[$row['def']['expected']] ?? 'Tidak ada' }}</td>
                            <td>
                                @forelse ($row['events'] as $e)
                                    <div class="whitespace-nowrap">{{ $types[$e->event_type] }} <span class="text-[13px] tabular-nums text-muted">{{ $e->client_timestamp->format('H:i:s') }}</span></div>
                                @empty
                                    <span class="text-faint">Tidak ada</span>
                                @endforelse
                            </td>
                            <td><x-badge :tone="$labels[$row['outcome']][1]">{{ $labels[$row['outcome']][0] }}</x-badge></td>
                            <td class="text-[13px] text-muted">{{ $row['step']->self_report === null ? '-' : ($row['step']->self_report ? 'Dilakukan' : 'Tidak dilakukan') }}</td>
                            <td>
                                <form method="POST" action="{{ route('supervisor.guided.step.update', $row['step']) }}" class="flex items-center gap-2"
                                    @if ($row['step']->is_valid) onsubmit="const r = prompt('Kenapa langkah ini tidak sah? Alasan ikut tersimpan di CSV.'); if (!r?.trim()) return false; this.reason.value = r.trim();" @endif>
                                    @csrf @method('PATCH')
                                    @if ($row['step']->is_valid)
                                        <input type="hidden" name="is_valid" value="0">
<input type="hidden" name="reason">
                                        <button class="btn btn-sm btn-ghost">Tandai tidak sah</button>
                                    @else
                                        <input type="hidden" name="is_valid" value="1">
                                        <span class="min-w-0 flex-1 text-[13px]">Tidak sah: {{ $row['step']->invalid_reason }}</span>
                                        <button class="btn btn-sm btn-ghost shrink-0">Batalkan</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($evaluation['outside']->isNotEmpty())
            <p class="border-t border-line px-5 py-3 text-sm">Alarm di sela langkah: {{ $evaluation['outside']->map(fn ($e) => $types[$e->event_type].' '.$e->client_timestamp->format('H:i:s'))->implode(', ') }}</p>
        @endif
    </section>

    <section class="card mt-6">
        <form method="POST" action="{{ route('supervisor.guided.session.update', $session) }}" class="flex flex-wrap items-center gap-3 px-5 py-4 text-sm">
            @csrf @method('PATCH')
            @if (empty($info['excluded']))
                <input type="hidden" name="include" value="0">
                <label for="session-reason" class="text-muted">Kecualikan seluruh sesi, misalnya karena uji coba atau kamera mati:</label>
                <input id="session-reason" name="reason" required maxlength="200" class="input min-w-56 flex-1 py-1.5" placeholder="Alasan">
                <button class="btn btn-secondary">Kecualikan peserta</button>
            @else
                <input type="hidden" name="include" value="1">
                <span class="flex-1">Sesi ini dikecualikan: {{ $info['excluded'] }}</span>
                <button class="btn btn-secondary">Hitung kembali</button>
            @endif
        </form>
        @if ($session->participant)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm">
                <span class="text-muted">Hanya bila peserta memintanya. Untuk data yang tidak dipakai, cukup kecualikan.</span>
                <x-confirm-delete :action="route('supervisor.guided.session.destroy', $session)" message="Hapus permanen semua data peserta ini, termasuk hasil ujinya?" label="Hapus data peserta" />
            </div>
        @endif
    </section>
</x-app-layout>
