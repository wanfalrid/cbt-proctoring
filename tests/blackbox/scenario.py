"""Uji menyeluruh lapisan Computer Vision pada halaman ujian asli.

Kamera Chrome diganti berkas video berisi model kepala 3D dengan sudut yang diketahui.
Jalankan: php artisan migrate:fresh --seed; php artisan serve;
          python3 tests/blackbox/scenario.py /tmp/pose/skenario.y4m
Aset MediaPipe dibaca dari /tmp/bb/mp/ seperti pada blackbox.py.
"""
import asyncio
import collections
import sys
import time

from playwright.async_api import async_playwright

BASE = "http://localhost:8000"
VIDEO = sys.argv[1]
EXPECTED = {"look_away": 2, "look_down": 1, "face_missing": 1, "multi_face": 1}


async def run(browser, email, seconds=52):
    ctx = await browser.new_context(viewport={"width": 1320, "height": 850}, timezone_id="Asia/Jakarta")

    async def cdn(route):
        name = route.request.url.split("?")[0].rsplit("/", 1)[-1]
        await route.fulfill(path=f"/tmp/bb/mp/{name}", headers={"Access-Control-Allow-Origin": "*"})

    await ctx.route("**cdn.jsdelivr.net/**", cdn)
    page = await ctx.new_page()
    events, start = [], [0.0]

    def on_request(r):
        if r.method == "POST" and r.url.endswith("/event"):
            events.append((round(time.time() - start[0], 1), r.post_data_json["event_type"]))

    page.on("request", on_request)
    await page.goto(BASE + "/login")
    await page.fill("#email", email)
    await page.fill("#password", "password")
    await page.click("button[type=submit]")
    await page.wait_for_load_state("networkidle")
    await page.goto(BASE + "/student/exams/1/consent")
    await page.wait_for_selector("text=Kamera dan deteksi wajah siap", timeout=60000)
    await page.check("#consent-checkbox")
    start[0] = time.time()
    await page.click("#start-btn")
    await page.wait_for_selector("#camera-gate", state="hidden", timeout=60000)
    await page.wait_for_timeout(seconds * 1000)
    score = await page.inner_text("#proctor-score")
    await page.click("#submit-btn")
    await page.wait_for_timeout(400)
    await page.click("#submit-modal button[onclick='confirmSubmit()']")
    await page.wait_for_url("**/result", timeout=20000)
    await ctx.close()
    count = {k: v for k, v in collections.Counter(e for _, e in events).items() if k in EXPECTED}
    print(email, "skor", score.strip(), "SESUAI" if count == EXPECTED else "TIDAK SESUAI", count)
    print("  ", events)


async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(executable_path="/usr/bin/google-chrome", args=[
            "--no-sandbox", "--enable-unsafe-swiftshader", "--use-fake-ui-for-media-stream",
            "--use-fake-device-for-media-stream", f"--use-file-for-fake-video-capture={VIDEO}"])
        for email in ("alice@example.com", "bob@example.com", "charlie@example.com"):
            await run(browser, email)
        await browser.close()


asyncio.run(main())
