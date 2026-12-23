/**
 * Halaman persetujuan ujian.
 * Kamera dan model MediaPipe diperiksa di sini, sebelum waktu ujian berjalan.
 */
(function () {
    const video = document.getElementById("camera-test");
    if (!video) return;

    const dot = document.getElementById("camera-dot");
    const text = document.getElementById("camera-text");
    const retry = document.getElementById("camera-recheck-btn");
    const boxes = [...document.querySelectorAll("#consent-form input[type=checkbox][required]")];
    const start = document.getElementById("start-btn");
    const granted = document.getElementById("camera-granted");
    const checker = new window.ProctoringModule({ sessionId: null, routes: {}, csrfToken: "" });
    let ready = false;

    const MESSAGES = {
        camera: "Kamera tidak dapat dibuka. Izinkan kamera di peramban dan tutup aplikasi lain yang memakainya.",
        detector: "Deteksi wajah gagal dimuat. Periksa koneksi internet Anda.",
    };

    function show(message, dotClass, textClass) {
        text.textContent = message;
        text.className = textClass;
        dot.className = `size-2 shrink-0 rounded-full ${dotClass}`;
    }

    function updateStart() {
        start.disabled = !(ready && boxes.every((box) => box.checked));
    }

    async function check() {
        ready = false;
        retry.hidden = true;
        updateStart();
        show("Memeriksa kamera dan deteksi wajah...", "bg-faint", "");

        const result = await checker.checkReadiness(video);
        ready = result.ready;
        granted.value = ready ? "1" : "0";
        if (ready) {
            show("Kamera dan deteksi wajah siap", "bg-success", "text-success font-medium");
        } else {
            console.warn("[Consent] Pemeriksaan gagal:", result.error);
            show(MESSAGES[result.reason], "bg-danger", "text-danger");
            retry.hidden = false;
        }
        updateStart();
    }

    boxes.forEach((box) => box.addEventListener("change", updateStart));
    retry.addEventListener("click", check);
    window.addEventListener("beforeunload", () => checker.releaseCamera());
    check();
})();
