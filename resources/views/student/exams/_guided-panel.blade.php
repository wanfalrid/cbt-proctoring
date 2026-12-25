{{--
    Panel aba-aba uji terpandu. Id, data-phase, dan data-mode dipakai oleh resources/js/guided-test.js.
    Setelah uji dimulai, panel menempel di atas layar. Tinggi tempatnya tetap (.guided-dock), dan panel
    melebar di atas soal saat ada gerakan, supaya soal tidak melompat-lompat.
--}}
<div id="guided-dock" class="guided-dock">
    <section id="guided-panel" class="guided-panel card" data-phase="idle" data-mode="gesture" aria-live="assertive">
        <div class="guided-top">
            <span class="font-semibold">Peserta {{ $session->test_info['code'] ?? '-' }}</span>
            <ol id="guided-stages" class="guided-stages" aria-hidden="true">
                <li data-stage="prepare">Tunggu</li>
                <li data-stage="go">Lakukan</li>
                <li data-stage="rest">Berhenti</li>
            </ol>
            <span id="guided-progress" class="tabular-nums"></span>
        </div>
        <div class="guided-body">
            <div class="min-w-0 flex-1">
                <div id="guided-phase" class="guided-phase">Siapkan pengujian</div>
                <div id="guided-cue" class="guided-cue font-serif">Baca dulu, lalu tekan Mulai uji</div>
                <p id="guided-help" class="guided-help">Kerjakan soal seperti biasa. Aba-aba akan muncul di atas layar, sekitar 4 menit. Pastikan suara laptop menyala.</p>
                <ul id="guided-legend" class="mt-4 grid gap-2 text-sm sm:grid-cols-3">
                    <li class="guided-legend" data-phase="prepare"><strong>Kuning: tunggu</strong>Baca aba-aba. Kalau sudah siap, tekan Saya siap.</li>
                    <li class="guided-legend" data-phase="go"><strong>Hijau: lakukan</strong>Bergerak sekarang, tahan sampai habis.</li>
                    <li class="guided-legend" data-phase="rest"><strong>Hitam: berhenti</strong>Kembali duduk menghadap layar.</li>
                </ul>
                @if (\App\Support\GuidedTest::usesPhoto($session))
                    <p id="guided-photo" class="mt-4 rounded-md border border-line bg-paper px-4 py-3 text-sm"><strong class="font-semibold">Siapkan HP sekarang.</strong> Buka foto wajah orang lain yang menghadap depan, perbesar sampai wajahnya memenuhi layar, dan terangkan layar. Letakkan di dekat laptop. Nanti dipakai di langkah 8.</p>
                @endif
                <button id="guided-open" type="button" class="btn btn-secondary mt-3 px-6 py-3 text-base" hidden></button>
            </div>
            <div id="guided-count" class="guided-count" hidden>
                <span id="guided-seconds" class="guided-seconds font-serif"></span>
                <span id="guided-unit" class="guided-unit"></span>
            </div>
            <button id="guided-start" type="button" class="btn btn-primary shrink-0 px-6 py-3 text-base">Mulai uji</button>
            <div class="flex shrink-0 flex-col gap-2">
                <button id="guided-ready" type="button" class="btn btn-primary px-6 py-3 text-base" hidden>Saya siap</button>
                <button id="guided-pause" type="button" class="btn btn-sm btn-secondary" hidden>Jeda</button>
            </div>
        </div>
        <div class="guided-track"><div id="guided-bar" style="width:0%"></div></div>
    </section>
</div>
