/**
 * CBT Proctoring Module
 *
 * This module handles client-side AI-based proctoring using MediaPipe Face Detection.
 * All video processing happens locally in the browser - NO video is recorded or transmitted.
 * Only numeric data (head pose angles, face detection status) is sent to the server.
 * When a suspicious event occurs, a snapshot is captured and sent to the server.
 *
 * @author CBT Proctoring System
 * @license MIT
 *
 * ETHICAL CONSIDERATIONS:
 * - Video is processed locally and never leaves the browser
 * - No biometric identification or face recognition
 * - Only behavioral metrics are collected
 * - Snapshots only captured during suspicious events with user consent
 * - User consent is required before starting
 */

class ProctoringModule {
    constructor(config) {
        // Configuration
        this.config = {
            sessionId: config.sessionId,
            routes: config.routes,
            csrfToken: config.csrfToken,

            // Detection thresholds
            yawThreshold: 25, // degrees for looking sideways
            pitchThreshold: 20, // degrees for looking down
            faceMissingTimeout: 2000, // ms before flagging face missing
            lookAwayTimeout: 2000, // ms before flagging look away
            lookDownTimeout: 3000, // ms before flagging look down
            multiFaceResetDelay: 1000, // ms tanpa wajah ganda sebelum episode dianggap selesai

            // Jeda sebelum blur dicatat, untuk menunggu apakah halaman ikut
            // tersembunyi (pindah tab) sehingga cukup dicatat sebagai tab_switch
            blurConfirmDelay: 500, // ms

            // Processing settings
            targetFPS: 5, // Target frames per second for AI processing
            logInterval: 1000, // Send logs every 1 second
            heartbeatInterval: 10000, // Heartbeat every 10 seconds

            // Score deltas
            scores: {
                faceMissing: 2,
                lookAway: 2,
                lookDown: 2,
                multiFace: 5,
                tabSwitch: 3,
                windowBlur: 3,
            },

            // Batas waktu memuat model MediaPipe (ms)
            detectorLoadTimeout: 30000,

            // Snapshot settings
            captureSnapshot: true, // Whether to capture snapshots on violations
            snapshotQuality: 0.6, // JPEG quality (0-1)
            snapshotMaxWidth: 320, // Max width for snapshot
        };

        // State
        this.state = {
            isRunning: false,
            currentScore: 0,
            lastFaceDetectedTime: Date.now(),
            lastNormalYawTime: Date.now(),
            lastNormalPitchTime: Date.now(),
            faceMissingEventSent: false,
            lookAwayEventSent: false,
            lookDownEventSent: false,
            multiFaceEventSent: false,
            lastMultiFaceTime: 0,
            connectionOnline: true,

            // Browser monitor: satu episode meninggalkan halaman ujian
            // hanya boleh menghasilkan satu kejadian (tab_switch ATAU window_blur)
            awayEpisode: false,
            pendingBlurTimer: null,

            // Current frame data
            facePresent: false,
            multiFace: false,
            faceCount: 0,
            yaw: 0,
            pitch: 0,
            roll: 0,
            status: "normal",
        };

        // Offline queue for when connection drops
        this.offlineLogQueue = [];
        this.offlineEventQueue = [];

        // Elements
        this.video = null;
        this.canvas = null; // Canvas for snapshot capture
        this.faceDetector = null;

        // Intervals
        this.processingInterval = null;
        this.logInterval = null;
        this.heartbeatInterval = null;

        // Callbacks
        this.onStatusChange = config.onStatusChange || (() => {});
        this.onScoreChange = config.onScoreChange || (() => {});
        this.onError = config.onError || (() => {});
    }

    /**
     * Initialize the proctoring module.
     * Sets up webcam, face detection, and event listeners.
     */
    async initialize() {
        try {
            // Get video element
            this.video = document.getElementById("proctoring-video");
            if (!this.video) {
                throw new Error("Proctoring video element not found");
            }

            // Create canvas for snapshot capture
            this.canvas = document.createElement("canvas");

            // Listener dipasang sekali. Kejadian baru dicatat setelah start(),
            // yaitu ketika kamera siap dan soal terbuka.
            this.setupBrowserEventListeners();

            await this.openCamera();

            // Initialize MediaPipe Face Detection
            await this.initializeFaceDetector();

            // Send session start event
            await this.sendEvent("session_start", "info");

            console.log("[Proctoring] Initialized successfully");
            return true;
        } catch (error) {
            console.error("[Proctoring] Initialization failed:", error);
            this.releaseCamera();
            this.onError(error.message);

            await this.sendEvent("camera_error", "warning", {
                error: error.message,
            });

            return false;
        }
    }

