/**
 * CBT Proctoring Module
 *
 * This module handles client-side AI-based proctoring using MediaPipe Face Detection.
 * All video processing happens locally in the browser - NO video is recorded or transmitted.
 * Only numeric data (head pose angles, face detection status) is sent to the server.
 *
 * @author CBT Proctoring System
 * @license MIT
 *
 * ETHICAL CONSIDERATIONS:
 * - Video is processed locally and never leaves the browser
 * - No biometric identification or face recognition
 * - Only behavioral metrics are collected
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
            },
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
            connectionOnline: true,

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

            // Request webcam access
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

            // Initialize MediaPipe Face Detection
            await this.initializeFaceDetector();

            // Set up visibility/focus listeners
            this.setupBrowserEventListeners();

            // Send session start event
            await this.sendEvent("session_start", "info");

            console.log("[Proctoring] Initialized successfully");
            return true;
        } catch (error) {
            console.error("[Proctoring] Initialization failed:", error);
            this.onError(error.message);

            await this.sendEvent("camera_error", "warning", {
                error: error.message,
            });

            return false;
        }
    }

    /**
     * Initialize MediaPipe Face Detection.
     */
    async initializeFaceDetector() {
        return new Promise((resolve, reject) => {
            try {
                // Check if FaceDetection is available
                if (typeof FaceDetection === "undefined") {
                    throw new Error("MediaPipe FaceDetection not loaded");
                }

                this.faceDetector = new FaceDetection({
                    locateFile: (file) => {
                        return `https://cdn.jsdelivr.net/npm/@mediapipe/face_detection/${file}`;
                    },
                });

                this.faceDetector.setOptions({
                    model: "short", // 'short' for faster, 'full' for more accurate
                    minDetectionConfidence: 0.5,
                });

                this.faceDetector.onResults((results) => {
                    this.processDetectionResults(results);
                });

                // Wait a bit for initialization
                setTimeout(resolve, 500);
            } catch (error) {
                reject(error);
            }
        });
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
     *
     * This is a simplified estimation suitable for proctoring purposes.
     */
    estimateHeadPose(detection) {
        const bbox = detection.boundingBox;

        // Get face center relative to frame center
        const faceCenterX = bbox.xCenter;
        const faceCenterY = bbox.yCenter;

        // Estimate yaw from horizontal position (0.5 is center)
        // Scale to approximate degrees
        const yaw = (faceCenterX - 0.5) * -60;

        // Estimate pitch from vertical position
        const pitch = (faceCenterY - 0.5) * -40;

        // Use bounding box aspect ratio for roll estimation
        const aspectRatio = bbox.width / bbox.height;
        const roll = (aspectRatio - 0.75) * 30;

        // If we have keypoints, use them for better estimation
        if (detection.landmarks && detection.landmarks.length >= 6) {
            // Keypoints: 0-right eye, 1-left eye, 2-nose, 3-mouth center, 4-right ear, 5-left ear
            const rightEye = detection.landmarks[0];
            const leftEye = detection.landmarks[1];
            const nose = detection.landmarks[2];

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

            return {
                yaw: this.clamp(refinedYaw, -45, 45),
                pitch: this.clamp(refinedPitch, -45, 45),
                roll: this.clamp(roll, -30, 30),
            };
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
                this.sendEvent("face_missing", "warning", {
                    duration_ms: faceMissingDuration,
                });
            }
        }

        // Check multiple faces (high risk)
        if (this.state.multiFace) {
            status = "high_risk";
            this.state.currentScore += this.config.scores.multiFace;
            this.sendEvent("multi_face", "critical", {
                face_count: this.state.faceCount,
            });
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
                    this.sendEvent("look_away", "warning", {
                        yaw: this.state.yaw,
                        duration_ms: lookAwayDuration,
                    });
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
                    this.sendEvent("look_down", "warning", {
                        pitch: this.state.pitch,
                        duration_ms: lookDownDuration,
                    });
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
        // Tab visibility change
        document.addEventListener("visibilitychange", () => {
            if (document.hidden) {
                this.state.currentScore += this.config.scores.tabSwitch;
                this.sendEvent("tab_switch", "warning", {
                    hidden: true,
                });
            }
        });

        // Window blur (lost focus)
        window.addEventListener("blur", () => {
            this.sendEvent("window_blur", "warning");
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
            // Queue for later
            this.offlineLogQueue.push(log);
            if (this.offlineLogQueue.length > 60) {
                this.offlineLogQueue.shift(); // Keep last 60 seconds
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
     */
    async sendEvent(eventType, severity, metadata = null) {
        const event = {
            client_timestamp: new Date().toISOString(),
            event_type: eventType,
            severity: severity,
            duration_ms: metadata?.duration_ms || null,
            metadata: metadata,
        };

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

        // Send events
        if (this.offlineEventQueue.length > 0) {
            try {
                await fetch(this.config.routes.proctoringEventBatch, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": this.config.csrfToken,
                        Accept: "application/json",
                    },
                    body: JSON.stringify({ events: this.offlineEventQueue }),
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
                text.textContent = this.state.status
                    .replace("_", " ")
                    .toUpperCase();
            }
        }

        // Update face status
        const faceEl = document.getElementById("face-status");
        if (faceEl) {
            if (this.state.multiFace) {
                faceEl.textContent = `Multiple (${this.state.faceCount})`;
                faceEl.className = "text-red-600";
            } else if (this.state.facePresent) {
                faceEl.textContent = "Detected";
                faceEl.className = "text-green-600";
            } else {
                faceEl.textContent = "Not Found";
                faceEl.className = "text-red-600";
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
