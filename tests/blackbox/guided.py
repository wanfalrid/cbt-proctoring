"""Uji ujung ke ujung Uji Terpandu: dosen membuat uji, peserta membuka link tanpa login, hasil keluar sendiri.

Kamera Chrome diganti video kepala 3D yang mengikuti jadwal aba-aba (klik mulai pada detik ke-20).
Jalankan: php artisan migrate:fresh --seed; php artisan serve;
          python3 tests/blackbox/guided.py VIDEO FOLDER_GAMBAR [teman|foto] [siap]
          siap = tekan "Saya siap" 1 detik setelah tiap aba-aba, videonya harus memakai masa tunggu 3 detik
"""
import asyncio
import sys

from playwright.async_api import async_playwright

BASE, VIDEO, OUT = "http://localhost:8000", sys.argv[1], sys.argv[2]
HELPER = sys.argv[3] if len(sys.argv) > 3 else "teman"
READY = "siap" in sys.argv[4:]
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
        link = await dosen.input_value("#link-0")

        ctx = await browser.new_context(viewport=view, timezone_id="Asia/Jakarta")
        await ctx.add_init_script(INIT)

        async def cdn(route):
            name = route.request.url.split("?")[0].rsplit("/", 1)[-1]
            await route.fulfill(path=f"/tmp/bb/mp/{name}", headers={"Access-Control-Allow-Origin": "*"})

        await ctx.route("**cdn.jsdelivr.net/**", cdn)
        page = await ctx.new_page()
        page.on("console", lambda m: m.type == "error" and print("console:", m.text))
        await page.goto(link)
        await page.wait_for_selector("text=Kamera dan deteksi wajah siap", timeout=60000)
        await page.fill("#name", "Budi Santoso")
        await page.fill("#laptop", "Asus Vivobook 14")
        for field, value in (("glasses", "0"), ("lighting", "terang"), ("distance", "normal"), ("helper", HELPER)):
            await page.click(f"label:has(input[name='{field}'][value='{value}'])")
        assert await page.is_disabled("#start-btn"), "Tombol aktif sebelum persetujuan"
        for box in await page.locator("#consent-form input[type=checkbox]").all():
            await box.check()
        await page.screenshot(path=f"{OUT}/3_persiapan.png", full_page=True)
        await page.click("#start-btn")
        await page.wait_for_selector("#camera-gate", state="hidden", timeout=60000)
        await page.screenshot(path=f"{OUT}/4_mulai.png")
        elapsed = await page.evaluate("Date.now() - window.__cam")
        await page.wait_for_timeout(LEAD * 1000 - elapsed)
        await page.click("#guided-start")
        if READY:
            await page.evaluate("""() => {
              const button = document.getElementById('guided-ready');
              new MutationObserver(() => { if (!button.hidden) setTimeout(() => button.click(), 1000); }).observe(button, { attributes: true, attributeFilter: ['hidden'] });
            }""")

        async def phase(name, cue):
            await page.wait_for_function(
                "([n, c]) => document.getElementById('guided-panel').dataset.phase === n && document.getElementById('guided-cue').textContent.includes(c)",
                arg=[name, cue], timeout=330000, polling=50)

        await page.mouse.wheel(0, 700)
        await page.wait_for_timeout(1500)
        await page.screenshot(path=f"{OUT}/4b_mengerjakan.png")
        await phase("prepare", "ke kiri")
        await page.wait_for_timeout(400 if READY else 2000)
        await page.screenshot(path=f"{OUT}/5_siap.png")
        await phase("go", "ke kiri")
        await page.wait_for_timeout(1500)
        await page.screenshot(path=f"{OUT}/6_sekarang.png")
        await phase("rest", "hadap layar")
        await page.wait_for_timeout(700)
        await page.screenshot(path=f"{OUT}/6b_berhenti.png")
        if HELPER == "foto":
            await phase("prepare", "Angkat foto di HP")
            await page.wait_for_timeout(400 if READY else 2000)
            await page.screenshot(path=f"{OUT}/6c_foto.png")
        for cue, tab in (("Buka tab", True), ("Buka jendela", False)):
            await phase("go", cue)
            await page.wait_for_timeout(700)
            await page.evaluate("(t) => window.__away(t, true)", tab)
            await page.wait_for_timeout(6500)
            await page.evaluate("(t) => window.__away(t, false)", tab)
        await page.wait_for_url("**/selesai", timeout=150000)
        await page.wait_for_selector("text=Satu pertanyaan terakhir")
        for value in await page.locator("input[type=radio][value='1']").all():
            await value.locator("xpath=..").click()
        await page.screenshot(path=f"{OUT}/8b_pertanyaan.png", full_page=True)
        await page.click("text=Selesai >> nth=-1")
        await page.wait_for_selector("text=P01")
        await page.screenshot(path=f"{OUT}/9_selesai.png")

        await dosen.reload()
        await dosen.screenshot(path=f"{OUT}/7_hasil.png", full_page=True)
        await dosen.click("text=Rincian")
        await dosen.wait_for_load_state("networkidle")
        await dosen.screenshot(path=f"{OUT}/8_rincian.png", full_page=True)
        for row in await dosen.locator("tbody tr").all():
            print(" | ".join(" ".join(c.split()) for c in (await row.locator("td").all_inner_texts())[:6]))
        await browser.close()


asyncio.run(main())