    /**
     * Pemeriksaan sebelum ujian: kamera dan model MediaPipe harus siap.
     * Dipakai halaman persetujuan; tidak mengirim apa pun ke server.
     */
    async checkReadiness(video) {
        this.video = video;
        try {
            await this.openCamera();
        } catch (error) {
            this.releaseCamera();
            return { ready: false, reason: "camera", error };
        }
        try {
            await this.initializeFaceDetector();
        } catch (error) {
            return { ready: false, reason: "detector", error };
        }
        return { ready: true };
    }

    /**
     * Buka kamera dan tunggu sampai gambar tersedia.
     */
    async openCamera() {
        // Percobaan ulang: lepaskan kamera dari percobaan sebelumnya
        this.releaseCamera();

        const stream = await navigator.mediaDevices.getUserMedia({
            video: {
                width: { ideal: 640 },
                height: { ideal: 480 },
                facingMode: "user",
            },
            audio: false,
        });

        this.video.srcObject = stream;
        await this.video.play();

        // Wait for video metadata to be fully loaded and have non-zero dimensions
        if (this.video.readyState < 2 || this.video.videoWidth === 0) {
            await new Promise((resolve) => {
                this.video.addEventListener("loadeddata", resolve, { once: true });
            });
        }
    }

    /**
     * Matikan aliran kamera yang sedang dipakai.
     */
    releaseCamera() {
        if (this.video && this.video.srcObject) {
            this.video.srcObject.getTracks().forEach((track) => track.stop());
            this.video.srcObject = null;
        }
    }

    /**
     * Muat ulang skrip MediaPipe bila pemuatan awal halaman gagal.
     */
    loadFaceDetectionScript() {
        if (typeof FaceDetection !== "undefined") {
            return Promise.resolve();
        }
        return new Promise((resolve, reject) => {
            const script = document.createElement("script");
            script.src = "https://cdn.jsdelivr.net/npm/@mediapipe/face_detection/face_detection.js";
            script.crossOrigin = "anonymous";
            script.onload = () => resolve();
            script.onerror = () => {
                script.remove();
                reject(new Error("MediaPipe FaceDetection not loaded"));
            };
            document.head.appendChild(script);
        });
    }

    /**
     * Initialize MediaPipe Face Detection.
     * Selesai hanya jika model benar-benar termuat.
     */
    async initializeFaceDetector() {
        await this.loadFaceDetectionScript();

        const detector = new FaceDetection({
            locateFile: (file) => {
                return `https://cdn.jsdelivr.net/npm/@mediapipe/face_detection/${file}`;
            },
        });

        detector.setOptions({
            model: "short", // 'short' for faster, 'full' for more accurate
            minDetectionConfidence: 0.5,
        });

        detector.onResults((results) => {
            this.processDetectionResults(results);
        });

        let timer;
        try {
            await Promise.race([
                detector.initialize(),
                new Promise((_, reject) => {
                    timer = setTimeout(
                        () => reject(new Error("MediaPipe model load timeout")),
                        this.config.detectorLoadTimeout,
                    );
                }),
            ]);
        } finally {
            clearTimeout(timer);
        }

        this.faceDetector = detector;
    }

    /**
     * Start the proctoring session.
     */
    start() {
        if (this.state.isRunning) return;

        this.state.isRunning = true;
        this.state.lastFaceDetectedTime = Date.now();
        this.state.lastNormalYawTime = Date.now();
        this.state.lastNormalPitchTime = Date.now();

        // Start processing loop
        const processFrame = async () => {
            if (!this.state.isRunning) return;

            try {
                await this.faceDetector.send({ image: this.video });
            } catch (error) {
                console.warn("[Proctoring] Frame processing error:", error);
            }
        };

        // Process at target FPS (throttled)
        const frameInterval = 1000 / this.config.targetFPS;
        this.processingInterval = setInterval(processFrame, frameInterval);

        // Start log sending
        this.logInterval = setInterval(
            () => this.sendLog(),
            this.config.logInterval,
        );

        // Start heartbeat
        this.heartbeatInterval = setInterval(
            () => this.sendHeartbeat(),
            this.config.heartbeatInterval,
        );

        console.log("[Proctoring] Started");
    }

