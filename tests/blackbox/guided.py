"""Uji ujung ke ujung Uji Terpandu: dosen membuat uji, peserta menjalankannya, hasil keluar sendiri.

Kamera Chrome diganti video kepala 3D yang mengikuti jadwal aba-aba (klik mulai pada detik ke-20).
Jalankan: php artisan migrate:fresh --seed; php artisan serve;
          python3 tests/blackbox/guided.py /tmp/pose/guided.mjpeg /tmp/guided
"""
import asyncio
import sys

from playwright.async_api import async_playwright

BASE, VIDEO, OUT = "http://localhost:8000", sys.argv[1], sys.argv[2]
LEAD = 20
INIT = """(() => {
  const md = navigator.mediaDevices, original = md.getUserMedia.bind(md);
  md.getUserMedia = async (c) => { const s = await original(c); window.__cam ??= Date.now(); return s; };
  let hidden = false, focus = true;
  Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });
  document.hasFocus = () => focus;
  window.__away = (tab, on) => {
    focus = !on; window.dispatchEvent(new Event(on ? 'blur' : 'focus'));
    if (tab) { hidden = on; document.dispatchEvent(new Event('visibilitychange')); }
  };
})()"""


async def login(ctx, email):
    page = await ctx.new_page()
    await page.goto(BASE + "/login")
    await page.fill("#email", email)
    await page.fill("#password", "password")
    await page.click("button[type=submit]")
    await page.wait_for_load_state("networkidle")
    return page


async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(executable_path="/usr/bin/google-chrome", args=[
            "--no-sandbox", "--enable-unsafe-swiftshader", "--use-fake-ui-for-media-stream",
            "--use-fake-device-for-media-stream", f"--use-file-for-fake-video-capture={VIDEO}"])
        view = {"width": 1366, "height": 768}
        dosen_ctx = await browser.new_context(viewport=view, timezone_id="Asia/Jakarta")
        dosen = await login(dosen_ctx, "supervisor@example.com")
        await dosen.goto(BASE + "/supervisor/exams")
        await dosen.screenshot(path=f"{OUT}/1_daftar.png")
        await dosen.click("text=Buat uji terpandu")
        await dosen.wait_for_url("**/uji-terpandu/*")
        await dosen.screenshot(path=f"{OUT}/2_kosong.png")
        exam = dosen.url.rsplit("/", 1)[-1]

        ctx = await browser.new_context(viewport=view, timezone_id="Asia/Jakarta")
        await ctx.add_init_script(INIT)

        async def cdn(route):
            name = route.request.url.split("?")[0].rsplit("/", 1)[-1]
            await route.fulfill(path=f"/tmp/bb/mp/{name}", headers={"Access-Control-Allow-Origin": "*"})

        await ctx.route("**cdn.jsdelivr.net/**", cdn)
        page = await login(ctx, "alice@example.com")
        page.on("console", lambda m: m.type == "error" and print("console:", m.text))
        await page.goto(f"{BASE}/student/exams/{exam}/consent")
        await page.wait_for_selector("text=Kamera dan deteksi wajah siap", timeout=60000)
        await page.fill("#code", "P01")
        await page.select_option("#glasses", "0")
        await page.select_option("#lighting", "terang")
        await page.fill("#distance_cm", "60")
        await page.check("#consent-checkbox")
        await page.screenshot(path=f"{OUT}/3_persiapan.png", full_page=True)
        await page.click("#start-btn")
        await page.wait_for_selector("#camera-gate", state="hidden", timeout=60000)
        await page.screenshot(path=f"{OUT}/4_mulai.png")
        elapsed = await page.evaluate("Date.now() - window.__cam")
        await page.wait_for_timeout(LEAD * 1000 - elapsed)
        await page.click("#guided-start")

        async def phase(name, cue):
            await page.wait_for_function(
                "([n, c]) => document.getElementById('guided-panel').dataset.phase === n && document.getElementById('guided-cue').textContent.includes(c)",
                arg=[name, cue], timeout=330000, polling=50)

        await phase("prepare", "ke kiri")
        await page.wait_for_timeout(2000)
        await page.screenshot(path=f"{OUT}/5_siap.png")
        await phase("go", "ke kiri")
        await page.wait_for_timeout(1500)
        await page.screenshot(path=f"{OUT}/6_sekarang.png")
        for cue, tab in (("Buka tab", True), ("Buka jendela", False)):
            await phase("go", cue)
            await page.wait_for_timeout(700)
            await page.evaluate("(t) => window.__away(t, true)", tab)
            await page.wait_for_timeout(6500)
            await page.evaluate("(t) => window.__away(t, false)", tab)
        await page.wait_for_url("**/result", timeout=120000)

        await dosen.reload()
        await dosen.screenshot(path=f"{OUT}/7_hasil.png", full_page=True)
        await dosen.click("text=Rincian")
        await dosen.wait_for_load_state("networkidle")
        await dosen.screenshot(path=f"{OUT}/8_rincian.png", full_page=True)
        for row in await dosen.locator("tbody tr").all():
            print(" | ".join(" ".join(c.split()) for c in (await row.locator("td").all_inner_texts())[:5]))
        await browser.close()


asyncio.run(main())
