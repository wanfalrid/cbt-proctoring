/**
 * CBT Exam Interface Module
 *
 * Handles the exam-taking interface including:
 * - Question navigation
 * - Answer saving
 * - Timer management
 * - Exam submission
 * - Integration with proctoring module
 */

(function () {
    "use strict";

    // Check if exam config is available
    if (typeof window.examConfig === "undefined") {
        console.error("[Exam] Configuration not found");
        return;
    }

    const config = window.examConfig;

    // State
    let currentQuestionIndex = 0;
    let answers = config.savedAnswers || {};
    let remainingTime = config.remainingTime;
    let proctoring = null;
    let timerInterval = null;
    let isSubmitting = false;

    /**
     * Initialize the exam interface.
     */
    async function init() {
        // Waktu ujian dihitung server sejak sesi dibuat, jadi tetap berjalan
        startTimer();

        // Load saved answers into UI
        loadSavedAnswers();

        // Set up beforeunload warning
        window.addEventListener("beforeunload", handleBeforeUnload);

        // Soal terkunci sampai kamera dan detektor wajah siap
        await initProctoring();

        console.log("[Exam] Initialized");
    }

    /**
     * Initialize the proctoring module.
     */
    async function initProctoring() {
        if (typeof window.ProctoringModule === "undefined") {
            console.warn("[Exam] Proctoring module not loaded");
            await waitForCameraRetry();
            window.location.reload();
            return;
        }

        proctoring = new window.ProctoringModule({
            sessionId: config.sessionId,
            routes: config.routes,
            csrfToken: config.csrfToken,
            scoreWeights: config.scoreWeights,
            onStatusChange: (status) => {
                console.log("[Exam] Proctoring status:", status);
            },
            onScoreChange: (score) => {
                const scoreEl = document.getElementById("proctor-score");
                if (scoreEl) scoreEl.textContent = score;
            },
            onError: (error) => {
                console.error("[Exam] Proctoring error:", error);
            },
        });

        while (!(await proctoring.initialize())) {
            await waitForCameraRetry();
        }

        if (isSubmitting) return;
        proctoring.start();
        unlockExam();
        if (window.GuidedTest) {
            window.GuidedTest.begin(() => window.confirmSubmit());
        }
    }

    /**
     * Tampilkan pesan kamera gagal, lalu tunggu peserta menekan Coba lagi.
     */
    function waitForCameraRetry() {
        const loading = document.getElementById("camera-gate-loading");
        const failed = document.getElementById("camera-gate-failed");
        const button = document.getElementById("camera-retry-btn");

        loading.hidden = true;
        failed.hidden = false;
        button.focus();

        return new Promise((resolve) => {
            button.addEventListener(
                "click",
                () => {
                    failed.hidden = true;
                    loading.hidden = false;
                    resolve();
                },
                { once: true },
            );
        });
    }

    /**
     * Buka soal setelah kamera dan detektor siap.
     */
    function unlockExam() {
        document.getElementById("camera-gate").hidden = true;
        document.getElementById("exam-main").inert = false;
        document.getElementById("submit-btn").disabled = false;
    }

    /**
     * Start the countdown timer.
     */
    function startTimer() {
        updateTimerDisplay();

        timerInterval = setInterval(() => {
            remainingTime--;
            updateTimerDisplay();

            if (remainingTime <= 0) {
                clearInterval(timerInterval);
                autoSubmit();
            }
        }, 1000);
    }

    /**
     * Update the timer display.
     */
    function updateTimerDisplay() {
        const timerEl = document.getElementById("timer");
        if (!timerEl) return;

        const hours = Math.floor(remainingTime / 3600);
        const minutes = Math.floor((remainingTime % 3600) / 60);
        const seconds = remainingTime % 60;

        let display;
        if (hours > 0) {
            display = `${hours}:${minutes.toString().padStart(2, "0")}:${seconds.toString().padStart(2, "0")}`;
        } else {
            display = `${minutes.toString().padStart(2, "0")}:${seconds.toString().padStart(2, "0")}`;
        }

        timerEl.textContent = display;

        // Warning states
        timerEl.classList.remove("timer-warning", "timer-critical");
        if (remainingTime <= 60) {
            timerEl.classList.add("timer-critical");
        } else if (remainingTime <= 300) {
            timerEl.classList.add("timer-warning");
        }
    }

    /**
     * Load saved answers into the UI.
     */
    function loadSavedAnswers() {
        Object.keys(answers).forEach((questionId) => {
            const answer = answers[questionId];
            const input = document.querySelector(
                `input[name="question_${questionId}"][value="${answer}"]`,
            );
            if (input) {
                input.checked = true;
            }

            // Update navigation button
            updateQuestionNavButton(questionId, true);
        });

        updateProgress();
    }

    /**
     * Navigate to a specific question.
     */
    window.goToQuestion = function (index) {
        if (index < 0 || index >= config.totalQuestions) return;

        // Hide current question
        document.querySelectorAll(".question-card").forEach((card) => {
            card.classList.add("hidden");
        });

        // Show target question
        const targetCard = document.querySelector(
            `.question-card[data-question-index="${index}"]`,
        );
        if (targetCard) {
            targetCard.classList.remove("hidden");
            currentQuestionIndex = index;

            // Update navigation buttons
            document.querySelectorAll(".question-nav-btn").forEach((btn) => {
                btn.classList.remove("is-current");
            });

            const navBtn = document.querySelector(
                `.question-nav-btn[data-question="${index}"]`,
            );
            if (navBtn) {
                navBtn.classList.add("is-current");
            }
        }
    };

    /**
     * Save an answer.
     */
    window.saveAnswer = async function (questionId, optionIndex) {
        answers[questionId] = optionIndex;

        // Update UI
        updateQuestionNavButton(questionId, true);
        updateProgress();

        // Send to server
        try {
            const response = await fetch(config.routes.saveAnswer, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": config.csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify({
                    question_id: questionId,
                    answer: optionIndex,
                }),
            });

            const data = await response.json();

            if (data.error === "Time expired" && data.redirect) {
                window.location.href = data.redirect;
            }
        } catch (error) {
            console.error("[Exam] Failed to save answer:", error);
        }
    };

    /**
     * Update question navigation button state.
     */
    function updateQuestionNavButton(questionId, answered) {
        const btn = document.querySelector(
            `.question-nav-btn[data-id="${questionId}"]`,
        );
        if (btn) {
            btn.classList.toggle("answered", Boolean(answered));
        }
    }

    /**
     * Update progress display.
     */
    function updateProgress() {
        const progressEl = document.getElementById("progress-text");
        if (progressEl) {
            progressEl.textContent = Object.keys(answers).length;
        }
    }

    /**
     * Show submit confirmation modal.
     */
    window.submitExam = function () {
        if (isSubmitting) return;

        const modal = document.getElementById("submit-modal");
        const answeredEl = document.getElementById("modal-answered");

        if (answeredEl) {
            answeredEl.textContent = Object.keys(answers).length;
        }

        if (modal) {
            modal.classList.remove("hidden");
            modal.style.display = "flex";
        }
    };

    /**
     * Hide submit confirmation modal.
     */
    window.hideSubmitModal = function () {
        const modal = document.getElementById("submit-modal");
        if (modal) {
            modal.classList.add("hidden");
            modal.style.display = "none";
        }
    };

    /**
     * Confirm and submit the exam.
     */
    window.confirmSubmit = async function () {
        if (isSubmitting) return;
        isSubmitting = true;

        // Disable submit button in modal
        const submitBtn = document.querySelector(
            '#submit-modal button[onclick="confirmSubmit()"]',
        );
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = "Mengirim...";
        }

        // Stop proctoring
        if (proctoring) {
            try {
                await proctoring.stop();
            } catch (e) {
                console.warn("[Exam] Error stopping proctoring:", e);
            }
        }

        // Clear timer
        if (timerInterval) {
            clearInterval(timerInterval);
        }

        // Remove beforeunload
        window.removeEventListener("beforeunload", handleBeforeUnload);

        try {
            console.log("[Exam] Submitting to:", config.routes.submit);

            const response = await fetch(config.routes.submit, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": config.csrfToken,
                    Accept: "application/json",
                },
            });

            console.log("[Exam] Response status:", response.status);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            console.log("[Exam] Response data:", data);

            if (data.redirect) {
                window.location.href = data.redirect;
            } else if (data.success) {
                window.location.href = config.routes.result;
            } else {
                throw new Error("No redirect URL received");
            }
        } catch (error) {
            console.error("[Exam] Submit failed:", error);
            alert(
                "Jawaban gagal dikirim (" +
                    error.message +
                    "). Periksa koneksi internet, lalu coba lagi.",
            );
            isSubmitting = false;

            // Re-enable submit button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = "Kirim jawaban";
            }
        }
    };

    /**
     * Auto-submit when time expires.
     */
    async function autoSubmit() {
        alert("Waktu habis. Jawaban Anda akan dikirim otomatis.");
        await window.confirmSubmit();
    }

    /**
     * Handle beforeunload event.
     */
    function handleBeforeUnload(e) {
        if (!isSubmitting) {
            e.preventDefault();
            e.returnValue =
                "Ujian sedang berlangsung. Yakin ingin meninggalkan halaman?";
            return e.returnValue;
        }
    }

    /**
     * Update connection status indicator.
     */
    function updateConnectionStatus(online) {
        const indicator = document.getElementById("connection-indicator");
        const text = indicator?.nextElementSibling;

        if (indicator) {
            indicator.classList.remove("status-normal", "status-suspicious");
            indicator.classList.add(
                online ? "status-normal" : "status-suspicious",
            );
        }

        if (text) {
            text.textContent = online ? "Tersambung" : "Terputus, jawaban disimpan sementara";
        }
    }

    // Listen for connection status
    window.addEventListener("online", () => updateConnectionStatus(true));
    window.addEventListener("offline", () => updateConnectionStatus(false));

    // Initialize when DOM is ready
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