    /**
     * Stop the proctoring session.
     */
    async stop() {
        this.state.isRunning = false;

        // Clear intervals
        if (this.processingInterval) clearInterval(this.processingInterval);
        if (this.logInterval) clearInterval(this.logInterval);
        if (this.heartbeatInterval) clearInterval(this.heartbeatInterval);

        // Send remaining offline data
        await this.flushOfflineQueues();

        // Send session end event
        await this.sendEvent("session_end", "info");

        // Stop webcam
        if (this.video && this.video.srcObject) {
            this.video.srcObject.getTracks().forEach((track) => track.stop());
        }

        console.log("[Proctoring] Stopped");
    }

    /**
     * Capture a snapshot from the video.
     * Returns base64 encoded JPEG image.
     */
    captureSnapshot() {
        if (!this.video || !this.config.captureSnapshot) {
            return null;
        }

        try {
            const videoWidth = this.video.videoWidth;
            const videoHeight = this.video.videoHeight;

            // Calculate scaled dimensions
            const scale = Math.min(
                1,
                this.config.snapshotMaxWidth / videoWidth,
            );
            const width = Math.round(videoWidth * scale);
            const height = Math.round(videoHeight * scale);

            this.canvas.width = width;
            this.canvas.height = height;

            const ctx = this.canvas.getContext("2d");

            // Mirror the image (since video is mirrored)
            ctx.translate(width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(this.video, 0, 0, width, height);

            // Convert to base64 JPEG
            const dataUrl = this.canvas.toDataURL(
                "image/jpeg",
                this.config.snapshotQuality,
            );

            // Return only the base64 part (remove "data:image/jpeg;base64,")
            return dataUrl.split(",")[1];
        } catch (error) {
            console.warn("[Proctoring] Snapshot capture failed:", error);
            return null;
        }
    }

    /**
     * Process face detection results from MediaPipe.
     * Extracts face presence and estimates head pose.
     */
    processDetectionResults(results) {
        const now = Date.now();
        const detections = results.detections || [];

        // Update face detection state
        this.state.faceCount = detections.length;
        this.state.facePresent = detections.length > 0;
        this.state.multiFace = detections.length > 1;

        if (this.state.facePresent) {
            this.state.lastFaceDetectedTime = now;
            this.state.faceMissingEventSent = false;

            // Estimate head pose from landmarks
            const pose = this.estimateHeadPose(detections[0]);
            this.state.yaw = pose.yaw;
            this.state.pitch = pose.pitch;
            this.state.roll = pose.roll;

            // Check yaw (looking sideways)
            if (Math.abs(this.state.yaw) <= this.config.yawThreshold) {
                this.state.lastNormalYawTime = now;
                this.state.lookAwayEventSent = false;
            }

            // Check pitch (looking down)
            if (this.state.pitch >= -this.config.pitchThreshold) {
                this.state.lastNormalPitchTime = now;
                this.state.lookDownEventSent = false;
            }
        }

        // Determine status and check for violations
        this.checkViolations(now);

        // Update UI
        this.updateUI();
    }

    /**
     * Estimate head pose from face detection bounding box.
     * Uses geometric approximation since MediaPipe Face Detection
     * doesn't provide full landmarks like Face Mesh.
     */
    estimateHeadPose(detection) {
        if (!detection || !detection.boundingBox) {
            return { yaw: 0, pitch: 0, roll: 0 };
        }

        const bbox = detection.boundingBox;

        // Extract bounding box dimensions (handle both lowercase and uppercase variations)
        const xmin = bbox.xmin !== undefined ? bbox.xmin : (bbox.xMin !== undefined ? bbox.xMin : 0);
        const ymin = bbox.ymin !== undefined ? bbox.ymin : (bbox.yMin !== undefined ? bbox.yMin : 0);
        const width = bbox.width || 0;
        const height = bbox.height || 0;

        // Get face center relative to frame center (0.5 is center)
        const faceCenterX = bbox.xCenter !== undefined ? bbox.xCenter : (xmin + width / 2);
        const faceCenterY = bbox.yCenter !== undefined ? bbox.yCenter : (ymin + height / 2);

        // Estimate yaw from horizontal position
        let yaw = (faceCenterX - 0.5) * -60;

        // Estimate pitch from vertical position
        let pitch = (faceCenterY - 0.5) * -40;

        // Use bounding box aspect ratio for roll estimation
        const aspectRatio = height > 0 ? (width / height) : 1;
        let roll = (aspectRatio - 0.75) * 30;

        // Fallback for safety to prevent NaN
        if (isNaN(yaw)) yaw = 0;
        if (isNaN(pitch)) pitch = 0;
        if (isNaN(roll)) roll = 0;

        // Check for landmarks or relativeKeypoints to refine estimation
        const landmarks = detection.landmarks || detection.relativeKeypoints;
        if (landmarks && landmarks.length >= 6) {
            const rightEye = landmarks[0];
            const leftEye = landmarks[1];
            const nose = landmarks[2];

            if (rightEye && leftEye && nose) {
                // Better yaw estimation from eye-nose relationship
                const eyeCenter = {
                    x: (rightEye.x + leftEye.x) / 2,
                    y: (rightEye.y + leftEye.y) / 2,
                };

                const noseOffset = nose.x - eyeCenter.x;
                const refinedYaw = noseOffset * -100;

                // Better pitch from eye-nose vertical relationship
                const eyeNoseDistance = nose.y - eyeCenter.y;
                const refinedPitch = (eyeNoseDistance - 0.1) * -100;

                const finalYaw = isNaN(refinedYaw) ? yaw : refinedYaw;
                const finalPitch = isNaN(refinedPitch) ? pitch : refinedPitch;
                const finalRoll = isNaN(roll) ? 0 : roll;

                return {
                    yaw: this.clamp(finalYaw, -45, 45),
                    pitch: this.clamp(finalPitch, -45, 45),
                    roll: this.clamp(finalRoll, -30, 30),
                };
            }
        }

        return {
            yaw: this.clamp(yaw, -45, 45),
            pitch: this.clamp(pitch, -45, 45),
            roll: this.clamp(roll, -30, 30),
        };
    }

    /**
     * Check for violations based on current state.
     */
    checkViolations(now) {
        let status = "normal";

        // Check face missing
        const faceMissingDuration = now - this.state.lastFaceDetectedTime;
        if (
            !this.state.facePresent &&
            faceMissingDuration > this.config.faceMissingTimeout
        ) {
            status = "suspicious";
            if (!this.state.faceMissingEventSent) {
                this.state.faceMissingEventSent = true;
                this.state.currentScore += this.config.scores.faceMissing;
                this.sendEvent(
                    "face_missing",
                    "warning",
                    {
                        duration_ms: faceMissingDuration,
                    },
                    true,
                ); // Capture snapshot
            }
        }

        // Check multiple faces (high risk)
        if (this.state.multiFace) {
            status = "high_risk";
            this.state.lastMultiFaceTime = now;
            if (!this.state.multiFaceEventSent) {
                this.state.multiFaceEventSent = true;
                this.state.currentScore += this.config.scores.multiFace;
                this.sendEvent(
                    "multi_face",
                    "critical",
                    {
                        face_count: this.state.faceCount,
                    },
                    true,
                ); // Capture snapshot
            }
        } else if (
            this.state.multiFaceEventSent &&
            now - this.state.lastMultiFaceTime >= this.config.multiFaceResetDelay
        ) {
            // Episode selesai: wajah ganda tidak terlihat selama jeda penuh,
            // sehingga deteksi yang hilang sesaat tidak dihitung kejadian baru
            this.state.multiFaceEventSent = false;
        }

        // Check looking away (yaw)
        if (this.state.facePresent) {
            const lookAwayDuration = now - this.state.lastNormalYawTime;
            if (
                Math.abs(this.state.yaw) > this.config.yawThreshold &&
                lookAwayDuration > this.config.lookAwayTimeout
            ) {
                status = "suspicious";
                if (!this.state.lookAwayEventSent) {
                    this.state.lookAwayEventSent = true;
                    this.state.currentScore += this.config.scores.lookAway;
                    this.sendEvent(
                        "look_away",
                        "warning",
                        {
                            yaw: this.state.yaw,
                            duration_ms: lookAwayDuration,
                        },
                        true,
                    ); // Capture snapshot
                }
            }

            // Check looking down (pitch)
            const lookDownDuration = now - this.state.lastNormalPitchTime;
            if (
                this.state.pitch < -this.config.pitchThreshold &&
                lookDownDuration > this.config.lookDownTimeout
            ) {
                status = "suspicious";
                if (!this.state.lookDownEventSent) {
                    this.state.lookDownEventSent = true;
                    this.state.currentScore += this.config.scores.lookDown;
                    this.sendEvent(
                        "look_down",
                        "warning",
                        {
                            pitch: this.state.pitch,
                            duration_ms: lookDownDuration,
                        },
                        true,
                    ); // Capture snapshot
                }
            }
        }

        // Update status
        if (this.state.status !== status) {
            this.state.status = status;
            this.onStatusChange(status);
        }
    }

    /**
     * Set up browser event listeners for tab visibility.
     */
    setupBrowserEventListeners() {
        if (this.browserListenersReady) {
            return;
        }
        this.browserListenersReady = true;

        // Satu aksi meninggalkan ujian dapat memicu dua sinyal browser:
        // blur (fokus hilang) dan visibilitychange (halaman tersembunyi).
        // Keduanya diperlakukan sebagai satu episode agar tidak dihitung dua kali:
        // - halaman tersembunyi (pindah tab/minimize) -> tab_switch
        // - fokus hilang tetapi halaman tetap terlihat (pindah aplikasi) -> window_blur
        document.addEventListener("visibilitychange", () => {
            if (!this.state.isRunning) {
                return; // soal masih terkunci, peserta mungkin mengatur izin kamera
            }
            if (document.hidden) {
                this.cancelPendingBlur();
                if (this.state.awayEpisode) {
                    return; // episode ini sudah tercatat
                }
                this.state.awayEpisode = true;
                this.state.currentScore += this.config.scores.tabSwitch;
                this.sendEvent(
                    "tab_switch",
                    "warning",
                    {
                        hidden: true,
                    },
                    true,
                ); // Capture snapshot before tab switch
            } else if (document.hasFocus()) {
                this.endAwayEpisode();
            }
        });

        // Window blur (lost focus while page may still be visible)
        window.addEventListener("blur", () => {
            if (!this.state.isRunning || this.state.awayEpisode || document.hidden) {
                return;
            }
            this.cancelPendingBlur();
            const blurredAt = new Date().toISOString();
            this.state.pendingBlurTimer = setTimeout(() => {
                this.state.pendingBlurTimer = null;
                // Halaman ikut tersembunyi: sudah dicatat sebagai tab_switch
                if (this.state.awayEpisode || document.hidden) {
                    return;
                }
                this.state.awayEpisode = true;
                this.state.currentScore += this.config.scores.windowBlur;
                this.sendEvent(
                    "window_blur",
                    "warning",
                    { blurred_at: blurredAt },
                    true,
                );
            }, this.config.blurConfirmDelay);
        });

        // Kembali ke halaman ujian: episode berakhir
        window.addEventListener("focus", () => {
            this.cancelPendingBlur();
            if (!document.hidden) {
                this.endAwayEpisode();
            }
        });

        // Connection status
        window.addEventListener("online", () => {
            this.state.connectionOnline = true;
            this.sendEvent("connection_restored", "info");
            this.flushOfflineQueues();
        });

        window.addEventListener("offline", () => {
            this.state.connectionOnline = false;
            this.sendEvent("connection_lost", "info");
        });
    }

    /**
     * Batalkan pencatatan blur yang masih menunggu konfirmasi.
     */
    cancelPendingBlur() {
        if (this.state.pendingBlurTimer) {
            clearTimeout(this.state.pendingBlurTimer);
            this.state.pendingBlurTimer = null;
        }
    }

    /**
     * Tandai bahwa peserta sudah kembali ke halaman ujian.
     */
    endAwayEpisode() {
        this.state.awayEpisode = false;
    }

    /**
     * Send periodic log to server.
     */
    async sendLog() {
        const log = {
            client_timestamp: new Date().toISOString(),
            yaw: this.state.yaw,
            pitch: this.state.pitch,
            roll: this.state.roll,
            face_present: this.state.facePresent,
            multi_face: this.state.multiFace,
            face_count: this.state.faceCount,
            status: this.state.status,
            current_score: this.state.currentScore,
            connection_stable: this.state.connectionOnline,
        };

        if (!this.state.connectionOnline) {
            this.offlineLogQueue.push(log);
            if (this.offlineLogQueue.length > 60) {
                this.offlineLogQueue.shift();
            }
            return;
        }

        try {
            const response = await fetch(this.config.routes.proctoringLog, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": this.config.csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify(log),
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
        } catch (error) {
            console.warn("[Proctoring] Failed to send log:", error);
            this.offlineLogQueue.push(log);
        }
    }

    /**
     * Send event to server.
     * @param {string} eventType - Type of event
     * @param {string} severity - Severity level
     * @param {object|null} metadata - Additional metadata
     * @param {boolean} withSnapshot - Whether to capture and send snapshot
     */
    async sendEvent(
        eventType,
        severity,
        metadata = null,
        withSnapshot = false,
    ) {
        const event = {
            client_timestamp: new Date().toISOString(),
            event_type: eventType,
            severity: severity,
            duration_ms: metadata?.duration_ms || null,
            metadata: metadata,
        };

        // Capture snapshot for violation events
        if (withSnapshot && this.config.captureSnapshot) {
            const snapshot = this.captureSnapshot();
            if (snapshot) {
                event.snapshot = snapshot;
            }
        }

        if (!this.state.connectionOnline && eventType !== "connection_lost") {
            this.offlineEventQueue.push(event);
            return;
        }

        try {
            const response = await fetch(this.config.routes.proctoringEvent, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": this.config.csrfToken,
                    Accept: "application/json",
                },
                body: JSON.stringify(event),
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            if (data.new_score !== undefined) {
                this.onScoreChange(data.new_score);
            }
        } catch (error) {
            console.warn("[Proctoring] Failed to send event:", error);
            this.offlineEventQueue.push(event);
        }
    }

    /**
     * Send heartbeat to check connection.
     */
    async sendHeartbeat() {
        try {
            const response = await fetch(this.config.routes.heartbeat, {
                method: "GET",
                headers: {
                    "X-CSRF-TOKEN": this.config.csrfToken,
                    Accept: "application/json",
                },
            });

            if (response.ok) {
                this.state.connectionOnline = true;
            }
        } catch (error) {
            console.warn("[Proctoring] Heartbeat failed:", error);
        }
    }

    /**
     * Flush offline queues when connection is restored.
     */
    async flushOfflineQueues() {
        // Send logs
        if (this.offlineLogQueue.length > 0) {
            try {
                await fetch(this.config.routes.proctoringLogBatch, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": this.config.csrfToken,
                        Accept: "application/json",
                    },
                    body: JSON.stringify({ logs: this.offlineLogQueue }),
                });
                this.offlineLogQueue = [];
            } catch (error) {
                console.warn("[Proctoring] Failed to flush log queue:", error);
            }
        }

        // Send events (without snapshots for offline queue to save bandwidth)
        if (this.offlineEventQueue.length > 0) {
            try {
                // Remove snapshots from offline queue to reduce payload
                const eventsWithoutSnapshots = this.offlineEventQueue.map(
                    (e) => {
                        const { snapshot, ...rest } = e;
                        return rest;
                    },
                );

                await fetch(this.config.routes.proctoringEventBatch, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": this.config.csrfToken,
                        Accept: "application/json",
                    },
                    body: JSON.stringify({ events: eventsWithoutSnapshots }),
                });
                this.offlineEventQueue = [];
            } catch (error) {
                console.warn(
                    "[Proctoring] Failed to flush event queue:",
                    error,
                );
            }
        }
    }

    /**
     * Update UI elements.
     */
    updateUI() {
        // Update status display
        const statusEl = document.getElementById("proctor-status");
        if (statusEl) {
            const indicator = statusEl.querySelector(".status-indicator");
            const text = statusEl.querySelector("span:last-child") || statusEl;

            if (indicator) {
                indicator.className = "status-indicator";
                indicator.classList.add(
                    `status-${this.state.status.replace("_", "-")}`,
                );
            }

            if (text && text !== indicator) {
                const labels = {
                    normal: "Normal",
                    suspicious: "Mencurigakan",
                    high_risk: "Risiko tinggi",
                    unknown: "Menyiapkan",
                };
                text.textContent =
                    labels[this.state.status] ?? this.state.status;
            }
        }

        // Update face status
        const faceEl = document.getElementById("face-status");
        if (faceEl) {
            if (this.state.multiFace) {
                faceEl.textContent = `Lebih dari satu (${this.state.faceCount})`;
                faceEl.className = "face-bad";
            } else if (this.state.facePresent) {
                faceEl.textContent = "Terdeteksi";
                faceEl.className = "face-ok";
            } else {
                faceEl.textContent = "Tidak terlihat";
                faceEl.className = "face-bad";
            }
        }

        // Update score
        const scoreEl = document.getElementById("proctor-score");
        if (scoreEl) {
            scoreEl.textContent = this.state.currentScore;
        }
    }

    /**
     * Utility: Clamp a value between min and max.
     */
    clamp(value, min, max) {
        return Math.min(Math.max(value, min), max);
    }

    /**
     * Get current proctoring state.
     */
    getState() {
        return { ...this.state };
    }

    /**
     * Get current score.
     */
    getScore() {
        return this.state.currentScore;
    }
}

// Export for use in exam.js
window.ProctoringModule = ProctoringModule;
