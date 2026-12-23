/**
 * Uji langkah pindah tab dan pindah aplikasi dengan fokus jendela asli (tanpa Playwright,
 * karena Playwright meniru fokus sehingga blur tidak pernah terjadi).
 * Jalankan: Chrome dengan --remote-debugging-port=9333 di layar yang punya pengelola jendela,
 *           lalu node tests/blackbox/guided-windows.mjs
 */
import { readFileSync } from "node:fs";
import { execSync } from "node:child_process";

const BASE = "http://localhost:8000";
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const targets = async () => (await fetch("http://127.0.0.1:9333/json")).json();
const ws = new WebSocket((await targets()).find((t) => t.type === "page").webSocketDebuggerUrl);
await new Promise((r) => (ws.onopen = r));
let id = 0;
const waiting = new Map();
const send = (method, params = {}) => new Promise((res) => { waiting.set(++id, res); ws.send(JSON.stringify({ id, method, params })); });
const events = [];
ws.onmessage = async ({ data }) => {
    const m = JSON.parse(data);
    if (m.id) return waiting.get(m.id)?.(m.result ?? m.error);
    if (m.method === "Fetch.requestPaused") {
        const { requestId, request } = m.params;
        const name = request.url.split("?")[0].split("/").pop();
        const type = name.endsWith(".wasm") ? "application/wasm" : "application/javascript";
        send("Fetch.fulfillRequest", { requestId, responseCode: 200, responseHeaders: [{ name: "Access-Control-Allow-Origin", value: "*" }, { name: "Content-Type", value: type }], body: readFileSync(`/tmp/bb/mp/${name}`).toString("base64") });
    }
    if (m.method === "Network.requestWillBeSent" && m.params.request.url.endsWith("/event")) events.push(JSON.parse(m.params.request.postData).event_type);
    if (m.method === "Page.javascriptDialogOpening") send("Page.handleJavaScriptDialog", { accept: true });
};
const js = async (expression) => (await send("Runtime.evaluate", { expression, awaitPromise: true, returnByValue: true })).result?.value;
const until = async (cond, ms = 60000) => { for (const t = Date.now(); Date.now() - t < ms; await sleep(100)) if (await js(cond).catch(() => 0)) return; throw new Error("Tidak tercapai: " + cond); };
const click = async (sel) => {
    const [x, y] = await js(`(() => { const e = document.querySelector('${sel}'); e.scrollIntoView({block:'center'}); const r = e.getBoundingClientRect(); return [r.x + r.width/2, r.y + r.height/2]; })()`);
    for (const type of ["mousePressed", "mouseReleased"]) await send("Input.dispatchMouseEvent", { type, x, y, button: "left", clickCount: 1 });
};
const go = async (url) => { await send("Page.navigate", { url }); await sleep(500); await until("document.readyState === 'complete'"); };
const login = async (email) => { await go(BASE + "/login"); await js(`email.value='${email}'; password.value='password'; email.form.submit()`); await sleep(1500); };

for (const d of ["Page", "Network", "Runtime"]) await send(d + ".enable");
await send("Fetch.enable", { patterns: [{ urlPattern: "*cdn.jsdelivr.net*" }] });
await login("supervisor@example.com");
await go(BASE + "/supervisor/exams");
await js("document.querySelector('form[action$=\"uji-terpandu\"]').submit()");
await until("location.pathname.includes('uji-terpandu/')");
const link = await js("document.getElementById('link-1').value"); // link uji coba
await js("document.querySelector('form[action$=\"logout\"]').submit()"); await sleep(1500);
await go(link);
await until("document.body.innerText.includes('Kamera dan deteksi wajah siap')");
await js("document.getElementById('name').value='Uji'; laptop.value='Uji'; document.querySelectorAll('#consent-form input[type=radio][value=\"0\"], #consent-form input[value=terang], #consent-form input[value=normal], #consent-form input[value=teman], #consent-form input[type=checkbox]').forEach((e) => e.click())");
await click("#start-btn");
await until("location.pathname.includes('/student/session/') && document.getElementById('camera-gate')?.hidden");
// Langkah sebelumnya dianggap sudah selesai agar uji langsung ke dua langkah ini
await js(`(async () => { let t = Date.now() - 600000; for (const s of window.examConfig.guidedTest.steps) { if (s.opens) break; await fetch(window.examConfig.guidedTest.route, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.examConfig.csrfToken, Accept: 'application/json' }, body: JSON.stringify({ step_key: s.key, started_ms: t, ended_ms: t + 1000 }) }); t += 20000; } })()`);
await send("Page.reload"); await sleep(1500);
await until("document.getElementById('camera-gate')?.hidden === true && document.getElementById('guided-start').textContent === 'Lanjutkan'");
await click("#guided-start");

let ok = true;
for (const [cue, expected] of [["Buka tab", "tab_switch"], ["Buka jendela", "window_blur"]]) {
    await until(`document.getElementById('guided-panel').dataset.phase === 'go' && document.getElementById('guided-cue').textContent.includes('${cue}')`);
    const before = events.length;
    await sleep(900);
    await click("#guided-open");
    await sleep(2000);
    const during = [await js("document.hidden"), await js("document.hasFocus()"), (await targets()).filter((t) => t.type === "page").length];
    try { execSync(`import -window root /tmp/guided/win_${expected}.png`); } catch { /* tangkapan layar opsional */ }
    await until("document.getElementById('guided-panel').dataset.phase !== 'go'", 15000);
    await sleep(1500);
    const after = [await js("document.hidden"), await js("document.hasFocus()"), (await targets()).filter((t) => t.type === "page").length];
    const got = events.slice(before);
    const pass = got.length === 1 && got[0] === expected && after[1] && after[2] === 1;
    ok &&= pass;
    console.log(expected, pass ? "SESUAI" : "TIDAK SESUAI", { got, during, after });
}
await until("location.pathname.endsWith('/selesai') && document.body.innerText.includes('Satu pertanyaan terakhir')", 120000);
console.log(ok ? "LULUS" : "GAGAL");
process.exit(ok ? 0 : 1);
