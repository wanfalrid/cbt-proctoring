{{-- Panel aba-aba uji terpandu. Id dan data-phase dipakai oleh resources/js/guided-test.js --}}
<section id="guided-panel" class="guided-panel card mb-6" data-phase="idle" aria-live="polite">
    <div class="flex items-center justify-between gap-4 border-b border-line px-6 py-3 text-sm">
        <span class="font-semibold">Uji terpandu <span class="font-normal text-muted">peserta {{ $session->test_info['code'] ?? '-' }}</span></span>
        <span id="guided-progress" class="tabular-nums text-muted"></span>
    </div>
    <div class="flex min-h-44 items-center gap-6 px-6 py-6">
        <div class="min-w-0 flex-1">
            <div id="guided-phase" class="text-sm font-semibold">Siapkan pengujian</div>
            <div id="guided-cue" class="mt-1 font-serif text-3xl leading-tight font-semibold">Baca dulu, lalu tekan Mulai uji</div>
            <p id="guided-help" class="mt-2 max-w-[60ch] text-muted">Layar akan memberi aba-aba satu per satu, sekitar 5 menit. Lakukan gerakan saat terdengar bunyi pertama, dan berhenti saat terdengar bunyi kedua. Pastikan suara laptop menyala.</p>
            <button id="guided-open" type="button" class="btn btn-secondary mt-4 px-6 py-3 text-base" hidden></button>
        </div>
        <div id="guided-count" class="w-24 shrink-0 text-center font-serif text-6xl font-semibold tabular-nums" hidden></div>
        <button id="guided-start" type="button" class="btn btn-primary shrink-0 px-6 py-3 text-base">Mulai uji</button>
    </div>
    <div class="flex min-h-14 items-center justify-between gap-4 border-t border-line px-6">
        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-paper ring-1 ring-line"><div id="guided-bar" class="h-full rounded-full bg-accent" style="width:0%"></div></div>
        <button id="guided-pause" type="button" class="btn btn-sm btn-ghost" hidden>Jeda</button>
    </div>
</section>
