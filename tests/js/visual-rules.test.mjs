// Uji aturan visual pada resources/js/proctoring.js dengan masukan sintetis.
// Setiap rangkaian: satu wajah normal pada 0 ms, lalu satu sampel tiap 200 ms.
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import vm from "node:vm";

const source = readFileSync(new URL("../../resources/js/proctoring.js", import.meta.url), "utf8");
const STEP = 200;

const face = (nx, ny) => ({
    boundingBox: { xCenter: 0.5, yCenter: 0.5, width: 0.3, height: 0.4 },
    landmarks: [{ x: 0.4, y: 0.4 }, { x: 0.6, y: 0.4 }, { x: nx, y: ny }, {}, {}, {}],
});
const NORMAL = [face(0.5, 0.5)];
const TURN_A = [face(0.8, 0.5)];
const TURN_B = [face(0.2, 0.5)];
const DOWN = [face(0.5, 0.75)];
const NONE = [];
const TWO = [face(0.5, 0.5), face(0.5, 0.5)];

/** Jalankan rangkaian [masukan, durasi ms] dan kembalikan kejadian serta skor. */
function run(...segments) {
    let now = 0;
    const win = new EventTarget();
    const doc = new EventTarget();
    doc.getElementById = () => null;
    doc.querySelector = () => null;
    const context = { window: win, document: doc, console, setTimeout, clearTimeout, setInterval, clearInterval, Date: { now: () => now }, Math, JSON, Promise, isNaN };
    vm.createContext(context);
    vm.runInContext(source, context);
    const m = new win.ProctoringModule({ sessionId: 1, routes: {}, csrfToken: "x" });
    const events = [];
    m.sendEvent = (type) => events.push(type);

    m.processDetectionResults({ detections: NORMAL });
    for (const [detections, duration] of segments) {
        for (let t = 0; t < duration; t += STEP) {
            now += STEP;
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
