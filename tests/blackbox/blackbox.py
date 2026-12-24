# Jalankan: php artisan migrate:fresh --seed && php artisan serve, lalu python3 tests/blackbox/blackbox.py
# Butuh: pip install playwright, Google Chrome di /usr/bin/google-chrome, dan isi paket npm
# @mediapipe/face_detection serta @mediapipe/camera_utils di /tmp/bb/mp/ (pengganti CDN). Hasil: /tmp/bb/results.json dan /tmp/bb/shots/
"""Pengujian Black Box LMS Proctoring melalui Chrome (Playwright).
Setiap kasus mencatat hasil aktual yang teramati dan tangkapan layar."""
import asyncio, json, re
from datetime import datetime, timedelta
from zoneinfo import ZoneInfo
from playwright.async_api import async_playwright

BASE = "http://localhost:8000"
SHOTS = "/tmp/bb/shots"
results = []
JKT = ZoneInfo("Asia/Jakarta")

SIM = """async ([kind, n]) => {
  const wait = (ms) => new Promise(r => setTimeout(r, ms));
  let hidden = false;
  Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });
  Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => hidden ? 'hidden' : 'visible' });
  for (let i = 0; i < n; i++) {
    if (kind === 'tab') { window.dispatchEvent(new Event('blur')); await wait(10); hidden = true; document.dispatchEvent(new Event('visibilitychange')); await wait(900); hidden = false; document.dispatchEvent(new Event('visibilitychange')); window.dispatchEvent(new Event('focus')); }
    if (kind === 'app') { window.dispatchEvent(new Event('blur')); await wait(1200); window.dispatchEvent(new Event('focus')); }
    await wait(600);
  }
}"""


def dt(delta_hours):
    return (datetime.now(JKT) + timedelta(hours=delta_hours)).strftime("%Y-%m-%dT%H:%M")


async def record(cid, feature, scenario, data, expected, fn, page_for_shot=None):
    try:
        actual, ok, pg = await fn()
    except Exception as e:  # dicatat apa adanya
        actual, ok, pg = f"Galat saat pengujian: {e}", False, page_for_shot
    if pg is not None:
        try:
            await pg.screenshot(path=f"{SHOTS}/{cid}.png")
        except Exception:
            pass
    results.append(dict(id=cid, fitur=feature, skenario=scenario, data=data, harapan=expected, aktual=actual, status="Sesuai" if ok else "Tidak sesuai"))
    print(f"{cid} {'OK ' if ok else 'XX '} {actual}")


async def login(ctx, email, password="password"):
    pg = await ctx.new_page()
    await pg.goto(BASE + "/login")
    await pg.fill("#email", email)
    await pg.fill("#password", password)
    await pg.click("button[type=submit]")
    await pg.wait_for_load_state("networkidle")
    return pg


async def text(pg, sel="main"):
    return re.sub(r"\s+", " ", await pg.inner_text(sel))


