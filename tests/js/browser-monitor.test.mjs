// Uji listener peramban pada resources/js/proctoring.js.
// Jalankan: node --test tests/js/
import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import vm from "node:vm";

const source = readFileSync(new URL("../../resources/js/proctoring.js", import.meta.url), "utf8");
const DELAY = 40; // jeda konfirmasi blur dipersingkat untuk pengujian
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

function setup() {
    const win = new EventTarget();
    const doc = new EventTarget();
    doc.hidden = false;
    doc.focused = true;
    doc.hasFocus = () => doc.focused;
    const context = { window: win, document: doc, console, setTimeout, clearTimeout, setInterval, clearInterval, Date, Math, JSON, Promise };
    win.window = win;
    vm.createContext(context);
    vm.runInContext(source, context);
    const Module = win.ProctoringModule;
    const m = new Module({ sessionId: 1, routes: {}, csrfToken: "x" });
    m.config.blurConfirmDelay = DELAY;
    const events = [];
    m.sendEvent = (type) => events.push(type);
    m.setupBrowserEventListeners();
    m.state.isRunning = true; // soal sudah terbuka

    const fire = {
        blur() { doc.focused = false; win.dispatchEvent(new Event("blur")); },
        focus() { doc.focused = true; win.dispatchEvent(new Event("focus")); },
        hide() { doc.hidden = true; doc.dispatchEvent(new Event("visibilitychange")); },
        show() { doc.hidden = false; doc.dispatchEvent(new Event("visibilitychange")); },
    };
    return { m, events, fire };
}

test("1. Pindah tab (urutan Chrome: blur lalu hidden) tercatat satu kali sebagai tab_switch", async () => {
    const { events, fire } = setup();
    fire.blur(); await wait(5); fire.hide(); await wait(DELAY * 2);
    assert.deepEqual(events, ["tab_switch"]);
});

test("2. Pindah tab (urutan hidden lalu blur) tercatat satu kali sebagai tab_switch", async () => {
    const { events, fire } = setup();
    fire.hide(); fire.blur(); await wait(DELAY * 2);
    assert.deepEqual(events, ["tab_switch"]);
});

test("3. Pindah ke aplikasi lain (halaman tetap terlihat) tercatat sebagai window_blur", async () => {
    const { events, fire } = setup();
    fire.blur(); await wait(DELAY * 2);
    assert.deepEqual(events, ["window_blur"]);
});

test("4. Fokus kembali sebelum jeda konfirmasi tidak dicatat", async () => {
    const { events, fire } = setup();
    fire.blur(); await wait(DELAY / 4); fire.focus(); await wait(DELAY * 2);
    assert.deepEqual(events, []);
});

test("5. Dua kali keluar-masuk menghasilkan dua kejadian terpisah", async () => {
    const { events, fire } = setup();
    fire.blur(); await wait(5); fire.hide(); await wait(DELAY * 2);
    fire.show(); fire.focus(); await wait(5);
    fire.blur(); await wait(DELAY * 2);
    assert.deepEqual(events, ["tab_switch", "window_blur"]);
});

test("6. Selama masih di luar, sinyal tambahan tidak menambah kejadian", async () => {
    const { events, fire } = setup();
    fire.blur(); await wait(DELAY * 2);   // pindah aplikasi -> window_blur
    fire.hide(); await wait(DELAY * 2);   // lalu jendela diminimalkan
    assert.deepEqual(events, ["window_blur"]);
});

test("7. Skor lokal bertambah sekali per episode", async () => {
    const { m, fire } = setup();
    fire.blur(); await wait(5); fire.hide(); await wait(DELAY * 2);
    assert.equal(m.state.currentScore, 3);
});

test("8. Selama soal terkunci karena kamera belum siap, sinyal peramban tidak dicatat", async () => {
    const { m, events, fire } = setup();
    m.state.isRunning = false;
    fire.blur(); await wait(5); fire.hide(); await wait(DELAY * 2);
    fire.show(); fire.focus(); fire.blur(); await wait(DELAY * 2);
    assert.deepEqual(events, []);
});
