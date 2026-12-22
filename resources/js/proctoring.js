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

            // Perbandingan ukuran wajah untuk menghitung arah kepala. Diturunkan dari
            // model wajah kanonik MediaPipe dan dicocokkan dengan hasil detektor.
            pose: {
                noseDepth: 0.7, // kedalaman hidung dari mata / jarak antarmata
                earAmplitude: 0.654, // jarak hidung ke garis telinga / jarak antartelinga
                earOffset: 8.4, // derajat, posisi netral hidung di bawah garis telinga
            },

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

            // Ukuran potongan wajah pada deteksi tahap 2, relatif terhadap kotak wajah
            faceCropScale: 1.8,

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
        this.lastDetections = [];
        this.cropCanvas = null; // potongan wajah untuk deteksi tahap 2
        this.frameAspect = 4 / 3;
        this.isProcessingFrame = false;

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
            this.lastDetections = results.detections || [];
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
     * Deteksi dua tahap.
     * Tahap 1 memakai seluruh frame untuk menghitung jumlah wajah. MediaPipe
     * mengecilkan gambar ke 128 x 128 piksel, sehingga titik wajah menjadi kasar
     * pada jarak duduk normal. Tahap 2 mendeteksi ulang potongan di sekitar wajah
     * pertama agar titik mata, hidung, dan telinga lebih teliti.
     */
    async detectFaces(image) {
        const frameWidth = image.videoWidth || image.naturalWidth || image.width;
        const frameHeight = image.videoHeight || image.naturalHeight || image.height;

        await this.faceDetector.send({ image });
        const faces = this.lastDetections;
        if (faces.length === 0 || !frameWidth || !frameHeight) return faces;
        this.frameAspect = frameWidth / frameHeight;

        const box = faces[0].boundingBox;
        const size = Math.max(box.width * frameWidth, box.height * frameHeight) * this.config.faceCropScale;
        const left = box.xCenter * frameWidth - size / 2;
        const top = box.yCenter * frameHeight - size / 2;

        if (!this.cropCanvas) {
            this.cropCanvas = document.createElement("canvas");
            this.cropCanvas.width = this.cropCanvas.height = 256;
        }
        const ctx = this.cropCanvas.getContext("2d");
        ctx.fillStyle = "#000";
        ctx.fillRect(0, 0, 256, 256);
        ctx.drawImage(image, left, top, size, size, 0, 0, 256, 256);

        await this.faceDetector.send({ image: this.cropCanvas });
        const offCenter = (d) => Math.hypot(d.boundingBox.xCenter - 0.5, d.boundingBox.yCenter - 0.5);
        const refined = [...this.lastDetections].sort((a, b) => offCenter(a) - offCenter(b))[0];
        if (!refined || !refined.landmarks) return faces;

        // Kembalikan titik wajah ke koordinat frame penuh
        const landmarks = refined.landmarks.map((point) => ({
            x: (left + point.x * size) / frameWidth,
            y: (top + point.y * size) / frameHeight,
        }));
        return [{ boundingBox: box, landmarks }, ...faces.slice(1)];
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

            if (this.isProcessingFrame) return; // frame sebelumnya belum selesai
            this.isProcessingFrame = true;

            try {
                const detections = await this.detectFaces(this.video);
                if (this.state.isRunning) {
                    this.processDetectionResults({ detections });
                }
            } catch (error) {
                console.warn("[Proctoring] Frame processing error:", error);
            } finally {
                this.isProcessingFrame = false;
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
     * Perkirakan arah kepala (derajat) dari titik mata, hidung, dan telinga.
     *
     * Hidung berada di depan mata dan telinga, sehingga bergeser terhadap
     * keduanya ketika kepala berputar. Pergeseran dibagi jarak antarmata atau
     * antartelinga agar hasil tidak bergantung pada jarak duduk dan posisi wajah.
     * yaw positif/negatif = menoleh, pitch negatif = menunduk.
     */
    estimateHeadPose(detection) {
        const unknown = { yaw: 0, pitch: 0, roll: 0 };
        const points = detection && (detection.landmarks || detection.relativeKeypoints);
        if (!points || points.length < 6) return unknown;

        // Titik MediaPipe: 0 mata kanan, 1 mata kiri, 2 hidung, 4 telinga kanan, 5 telinga kiri
        const aspect = this.frameAspect || 4 / 3;
        const raw = points.map((p) => ({ x: p.x * aspect, y: p.y }));
        const rollRad = Math.atan2(raw[1].y - raw[0].y, raw[1].x - raw[0].x);

        // Luruskan kemiringan kepala terhadap garis mata
        const cos = Math.cos(rollRad);
        const sin = Math.sin(rollRad);
        const p = raw.map(({ x, y }) => ({ x: x * cos + y * sin, y: y * cos - x * sin }));

        const eyeDistance = p[1].x - p[0].x;
        const earDistance = Math.abs(p[5].x - p[4].x);
        if (!(eyeDistance > 0) || !(earDistance > 0)) return unknown;

        const { noseDepth, earAmplitude, earOffset } = this.config.pose;
        const noseShift = (p[2].x - (p[0].x + p[1].x) / 2) / eyeDistance;
        const yawRad = Math.atan(noseShift / noseDepth);

        // Jarak antartelinga menyempit saat menoleh, dikoreksi dengan cos(yaw)
        const noseDrop = ((p[2].y - (p[4].y + p[5].y) / 2) / earDistance) * Math.cos(yawRad);
        const downRad = Math.asin(this.clamp(noseDrop / earAmplitude, -1, 1));

        const deg = 180 / Math.PI;
        return {
            yaw: this.clamp(-yawRad * deg, -60, 60),
            pitch: this.clamp(earOffset - downRad * deg, -60, 60),
            roll: this.clamp(rollRad * deg, -60, 60),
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
