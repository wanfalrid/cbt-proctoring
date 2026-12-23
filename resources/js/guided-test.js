/**
 * Uji terpandu: memberi aba-aba gerakan, mencatat waktunya, lalu mengumpulkan ujian.
 *
 * Waktu mulai dan selesai setiap langkah menjadi acuan saat hasil deteksi dinilai.
 * Modul ini tidak membaca hasil deteksi sama sekali, supaya acuan tetap independen.
 */
(function () {
    "use strict";

    const PREPARE_MS = 8000; // waktu membaca aba-aba sebelum bunyi mulai
    const REST_MS = 5000; // jeda agar kepala kembali ke posisi normal
    const TICK_MS = 100;

    const config = window.examConfig?.guidedTest;
    if (!config) return;

    const el = (id) => document.getElementById(id);
    const panel = el("guided-panel");
    let paused = false;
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

    function show(phase, label, cue, help) {
        panel.dataset.phase = phase;
        el("guided-phase").textContent = label;
        el("guided-cue").textContent = cue;
        el("guided-help").textContent = help;
    }

    /** Hitung mundur. Jeda hanya berlaku bila pausable, yaitu di luar gerakan. */
    async function countdown(ms, pausable) {
        let left = ms;
        let last = Date.now();
        el("guided-count").hidden = false;
        while (left > 0) {
            el("guided-count").textContent = Math.ceil(left / 1000);
            await sleep(Math.min(TICK_MS, left));
            const now = Date.now();
            if (!(pausable && paused)) left -= now - last;
            last = now;
        }
        el("guided-count").hidden = true;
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
        const active = step.hold >= 30000; // langkah mengerjakan soal, bukan gerakan
        show("prepare", active ? "Berikutnya" : "Siap-siap, tetap hadap layar", step.cue, step.help);
        speak(active ? step.cue : `Siap-siap. ${step.cue}`);
        el("guided-pause").hidden = false;
        await countdown(PREPARE_MS, true);
        el("guided-pause").hidden = true;

        show("go", active ? "Sedang berjalan" : "Sekarang", step.cue, step.help);
        beep(880);
        const startedMs = Date.now();
        await countdown(step.hold, false);
        const endedMs = Math.max(Date.now(), startedMs + 1);
        beep(440, 0.6);

        show("rest", "Selesai", step.leaves ? "Kembali ke halaman ujian" : "Kembali hadap layar", "Duduk seperti biasa.");
        if (!active) speak(step.leaves ? "Selesai. Kembali ke halaman ujian." : "Selesai. Hadap layar.");
        await waitForReturn();
        await save({ step_key: step.key, started_ms: startedMs, ended_ms: endedMs });
        await countdown(REST_MS, false);
    }

    async function run(onFinish) {
        const total = config.steps.length;
        const done = new Set(config.done);
        el("guided-start").hidden = true;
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
            el("guided-pause").addEventListener("click", () => {
                paused = !paused;
                el("guided-pause").textContent = paused ? "Lanjutkan" : "Jeda";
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
