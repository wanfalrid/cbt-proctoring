/**
 * Uji terpandu: memberi aba-aba gerakan, mencatat waktunya, lalu mengumpulkan ujian.
 *
 * Waktu mulai dan selesai setiap langkah menjadi acuan saat hasil deteksi dinilai.
 * Modul ini tidak membaca hasil deteksi sama sekali, supaya acuan tetap independen.
 */
(function () {
    "use strict";

    const REST_MS = 5000; // sama dengan GuidedTest::REST_MS, jeda agar kepala kembali ke posisi normal
    const READY_MS = 2000; // sisa tunggu setelah "Saya siap", supaya tangan sempat lepas dari mouse
    const TICK_MS = 100;

    const config = window.examConfig?.guidedTest;
    if (!config) return;

    const el = (id) => document.getElementById(id);
    const panel = el("guided-panel");
    let paused = false;
    let ready = false;
    let audio = null;

    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    function beep(frequency, duration = 0.35) {
        if (!audio) return;
        const osc = audio.createOscillator();
        const gain = audio.createGain();
        osc.frequency.value = frequency;
        gain.gain.setValueAtTime(0.25, audio.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audio.currentTime + duration);
        osc.connect(gain).connect(audio.destination);
        osc.start();
        osc.stop(audio.currentTime + duration);
    }

    function speak(text) {
        const voice = window.speechSynthesis?.getVoices().find((v) => /^id\b/i.test(v.lang));
        if (!voice) return; // tanpa suara Indonesia, bunyi dan teks sudah cukup
        const message = new SpeechSynthesisUtterance(text);
        message.voice = voice;
        message.lang = voice.lang;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(message);
    }

    /**
     * phase: prepare (tunggu), go (lakukan), rest (berhenti), done, error.
     * work: langkah mengerjakan soal. Panel mengecil dan soal tetap bisa dikerjakan.
     */
    function show(phase, label, cue, help, { work = false, unit = "" } = {}) {
        panel.dataset.phase = phase;
        panel.dataset.mode = work ? "work" : "gesture";
        el("guided-phase").textContent = label;
        el("guided-cue").textContent = cue;
        el("guided-help").textContent = help;
        el("guided-unit").textContent = unit;
        document.querySelectorAll(".question-card").forEach((card) => (card.inert = !work));
    }

    /**
     * Hitung mundur. Jeda dan "Saya siap" hanya berlaku bila pausable, yaitu pada masa tunggu.
     * Lama gerakan dan masa berhenti selalu penuh. extra menambah angka yang tampil.
     */
    async function countdown(ms, pausable, extra = 0) {
        let left = ms;
        let last = Date.now();
        el("guided-count").hidden = false;
        while (left > 0) {
            if (pausable && ready) left = Math.min(left, READY_MS);
            el("guided-seconds").textContent = Math.ceil((left + extra) / 1000);
            await sleep(Math.min(TICK_MS, left));
            const now = Date.now();
            if (!(pausable && paused)) left -= now - last;
            last = now;
        }
        el("guided-count").hidden = true;
    }

    /**
     * Langkah pindah tab dan pindah aplikasi: peserta menekan tombol, lalu tab atau jendela
     * kecil terbuka di atas halaman ujian. Bagi halaman ujian sinyalnya sama dengan
     * berpindah sendiri: halaman tersembunyi (tab) atau hanya kehilangan fokus (jendela).
     */
    function offerAway(kind) {
        const button = el("guided-open");
        let opened = null;
        button.textContent = kind === "tab" ? "Buka tab lain" : "Buka jendela lain";
        button.hidden = false;
        button.onclick = () => {
            button.hidden = true;
            const left = window.screenX + Math.max(0, window.outerWidth - 420);
            const top = window.screenY + Math.max(0, window.outerHeight - 340);
            opened = window.open("", "_blank", kind === "tab" ? "" : `popup,width=360,height=220,left=${left},top=${top}`);
            if (!opened) {
                el("guided-help").textContent = "Peramban memblokir jendela baru. Izinkan pop-up untuk situs ini.";
                return;
            }
            opened.document.title = "Bagian dari uji";
            opened.document.body.style.cssText = "margin:0;display:grid;place-items:center;min-height:100vh;font:600 20px system-ui,sans-serif;text-align:center;color:#1a2332;background:#f6f7f9";
            opened.document.body.textContent = "Tunggu sebentar, halaman ini menutup sendiri.";
        };
        return () => {
            button.hidden = true;
            button.onclick = null;
            opened?.close();
            window.focus();
        };
    }

    /** Tunggu sampai peserta benar-benar kembali ke halaman ujian. */
    async function waitForReturn() {
        while (document.hidden || !document.hasFocus()) await sleep(200);
    }

    /** Kirim catatan langkah. Diulang terus karena tanpa catatan ini langkah tidak bisa dinilai. */
    async function save(record) {
        for (let attempt = 1; ; attempt++) {
            try {
                const response = await fetch(config.route, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": window.examConfig.csrfToken,
                        Accept: "application/json",
                    },
                    body: JSON.stringify(record),
                });
                if (response.ok) return;
                if (response.status < 500 && response.status !== 429) {
                    throw Object.assign(new Error(`HTTP ${response.status}`), { fatal: true });
                }
            } catch (error) {
                if (error.fatal) throw error;
            }
            await sleep(Math.min(5000, 500 * attempt));
        }
    }

    async function runStep(step) {
        const work = step.work; // langkah mengerjakan soal, bukan gerakan

        if (work) {
            show("prepare", "Sekarang", "Kerjakan soal di bawah", step.help, { work, unit: "detik lagi ada aba-aba" });
            speak("Kerjakan soal di layar.");
        } else {
            show("prepare", step.wait, `Berikutnya: ${step.cue}`, step.help, { unit: "detik lagi mulai" });
            speak(`${step.wait}. Berikutnya, ${step.cue}`);
        }
        ready = false;
        el("guided-pause").hidden = el("guided-ready").hidden = work;
        await countdown(step.prepare, true, work ? step.hold : 0);
        el("guided-pause").hidden = el("guided-ready").hidden = true;

        if (!work) show("go", "Lakukan sekarang", step.cue, step.help, { unit: step.hold > 1000 ? "detik, tahan" : "detik" });
        else panel.dataset.phase = "go";
        if (!work) beep(880);
        const startedMs = Date.now();
        const closeAway = step.opens ? offerAway(step.opens) : null;
        await countdown(step.hold, false);
        const endedMs = Math.max(Date.now(), startedMs + 1);
        if (!work) beep(440, 0.6);
        closeAway?.();

        show("rest", "Berhenti", work ? "Berhenti mengerjakan dulu" : "Kembali hadap layar", step.opens ? "Kalau aba-aba berhenti di sini, klik halaman ini sekali." : "Duduk biasa dan lihat ke layar.", { unit: "detik" });
        speak(work ? "Berhenti dulu, perhatikan aba-aba." : "Berhenti. Hadap layar.");
        await waitForReturn();
        await save({ step_key: step.key, started_ms: startedMs, ended_ms: endedMs });
        await countdown(REST_MS, false);
    }

    async function run(onFinish) {
        const total = config.steps.length;
        const done = new Set(config.done);
        el("guided-start").hidden = true;
        el("guided-legend").hidden = true;
        el("guided-photo")?.remove();
        el("guided-dock").classList.add("is-running");
        try {
            for (const [index, step] of config.steps.entries()) {
                el("guided-progress").textContent = `Langkah ${index + 1} dari ${total}`;
                el("guided-bar").style.width = `${(index / total) * 100}%`;
                if (!done.has(step.key)) await runStep(step);
            }
            el("guided-bar").style.width = "100%";
            show("done", "Selesai", "Pengujian selesai, terima kasih", "Hasil sedang dikirim. Jangan tutup halaman ini.");
            speak("Pengujian selesai. Terima kasih.");
            await onFinish();
        } catch (error) {
            console.error("[GuidedTest]", error);
            show("error", "Berhenti", "Catatan langkah gagal disimpan", `Muat ulang halaman ini untuk melanjutkan dari langkah terakhir. (${error.message})`);
        }
    }

    window.GuidedTest = {
        begin(onFinish) {
            if (config.done.length) {
                el("guided-cue").textContent = "Lanjutkan pengujian";
                el("guided-start").textContent = "Lanjutkan";
            }
            const setPaused = (value) => {
                paused = value;
                el("guided-pause").textContent = paused ? "Lanjutkan" : "Jeda";
            };
            el("guided-pause").addEventListener("click", () => setPaused(!paused));
            el("guided-ready").addEventListener("click", () => {
                ready = true;
                setPaused(false);
                window.speechSynthesis?.cancel(); // jangan sampai suara menimpa bunyi mulai
                el("guided-pause").hidden = el("guided-ready").hidden = true;
            });
            // Bunyi baru diizinkan peramban setelah ada klik
            el("guided-start").addEventListener("click", () => {
                const Context = window.AudioContext || window.webkitAudioContext;
                audio = Context ? new Context() : null;
                run(onFinish);
            }, { once: true });
            window.speechSynthesis?.getVoices(); // memicu pemuatan daftar suara
        },
    };
})();