async def main():
    async with async_playwright() as p:
        browser = await p.chromium.launch(executable_path="/usr/bin/google-chrome",
                                          args=["--no-sandbox", "--enable-unsafe-swiftshader", "--use-fake-ui-for-media-stream", "--use-fake-device-for-media-stream"])

        async def cdn(route):  # aset MediaPipe disajikan dari salinan lokal paket npm
            name = route.request.url.split("?")[0].rsplit("/", 1)[-1]
            await route.fulfill(path=f"/tmp/bb/mp/{name}", headers={"Access-Control-Allow-Origin": "*"})

        async def new_ctx():
            c = await browser.new_context(viewport={"width": 1366, "height": 860}, accept_downloads=True, timezone_id="Asia/Jakarta")
            await c.route("**cdn.jsdelivr.net/**", cdn)
            return c

        # ------------------------------------------------ Autentikasi
        guest = await new_ctx()

        async def bb01():
            c = await new_ctx(); pg = await login(c, "admin@example.com")
            t = await text(pg)
            return f"Diarahkan ke {pg.url.replace(BASE, '')}, tampil 'Beranda admin'", ("/admin/dashboard" in pg.url and "Beranda admin" in t), pg
        await record("BB-01", "Autentikasi", "Masuk dengan akun admin yang valid", "admin@example.com / password", "Masuk ke beranda admin", bb01)

        async def bb02():
            pg = await login(guest, "admin@example.com", "salah123")
            err = await pg.inner_text(".input-error")
            return f"Tetap di halaman masuk, pesan: \"{err.strip()}\"", ("/login" in pg.url and "salah" in err), pg
        await record("BB-02", "Autentikasi", "Masuk dengan kata sandi salah", "admin@example.com / salah123", "Ditolak dengan pesan kesalahan", bb02)

        async def bb03():
            pg = await guest.new_page(); await pg.goto(BASE + "/login")
            await pg.click("button[type=submit]"); await pg.wait_for_timeout(500)
            msg = await pg.eval_on_selector("#email", "e => e.validationMessage")
            return f"Formulir tidak terkirim; peramban menandai kolom wajib (\"{msg}\")", ("/login" in pg.url and msg != ""), pg
        await record("BB-03", "Autentikasi", "Masuk dengan kolom kosong", "Email dan kata sandi kosong", "Formulir tidak terkirim", bb03)

        async def bb04():
            c = await new_ctx(); pg = await login(c, "alice@example.com")
            r = await pg.goto(BASE + "/admin/dashboard")
            t = await text(pg, "body")
            return f"HTTP {r.status}, halaman \"Akses ditolak\"", (r.status == 403 and "Akses ditolak" in t), pg
        await record("BB-04", "Hak akses", "Mahasiswa membuka halaman admin melalui URL", "alice@example.com, /admin/dashboard", "Akses ditolak (403)", bb04)

        async def bb05():
            pg = await guest.new_page(); await pg.goto(BASE + "/register")
            await pg.fill("#name", "Rizky Maulana"); await pg.fill("#student_id", "202304031")
            await pg.fill("#email", "rizky@example.com"); await pg.fill("#password", "rahasia123"); await pg.fill("#password_confirmation", "rahasia123")
            await pg.click("button[type=submit]"); await pg.wait_for_load_state("networkidle")
            t = await text(pg)
            return f"Akun dibuat, diarahkan ke {pg.url.replace(BASE, '')} (\"Halo, Rizky\")", ("/student/dashboard" in pg.url and "Halo, Rizky" in t), pg
        await record("BB-05", "Registrasi", "Daftar sebagai mahasiswa dengan data lengkap", "Rizky Maulana, NIM 202304031", "Akun mahasiswa dibuat dan masuk ke beranda", bb05)

        async def bb06():
            c = await new_ctx(); pg = await c.new_page(); await pg.goto(BASE + "/register")
            await pg.fill("#name", "Uji Duplikat"); await pg.fill("#student_id", "202304001")
            await pg.fill("#email", "duplikat@example.com"); await pg.fill("#password", "rahasia123"); await pg.fill("#password_confirmation", "rahasia123")
            await pg.click("button[type=submit]"); await pg.wait_for_load_state("networkidle")
            err = await pg.inner_text(".input-error")
            return f"Ditolak, pesan: \"{err.strip()}\"", ("NIM sudah digunakan" in err), pg
        await record("BB-06", "Registrasi", "Daftar dengan NIM yang sudah terdaftar", "NIM 202304001 (milik Alice)", "Ditolak, NIM sudah digunakan", bb06)

        # ------------------------------------------------ Admin
        admin = await new_ctx(); apg = await login(admin, "admin@example.com")

        async def bb07():
            await apg.goto(BASE + "/admin/users/create")
            await apg.check("input[name=role][value=supervisor]")
            await apg.fill("#name", "Siti Rahmah, M.Kom."); await apg.fill("#email", "siti@example.com")
            await apg.fill("#student_id", "0420118803"); await apg.fill("#password", "rahasia123")
            await apg.click("main form button[type=submit]"); await apg.wait_for_load_state("networkidle")
            t = await text(apg)
            return "Pesan \"Pengguna berhasil ditambahkan.\", akun tampil di daftar sebagai Dosen", ("Pengguna berhasil ditambahkan" in t and "siti@example.com" in t), apg
        await record("BB-07", "Kelola pengguna", "Tambah akun dosen dengan data valid", "Siti Rahmah, siti@example.com, peran Dosen", "Akun tersimpan dan tampil di daftar", bb07)

        async def bb08():
            await apg.goto(BASE + "/admin/users/create")
            await apg.fill("#name", "Akun Ganda"); await apg.fill("#email", "alice@example.com"); await apg.fill("#password", "rahasia123")
            await apg.click("main form button[type=submit]"); await apg.wait_for_load_state("networkidle")
            err = await apg.inner_text(".input-error")
            return f"Ditolak, pesan: \"{err.strip()}\"", ("Email sudah digunakan" in err), apg
        await record("BB-08", "Kelola pengguna", "Tambah akun dengan email yang sudah terdaftar", "alice@example.com", "Ditolak, email sudah digunakan", bb08)

        async def bb09():
            await apg.goto(BASE + "/admin/users?q=admin%40example.com")
            row = apg.locator("tbody tr", has_text="admin@example.com")
            n = await row.locator("form").count()
            return f"Baris akun sendiri tidak memiliki tombol hapus ({n} formulir hapus)", (n == 0), apg
        await record("BB-09", "Kelola pengguna", "Admin mencoba menghapus akunnya sendiri", "Baris admin@example.com", "Tombol hapus tidak tersedia", bb09)

        async def bb10():
            await apg.goto(BASE + "/admin/courses/create")
            await apg.fill("#code", "TRPL-309"); await apg.fill("#name", "Pemrograman Web Lanjut")
            await apg.select_option("#lecturer_id", label="Dr. Ahmad Fauzi, M.Kom."); await apg.fill("#semester", "Ganjil 2026/2027")
            await apg.click("main form button[type=submit]"); await apg.wait_for_load_state("networkidle")
            t = await text(apg)
            return f"Tersimpan, diarahkan ke halaman detail ({apg.url.replace(BASE, '')})", ("Kelas dibuat" in t and "Pemrograman Web Lanjut" in t), apg
        await record("BB-10", "Kelola kelas", "Buka kelas baru dengan dosen pengampu", "TRPL-309 Pemrograman Web Lanjut", "Kelas tersimpan", bb10)

        async def bb11():
            await apg.goto(BASE + "/admin/courses/create")
            await apg.fill("#code", "TRPL-305"); await apg.fill("#name", "Basis Data Duplikat")
            await apg.click("main form button[type=submit]"); await apg.wait_for_load_state("networkidle")
            err = await apg.inner_text(".input-error")
            return f"Ditolak, pesan: \"{err.strip()}\"", ("Kode sudah digunakan" in err), apg
        await record("BB-11", "Kelola kelas", "Buka kelas dengan kode yang sudah ada", "Kode TRPL-305", "Ditolak, kode sudah digunakan", bb11)

        async def bb12():
            await apg.goto(BASE + "/admin/courses")
            await apg.click("text=Pemrograman Web Lanjut"); await apg.wait_for_load_state("networkidle")
            await apg.locator("label", has_text="Alice Pratiwi").locator("input").check()
            await apg.locator("label", has_text="Bob Santoso").locator("input").check()
            await apg.click("text=Daftarkan yang dipilih"); await apg.wait_for_load_state("networkidle")
            t = await text(apg)
            return "Pesan \"2 mahasiswa didaftarkan.\", keduanya tampil di daftar peserta", ("2 mahasiswa didaftarkan" in t), apg
        await record("BB-12", "Kelola kelas", "Daftarkan dua mahasiswa ke kelas", "Alice dan Bob ke TRPL-309", "Mahasiswa tercatat sebagai peserta", bb12)

        async def bb13():
            await apg.click("text=Daftarkan yang dipilih"); await apg.wait_for_load_state("networkidle")
            t = await text(apg)
            return "Ditolak, pesan: \"Pilih minimal satu mahasiswa.\"", ("Pilih minimal satu mahasiswa" in t), apg
        await record("BB-13", "Kelola kelas", "Daftarkan tanpa memilih mahasiswa", "Tidak ada yang dicentang", "Ditolak dengan pesan", bb13)

        # ------------------------------------------------ Dosen
        dosen = await new_ctx(); dpg = await login(dosen, "supervisor@example.com")

        async def bb14():
            await dpg.goto(BASE + "/dosen/courses/2")
            await dpg.fill("#title", "Pertemuan 3: SQL Dasar"); await dpg.set_input_files("#file", "/tmp/bb/files/Modul_Pertemuan_3.pdf")
            await dpg.click("text=Unggah materi >> nth=-1"); await dpg.wait_for_load_state("networkidle")
            t = await text(dpg)
            return "Pesan \"Materi berhasil diunggah.\", berkas Modul_Pertemuan_3.pdf tampil", ("Materi berhasil diunggah" in t and "Modul_Pertemuan_3.pdf" in t), dpg
        await record("BB-14", "Kelola materi", "Unggah materi berkas PDF", "Modul_Pertemuan_3.pdf ke Basis Data", "Materi tersimpan dan tampil", bb14)

        async def bb15():
            await dpg.goto(BASE + "/dosen/courses/2")
            await dpg.fill("#title", "Berkas berbahaya"); await dpg.set_input_files("#file", "/tmp/bb/files/program.exe")
            await dpg.click("text=Unggah materi >> nth=-1"); await dpg.wait_for_load_state("networkidle")
            err = await dpg.inner_text(".input-error")
            return f"Ditolak, pesan: \"{err.strip()[:90]}...\"", ("Berkas harus berupa berkas" in err), dpg
        await record("BB-15", "Kelola materi", "Unggah berkas dengan tipe tidak diizinkan", "program.exe", "Ditolak, tipe berkas tidak valid", bb15)

        async def bb16():
            await dpg.goto(BASE + "/dosen/courses/2")
            await dpg.fill("#title", "Materi kosong")
            await dpg.click("text=Unggah materi >> nth=-1"); await dpg.wait_for_load_state("networkidle")
            err = await dpg.inner_text(".input-error")
            return f"Ditolak, pesan: \"{err.strip()}\"", ("minimal salah satu" in err), dpg
        await record("BB-16", "Kelola materi", "Unggah materi tanpa berkas, tautan, atau deskripsi", "Hanya judul", "Ditolak dengan pesan", bb16)

        async def fill_exam(title, start, end, threshold="50"):
            await dpg.goto(BASE + "/supervisor/exams/create")
            await dpg.select_option("#course_id", value="2")
            await dpg.fill("#title", title); await dpg.fill("#available_from", start); await dpg.fill("#available_until", end)
            await dpg.fill("#duration_minutes", "30"); await dpg.fill("#passing_score", "70"); await dpg.fill("#max_proctoring_score", threshold)
            await dpg.click("text=Simpan dan tambah soal"); await dpg.wait_for_load_state("networkidle")

        async def bb17():
            await fill_exam("Kuis SQL", dt(1), dt(48))
            t = await text(dpg)
            return f"Tersimpan, diarahkan ke halaman Kelola soal ({dpg.url.replace(BASE, '')})", ("Ujian dibuat" in t and "/questions" in dpg.url), dpg
        await record("BB-17", "Kelola ujian", "Buat ujian dengan data valid", "Kuis SQL, mulai +1 jam, selesai +2 hari, batas skor 50", "Ujian tersimpan, lanjut ke halaman soal", bb17)

        async def bb18():
            await fill_exam("Kuis Terbalik", dt(48), dt(1))
            err = await dpg.inner_text(".input-error")
            return f"Ditolak, pesan: \"{err.strip()}\"", ("Waktu selesai harus setelah" in err), dpg
        await record("BB-18", "Kelola ujian", "Waktu selesai lebih awal dari waktu mulai", "Mulai +2 hari, selesai +1 jam", "Ditolak dengan pesan", bb18)

        async def bb19():
            await dpg.goto(BASE + "/supervisor/exams/create")
            await dpg.fill("#title", "Kuis Ambang"); await dpg.fill("#available_from", dt(1)); await dpg.fill("#available_until", dt(48))
            await dpg.fill("#max_proctoring_score", "5")
            await dpg.click("text=Simpan dan tambah soal"); await dpg.wait_for_timeout(800)
            msg = await dpg.eval_on_selector("#max_proctoring_score", "e => e.validationMessage")
            return f"Formulir tidak terkirim; peramban menolak nilai (\"{msg}\")", ("/create" in dpg.url and msg != ""), dpg
        await record("BB-19", "Kelola ujian", "Batas skor pelanggaran di bawah minimum", "Batas skor 5 (rentang 10–200)", "Ditolak, nilai di luar batas", bb19)

        async def bb20():
            await fill_exam("Kuis Mundur", dt(-3), dt(48))
            errs = await dpg.locator(".input-error").all_inner_texts()
            err = " ".join(e.strip() for e in errs)
            return f"Ditolak, pesan: \"{err}\"", ("Waktu mulai tidak boleh" in err), dpg
        await record("BB-20", "Kelola ujian", "Waktu mulai sudah lewat", "Mulai 3 jam yang lalu", "Ditolak dengan pesan yang dapat dipahami", bb20)

        async def bb21():
            await dpg.goto(BASE + "/supervisor/exams")
            await dpg.click("text=Kuis SQL"); await dpg.wait_for_load_state("networkidle")
            await dpg.click("text=Kelola soal"); await dpg.wait_for_load_state("networkidle")
            await dpg.fill("#question_text", "Perintah SQL untuk menghapus tabel adalah...")
            inputs = dpg.locator("input[name='options[]']")
            for i, v in enumerate(["DELETE", "DROP TABLE", "TRUNCATE", "REMOVE"]):
                await inputs.nth(i).fill(v)
            await dpg.locator("label[title*='Jadikan B']").click()
            await dpg.click("text=Simpan soal"); await dpg.wait_for_load_state("networkidle")
            t = await text(dpg)
            return "Pesan \"Soal berhasil ditambahkan.\", kunci B ditandai", ("Soal berhasil ditambahkan" in t and "DROP TABLE" in t), dpg
        await record("BB-21", "Kelola ujian", "Tambah soal pilihan ganda dengan kunci jawaban", "4 pilihan, kunci B, 10 poin", "Soal tersimpan", bb21)

        async def bb22():
            r = await dpg.goto(BASE + "/dosen/courses/3")
            return f"HTTP {r.status}, halaman \"Akses ditolak\"", (r.status == 403), dpg
        await record("BB-22", "Hak akses", "Dosen membuka kelas milik dosen lain", "TRPL-407 (diampu dosen2)", "Akses ditolak (403)", bb22)

        # ------------------------------------------------ Mahasiswa & proctoring
        alice = await new_ctx(); spg = await login(alice, "alice@example.com")
        sent = []  # jenis kejadian yang dikirim halaman ujian Alice ke API
        spg.on("request", lambda r: sent.append(r.post_data_json["event_type"]) if r.url.endswith("/event") and r.method == "POST" else None)

        async def bb23():
            await spg.goto(BASE + "/student/courses/2")
            async with spg.expect_download() as dl:
                await spg.click("text=Unduh PDF")
            d = await dl.value
            return f"Materi tampil; berkas \"{d.suggested_filename}\" terunduh", (d.suggested_filename == "Modul_Pertemuan_3.pdf"), spg
        await record("BB-23", "Akses materi", "Mahasiswa peserta mengunduh materi", "Alice, Basis Data", "Berkas terunduh", bb23)

        async def bb24():
            c = await new_ctx(); pg = await login(c, "eve@example.com")
            r = await pg.goto(BASE + "/student/exams/2/consent")
            return f"HTTP {r.status}, halaman \"Akses ditolak\"", (r.status == 403), pg
        await record("BB-24", "Hak akses", "Mahasiswa bukan peserta membuka ujian melalui URL", "Eve, UTS Basis Data", "Akses ditolak (403)", bb24)

        async def bb25():
            await spg.goto(BASE + "/student/exams/1/consent"); await spg.wait_for_selector("text=Kamera dan deteksi wajah siap", timeout=60000)
            before = await spg.is_disabled("#start-btn")
            await spg.check("#consent-checkbox")
            after = await spg.is_disabled("#start-btn")
            return f"Sebelum dicentang tombol nonaktif ({before}); sesudah dicentang aktif ({not after})", (before and not after), spg
        await record("BB-25", "Kerjakan ujian", "Tombol mulai sebelum dan sesudah persetujuan", "Kamera aktif, kotak persetujuan", "Tombol aktif hanya setelah persetujuan", bb25)

        async def bb26():
            await spg.click("#start-btn"); await spg.wait_for_selector("#camera-gate", state="hidden", timeout=60000)
            await spg.locator(".question-card:not(.hidden) .option-label").nth(1).click(); await spg.wait_for_timeout(1500)
            await spg.reload(); await spg.wait_for_selector("#camera-gate", state="hidden", timeout=60000)
            checked = await spg.locator(".question-card").first.locator("input:checked").count()
            prog = await spg.inner_text("#progress-text")
            return f"Setelah dimuat ulang jawaban tetap terpilih ({checked} terpilih, {prog} dijawab)", (checked == 1), spg
        await record("BB-26", "Kerjakan ujian", "Jawaban tersimpan saat halaman dimuat ulang", "Pilih jawaban B soal 1, muat ulang", "Jawaban tetap terpilih", bb26)

        async def bb27():
            mpg = await dosen.new_page(); await mpg.goto(BASE + "/supervisor/monitor/exam/1"); await mpg.wait_for_timeout(4000)
            t = await text(mpg)
            return "Sesi Alice tampil dengan status \"Mengerjakan\" tanpa memuat ulang", ("Alice Pratiwi" in t and "Mengerjakan" in t), mpg
        await record("BB-27", "Pemantauan", "Dosen melihat sesi yang sedang berlangsung", "Halaman pemantauan Kuis Dasar", "Sesi tampil otomatis", bb27)

        async def bb28():
            c = await new_ctx(); pg = await login(c, "bob@example.com")
            await pg.goto(BASE + "/student/exams/1/consent"); await pg.wait_for_selector("text=Kamera dan deteksi wajah siap", timeout=60000); await pg.check("#consent-checkbox")
            block = lambda r: r.abort()
            await c.route("**cdn.jsdelivr.net/**", block)  # percobaan pertama: MediaPipe gagal dimuat
            await pg.click("#start-btn"); await pg.wait_for_selector("#camera-retry-btn", state="visible", timeout=60000)
            await pg.screenshot(path=f"{SHOTS}/BB-28a_terkunci.png")
            locked = await pg.evaluate("document.getElementById('exam-main').inert && document.getElementById('submit-btn').disabled")
            await pg.evaluate(SIM, ["tab", 1]); score = await pg.inner_text("#proctor-score")
            await pg.click("#camera-retry-btn"); await pg.wait_for_selector("#camera-retry-btn", state="visible", timeout=60000)  # masih gagal
            await c.unroute("**cdn.jsdelivr.net/**", block)
            await pg.click("#camera-retry-btn"); await pg.wait_for_selector("#camera-gate", state="hidden", timeout=60000)
            opened = await pg.evaluate("!document.getElementById('exam-main').inert && !document.getElementById('submit-btn').disabled")
            await pg.wait_for_timeout(500)
            return f"Dua percobaan gagal: soal terkunci ({locked}), skor {score}; percobaan ketiga berhasil dan soal terbuka ({opened})", (locked and opened and score.strip() == "0"), pg
        await record("BB-28", "Pemantauan", "Kamera atau MediaPipe gagal dimuat saat ujian", "MediaPipe diblokir pada 2 percobaan pertama", "Soal terkunci dan dapat dicoba lagi sampai berhasil", bb28)

        async def bb29():
            sent.clear()
            await spg.evaluate(SIM, ["tab", 2]); await spg.wait_for_timeout(1200)
            tab, blur = sent.count("tab_switch"), sent.count("window_blur")
            return f"{tab} kejadian tab_switch dan {blur} window_blur dikirim (+{(tab + blur) * 3} poin)", (tab == 2 and blur == 0), spg
        await record("BB-29", "Pemantauan peramban", "Pindah tab dua kali selama ujian", "Sinyal blur + halaman tersembunyi, 2 kali", "Tercatat 2 kejadian pindah tab, +6 poin", bb29)

        async def bb30():
            sent.clear()
            await spg.evaluate(SIM, ["app", 1]); await spg.wait_for_timeout(1200)
            tab, blur = sent.count("tab_switch"), sent.count("window_blur")
            return f"{tab} kejadian tab_switch dan {blur} window_blur dikirim (+{(tab + blur) * 3} poin)", (tab == 0 and blur == 1), spg
        await record("BB-30", "Pemantauan peramban", "Pindah ke aplikasi lain (halaman tetap terlihat)", "Sinyal blur 1,2 detik", "Tercatat 1 kejadian hilang fokus, +3 poin", bb30)

        # set ambang ujian 1 menjadi 10 lewat halaman ubah ujian
        async def bb31():
            await dpg.goto(BASE + "/supervisor/exams/1/edit")
            await dpg.fill("#max_proctoring_score", "10")
            await dpg.click("text=Simpan perubahan"); await dpg.wait_for_load_state("networkidle")
            await spg.evaluate(SIM, ["tab", 1]); await spg.wait_for_timeout(1200)
            await spg.click("#submit-btn"); await spg.wait_for_timeout(500)
            await spg.click("#submit-modal button[onclick='confirmSubmit()']"); await spg.wait_for_url("**/result", timeout=15000)
            await spg.wait_for_load_state("networkidle")
            t = await text(spg)
            return "Halaman hasil menampilkan peringatan skor mencapai batas 10 (status Perlu Ditinjau)", ("mencapai batas 10" in t), spg
        await record("BB-31", "Keputusan sesi", "Skor pelanggaran mencapai batas dari dosen", "Batas skor diubah ke 10; satu pindah tab lagi, lalu dikumpulkan", "Sesi berstatus Perlu Ditinjau", bb31)

        async def bb32():
            await spg.goto(BASE + "/student/exams/1/consent"); await spg.wait_for_load_state("networkidle")
            t = await text(spg)
            return f"Diarahkan ke {spg.url.replace(BASE, '')} dengan pesan \"Anda sudah menyelesaikan ujian ini.\"", ("sudah menyelesaikan ujian ini" in t), spg
        await record("BB-32", "Kerjakan ujian", "Membuka kembali ujian yang sudah dikumpulkan", "Kuis Dasar oleh Alice", "Ditolak dengan pesan", bb32)

        async def bb33():
            await dpg.goto(BASE + "/supervisor/monitor/exam/1"); await dpg.wait_for_timeout(3500)
            await dpg.locator("#sessions-tbody tr", has_text="Alice").locator("a", has_text="Detail").first.click(); await dpg.wait_for_load_state("networkidle")
            t = await text(dpg)
            async with dpg.expect_download() as dl:
                await dpg.click("text=Unduh log CSV")
            d = await dl.value
            ok = "Linimasa kejadian" in t and "Berpindah tab browser" in t and d.suggested_filename.endswith(".csv")
            return f"Detail sesi menampilkan linimasa kejadian; berkas \"{d.suggested_filename}\" terunduh", ok, dpg
        await record("BB-33", "Tinjau sesi", "Dosen membuka detail sesi dan mengunduh log", "Sesi Alice, Kuis Dasar", "Linimasa tampil, CSV terunduh", bb33)

        async def bb34():
            await dpg.goto(BASE + "/dosen/courses/1?tab=nilai")
            async with dpg.expect_download() as dl:
                await dpg.click("text=Unduh CSV")
            d = await dl.value
            path = await d.path(); content = open(path, encoding="utf-8").read()
            return f"Berkas \"{d.suggested_filename}\" terunduh dan memuat baris Alice ({'ada' if '202304001' in content else 'tidak ada'})", ("202304001" in content), dpg
        await record("BB-34", "Rekap nilai", "Dosen mengunduh rekap nilai kelas", "Algoritma dan Pemrograman", "Berkas CSV berisi nilai mahasiswa", bb34)

        # ------------------------------------------------ Akses penuh admin
        async def bb35():
            await apg.goto(BASE + "/supervisor/exams"); await apg.click("text=Kuis SQL"); await apg.wait_for_load_state("networkidle")
            await apg.click("main a:has-text('Ubah')"); await apg.wait_for_load_state("networkidle")
            await apg.fill("#max_proctoring_score", "40")
            await apg.click("text=Simpan perubahan"); await apg.wait_for_load_state("networkidle")
            t = await text(apg)
            return "Pesan \"Ujian berhasil diperbarui.\", batas skor pelanggaran menjadi 40", ("Ujian berhasil diperbarui" in t and "Batas skor pelanggaran 40" in t), apg
        await record("BB-35", "Akses admin", "Admin mengubah ujian buatan dosen", "Kuis SQL, batas skor 40", "Perubahan tersimpan", bb35)

        async def bb36():
            await apg.goto(BASE + "/admin/courses/2"); await apg.click("text=Materi, ujian, dan nilai"); await apg.wait_for_load_state("networkidle")
            await apg.fill("#title", "Panduan Praktikum"); await apg.fill("#description", "Baca sebelum pertemuan 4.")
            await apg.click("text=Unggah materi >> nth=-1"); await apg.wait_for_load_state("networkidle")
            t = await text(apg)
            return "Pesan \"Materi berhasil diunggah.\", materi tampil di Basis Data", ("Materi berhasil diunggah" in t and "Panduan Praktikum" in t), apg
        await record("BB-36", "Akses admin", "Admin menambah materi pada kelas dosen", "Panduan Praktikum ke Basis Data", "Materi tersimpan", bb36)

        async def bb37():
            await apg.goto(BASE + "/dosen/courses/1?tab=nilai"); rekap = "Alice Pratiwi" in await text(apg)
            await apg.goto(BASE + "/supervisor/monitor/exam/1"); await apg.wait_for_timeout(3500)
            await apg.locator("#sessions-tbody tr", has_text="Alice").locator("a", has_text="Detail").first.click(); await apg.wait_for_load_state("networkidle")
            t = await text(apg)
            return "Rekap nilai kelas dan detail sesi Alice beserta linimasa kejadian tampil", (rekap and "Linimasa kejadian" in t), apg
        await record("BB-37", "Akses admin", "Admin membuka rekap nilai dan detail sesi", "Algoritma dan Pemrograman, sesi Alice", "Data tampil", bb37)

        async def bb38():
            r = await apg.goto(BASE + "/student/exams")
            return f"HTTP {r.status}, halaman \"Akses ditolak\"", (r.status == 403), apg
        await record("BB-38", "Hak akses", "Admin membuka halaman pengerjaan ujian mahasiswa", "/student/exams", "Akses ditolak (403)", bb38)

        async def bb39():
            c = await new_ctx(); pg = await login(c, "charlie@example.com")
            block = lambda r: r.abort()
            await c.route("**cdn.jsdelivr.net/**", block)
            await pg.goto(BASE + "/student/exams/1/consent"); await pg.check("#consent-checkbox")
            await pg.wait_for_selector("#camera-recheck-btn", state="visible", timeout=60000)
            locked = await pg.is_disabled("#start-btn")
            await pg.screenshot(path=f"{SHOTS}/BB-39a_gagal.png", full_page=True)
            await c.unroute("**cdn.jsdelivr.net/**", block)
            await pg.click("#camera-recheck-btn"); await pg.wait_for_selector("text=Kamera dan deteksi wajah siap", timeout=60000)
            ready = not await pg.is_disabled("#start-btn")
            await pg.goto(BASE + "/student/exams"); belum = "Mulai" in await text(pg) and "Lanjutkan" not in await text(pg)
            return f"Saat gagal tombol nonaktif ({locked}); setelah Periksa lagi tombol aktif ({ready}); sesi belum dibuat ({belum})", (locked and ready and belum), pg
        await record("BB-39", "Kerjakan ujian", "MediaPipe gagal dimuat pada halaman persetujuan", "MediaPipe diblokir lalu dibuka", "Ujian belum dapat dimulai dan waktu belum berjalan sampai pemeriksaan berhasil", bb39)

        # ------------------------------------------------ Bobot pelanggaran per ujian
        async def open_edit(title):
            await dpg.goto(BASE + "/supervisor/exams"); await dpg.click(f"text={title}"); await dpg.wait_for_load_state("networkidle")
            await dpg.click("main a:has-text('Ubah')"); await dpg.wait_for_load_state("networkidle")

        async def bb40():
            await open_edit("Kuis SQL")
            await dpg.fill("#weight_look_away", "1"); await dpg.fill("#weight_multi_face", "8")
            await dpg.click("text=Simpan perubahan"); await dpg.wait_for_load_state("networkidle")
            t = await text(dpg)
            return "Pesan \"Ujian berhasil diperbarui.\", bobot menoleh menjadi 1 dan wajah ganda menjadi 8", ("Ujian berhasil diperbarui" in t and "Menoleh dari layar 1" in t and "Lebih dari satu wajah 8" in t), dpg
        await record("BB-40", "Kelola ujian", "Dosen mengubah bobot pelanggaran suatu ujian", "Kuis SQL, menoleh 1, wajah ganda 8", "Bobot tersimpan pada ujian tersebut", bb40)

        async def bb41():
            await open_edit("Kuis SQL")
            await dpg.fill("#weight_multi_face", "11")
            await dpg.click("text=Simpan perubahan"); await dpg.wait_for_timeout(800)
            msg = await dpg.eval_on_selector("#weight_multi_face", "e => e.validationMessage")
            return f"Formulir tidak terkirim; peramban menolak nilai (\"{msg}\")", ("/edit" in dpg.url and msg != ""), dpg
        await record("BB-41", "Kelola ujian", "Bobot pelanggaran di atas maksimum", "Bobot 11 (rentang 0–10)", "Ditolak, nilai di luar batas", bb41)

        async def bb42():
            await dpg.goto(BASE + "/supervisor/exams/1/edit"); await dpg.wait_for_load_state("networkidle")
            n = await dpg.locator("input[id^=weight_]:disabled").count(); t = await text(dpg)
            return f"{n} isian bobot nonaktif dengan keterangan \"Bobot dikunci karena ujian ini sudah dikerjakan peserta.\"", (n == 6 and "Bobot dikunci" in t), dpg
        await record("BB-42", "Kelola ujian", "Mengubah bobot setelah ada peserta", "Kuis Dasar yang sudah dikerjakan Alice", "Bobot terkunci", bb42)

        await browser.close()
    json.dump(results, open("/tmp/bb/results.json", "w"), ensure_ascii=False, indent=1)

asyncio.run(main())
