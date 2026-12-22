// Uji aturan visual pada resources/js/proctoring.js dengan masukan sintetis.
// Setiap rangkaian: satu wajah normal pada 0 ms, lalu satu sampel tiap 200 ms.
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import vm from "node:vm";

const source = readFileSync(new URL("../../resources/js/proctoring.js", import.meta.url), "utf8");
const STEP = 200;

// Titik wajah hasil MediaPipe Face Detection dua tahap pada model kepala 3D
// (model wajah kanonik MediaPipe) dengan sudut dan jarak kamera yang diketahui.
const samples = JSON.parse(readFileSync(new URL("./fixtures/pose-landmarks.json", import.meta.url), "utf8"));
const toDetection = (sample) => ({
    boundingBox: { xCenter: 0.5, yCenter: 0.5, width: 0.2, height: 0.27 },
    landmarks: sample.landmarks.map(([x, y]) => ({ x, y })),
});
const pose = (yaw, down) => toDetection(samples.find((s) => s.yaw === yaw && s.down === down && s.distance === 60));

const NORMAL = [pose(0, 0)];
const TURN_A = [pose(30, 0)];
const TURN_B = [pose(-30, 0)];
const DOWN = [pose(0, 30)];
const NONE = [];
const TWO = [pose(0, 0), pose(0, 0)];

/** Muat modul asli dengan jam tiruan. */
function load(clock = { now: 0 }) {
    const win = new EventTarget();
    const doc = new EventTarget();
    doc.getElementById = () => null;
    doc.querySelector = () => null;
    const context = { window: win, document: doc, console, setTimeout, clearTimeout, setInterval, clearInterval, Date: { now: () => clock.now }, Math, JSON, Promise, isNaN };
    vm.createContext(context);
    vm.runInContext(source, context);
    return new win.ProctoringModule({ sessionId: 1, routes: {}, csrfToken: "x" });
}

/** Jalankan rangkaian [masukan, durasi ms] dan kembalikan kejadian serta skor. */
function run(...segments) {
    const clock = { now: 0 };
    const m = load(clock);
    const events = [];
    m.sendEvent = (type) => events.push(type);

    m.processDetectionResults({ detections: NORMAL });
    for (const [detections, duration] of segments) {
        for (let t = 0; t < duration; t += STEP) {
            clock.now += STEP;
            m.processDetectionResults({ detections });
        }
    }
    return { events, score: m.state.currentScore };
}

const cases = [
    ["Wajah normal 4.000 ms", [[NORMAL, 4000]], [], 0],
    ["Menoleh arah A 2.000 ms", [[TURN_A, 2000]], [], 0],
    ["Menoleh arah A 2.200 ms", [[TURN_A, 2200]], ["look_away"], 2],
    ["Menoleh arah B 2.200 ms", [[TURN_B, 2200]], ["look_away"], 2],
    ["Menunduk 3.000 ms", [[DOWN, 3000]], [], 0],
    ["Menunduk 3.200 ms", [[DOWN, 3200]], ["look_down"], 2],
    ["Wajah hilang 2.000 ms", [[NONE, 2000]], [], 0],
    ["Wajah hilang 2.200 ms", [[NONE, 2200]], ["face_missing"], 2],
    ["Dua wajah 1.000 ms", [[TWO, 1000]], ["multi_face"], 5],
    ["Dua wajah 5.000 ms", [[TWO, 5000]], ["multi_face"], 5],
    ["Dua wajah, terputus 400 ms, dua wajah lagi", [[TWO, 1000], [NORMAL, 400], [TWO, 1000]], ["multi_face"], 5],
    ["Dua wajah, normal 2.000 ms, dua wajah lagi", [[TWO, 1000], [NORMAL, 2000], [TWO, 1000]], ["multi_face", "multi_face"], 10],
];

cases.forEach(([name, segments, expected, score], i) => {
    test(`${i + 1}. ${name}`, () => {
        const result = run(...segments);
        assert.deepEqual(result.events, expected);
        assert.equal(result.score, score);
    });
});

test("13. Arah kepala mendekati sudut sebenarnya pada jarak 40, 60, dan 80 cm", () => {
    const m = load();
    const yawErrors = [];
    const pitchErrors = [];
    for (const sample of samples) {
        const { yaw, pitch } = m.estimateHeadPose(toDetection(sample));
        const yawError = Math.abs(-yaw - sample.yaw);
        const pitchError = Math.abs(-pitch - sample.down);
        assert.ok(yawError <= 13 && pitchError <= 13, `yaw ${sample.yaw}, tunduk ${sample.down}, ${sample.distance} cm: ${yaw}, ${pitch}`);
        yawErrors.push(yawError);
        pitchErrors.push(pitchError);
    }
    const mean = (list) => list.reduce((sum, value) => sum + value, 0) / list.length;
    assert.ok(mean(yawErrors) < 4 && mean(pitchErrors) < 4);
});

test("14. Tanpa titik wajah lengkap, arah kepala tidak dinilai", () => {
    const { yaw, pitch, roll } = load().estimateHeadPose({ boundingBox: { xCenter: 0.9, yCenter: 0.9 }, landmarks: [] });
    assert.deepEqual([yaw, pitch, roll], [0, 0, 0]);
});
