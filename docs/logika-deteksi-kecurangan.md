# Logika Deteksi & Keputusan Kecurangan — CBT Proctoring

> Dokumen ini merangkum hasil penelusuran langsung terhadap kode sumber (bukan asumsi/dokumentasi terpisah) mengenai bagaimana sistem mendeteksi, mencatat, menggabungkan skor, dan mengambil keputusan terkait indikasi kecurangan selama ujian. Setiap klaim disertai referensi `file:baris`.

---

## 1. Log Per-Kejadian (Event-Level)

### 1a. Deteksi Computer Vision (head pose: yaw/pitch)

**File:** `resources/js/proctoring.js:29-33` (konfigurasi threshold) dan `resources/js/proctoring.js:423-512` (`checkViolations()`)

```js
yawThreshold: 25,           // derajat, ambang "menoleh"
pitchThreshold: 20,         // derajat, ambang "menunduk"
faceMissingTimeout: 2000,   // ms sebelum wajah hilang ditandai
lookAwayTimeout: 2000,      // ms sebelum menoleh ditandai
lookDownTimeout: 3000,      // ms sebelum menunduk ditandai
```

Contoh logika pemicu `look_away` (`proctoring.js:462-482`):

```js
const lookAwayDuration = now - this.state.lastNormalYawTime;
if (
    Math.abs(this.state.yaw) > this.config.yawThreshold &&
    lookAwayDuration > this.config.lookAwayTimeout
) {
    status = "suspicious";
    if (!this.state.lookAwayEventSent) {
        this.state.lookAwayEventSent = true;
        this.state.currentScore += this.config.scores.lookAway;
        this.sendEvent("look_away", "warning", { yaw, duration_ms }, true);
    }
}
```

Event **tidak** dikirim hanya karena sudut sesaat melewati ambang — sistem mensyaratkan sudut **tetap** di luar ambang selama durasi timeout (debounce), dan event hanya dikirim **sekali per episode** (di-reset saat sudut kembali normal, flag `*EventSent`).

**Catatan metodologis penting:** `yaw`/`pitch` **bukan** hasil head-pose-estimation 3D penuh (mis. solvePnP). Sistem menghitungnya secara geometris dari posisi bounding box wajah relatif ke pusat frame, dengan penghalusan opsional dari landmark mata/hidung jika tersedia (`estimateHeadPose()`, `proctoring.js:348-418`). `roll` **dihitung tapi tidak pernah dipakai sebagai pemicu pelanggaran** — hanya tersimpan sebagai data log mentah.

### 1b. Deteksi perpindahan tab (Page Visibility API)

**File:** `resources/js/proctoring.js:517-536` (`setupBrowserEventListeners()`)

```js
document.addEventListener("visibilitychange", () => {
    if (document.hidden) {
        this.state.currentScore += this.config.scores.tabSwitch;
        this.sendEvent("tab_switch", "warning", { hidden: true }, true);
    }
});

window.addEventListener("blur", () => {
    this.sendEvent("window_blur", "warning", null, true);
});
```

`tab_switch` dan `window_blur` **tidak memakai timeout/debounce** — langsung terkirim begitu event browser terpicu.

---

## 2. Penggabungan Skor (Skor Kecurangan Gabungan)

Tidak ada "penggabungan" dengan formula kompleks. Kedua lapisan (CV dan Browser) memakai **satu tabel bobot flat yang sama** dan **dijumlahkan langsung (SUM)**.

**Sumber kebenaran server-side:** `app/Models/ProctoringEvent.php:35-47`

```php
public const SCORE_DELTAS = [
    self::TYPE_FACE_MISSING => 2,
    self::TYPE_MULTI_FACE   => 5,
    self::TYPE_LOOK_AWAY    => 2,
    self::TYPE_LOOK_DOWN    => 2,
    self::TYPE_TAB_SWITCH   => 3,
    self::TYPE_WINDOW_BLUR  => 3,
    // session_start/end, camera_error, connection_* = 0
];
```

**Akumulasi:** `app/Http/Controllers/Api/ProctoringController.php:172-180` (`storeEvent`)

```php
$validated['score_delta'] = ProctoringEvent::getScoreDelta($validated['event_type']);
$event = ProctoringEvent::create($validated);

if ($event->isViolation()) {
    $session->increment('proctoring_score', $validated['score_delta']);
}
```

Rumus persis: **`proctoring_score = Σ score_delta`** dari seluruh event yang lolos `isViolation()` (`ProctoringEvent.php:116-126` — hanya 6 tipe: `face_missing`, `multi_face`, `look_away`, `look_down`, `tab_switch`, `window_blur`; event non-pelanggaran seperti `session_start`/`connection_lost` dikecualikan).

### Tabel bobot per jenis kejadian

| Jenis Event | Skor | Sumber |
|---|---|---|
| `look_away` (menoleh) | +2 | CV |
| `look_down` (menunduk) | +2 | CV |
| `face_missing` (wajah hilang) | +2 | CV |
| `tab_switch` (pindah tab) | +3 | Browser |
| `window_blur` (jendela kehilangan fokus) | +3 | Browser |
| `multi_face` (wajah ganda) | +5 | CV |

1x pindah tab (3 poin) dihitung **1,5× lebih berat** dari 1x menoleh (2 poin); wajah ganda (5 poin) adalah yang terberat. Namun ini **bukan hasil algoritma/pembobotan dinamis** — murni konstanta tetap yang di-hardcode. Tidak ada pembobotan berdasarkan frekuensi, durasi kumulatif, atau kombinasi kejadian.

### Duplikasi jalur skor (catatan untuk bagian limitasi)

Skor dihitung **dua kali secara independen**:

1. **Client-side** (`proctoring.js:41-47`, `state.currentScore`) — untuk tampilan real-time siswa, dikirim sebagai bagian dari log periodik tiap 1 detik.
2. **Server-side** (`ProctoringEvent.php` + `increment()` di atas) — sumber kebenaran final.

Nilai `current_score` dari client hanya dipakai untuk memperbarui `proctoring_score` di **log telemetri periodik** (`ProctoringController.php:60-63`, hanya jika lebih tinggi dari nilai tersimpan). Skor final yang menentukan status akhir sesi berasal dari **akumulasi event-based di server**, bukan dari log periodik client. Kedua jalur ini bisa berbeda nilainya (mis. jika event gagal terkirim tapi log terkirim, atau sebaliknya).

---

## 3. Keputusan Akhir

**Ada threshold otomatis** — bukan murni "serahkan seluruhnya ke pengawas".

**File:** `app/Http/Controllers/ExamSessionController.php:289-302` (`finishSession`)

```php
private function finishSession(ExamSession $session): void
{
    $session->calculateScore();

    // Determine final status based on proctoring score
    $status = $session->isHighRisk() ? 'flagged' : 'completed';

    $session->update([
        'ended_at' => now(),
        'status' => $status,
        'score' => $session->score,
        'total_points' => $session->total_points,
    ]);
}
```

**Logika threshold:** `app/Models/ExamSession.php:157-160`

```php
public function isHighRisk(): bool
{
    return $this->proctoring_score >= ($this->exam->max_proctoring_score ?? 50);
}
```

Nilai `max_proctoring_score` **bukan konstanta global tunggal** — kolom **per-exam** (`exams.max_proctoring_score`), default **50** (`database/migrations/2024_01_01_000004_create_exams_table.php:27`), diatur bebas oleh supervisor saat membuat/mengedit ujian dalam rentang **10–200** (`app/Http/Controllers/ExamController.php:53,106`; form di `resources/views/supervisor/exams/create.blade.php:86-93`).

### Sifat vonis: biner otomatis, tapi bukan vonis final "curang"

- Ada **vonis biner otomatis di level sistem**: `completed` vs `flagged`.
- Namun label di UI sengaja netral — **"Ditinjau"**, bukan "Terbukti Curang" (`resources/views/supervisor/monitor/session.blade.php:67-70`).
- Status `flagged` **tidak mengubah nilai ujian** — `score`/`total_points` dihitung terpisah murni dari jawaban di `ExamSession::calculateScore()` (`app/Models/ExamSession.php:118-140`), tidak dipengaruhi oleh `proctoring_score`.
- Sistem tetap menyediakan seluruh log kronologis, breakdown per kategori, dan snapshot kepada pengawas untuk keputusan manual — sistem **mengarahkan** perhatian pengawas, bukan menggantikannya sepenuhnya.

---

## 4. Output Akhir yang Dilihat Pengawas

Sumber: `resources/views/supervisor/monitor/session.blade.php`

| Bagian | Baris | Isi |
|---|---|---|
| Kartu status sesi | 56-73 | Badge warna: hijau "Aktif", abu "Selesai", merah "Ditinjau" (flagged) |
| Kartu skor pelanggaran | 100-112 | Angka `proctoring_score` dengan pewarnaan ambang **manual di UI** |
| Breakdown per kategori | 135-164 | Jumlah kejadian per `event_type` |
| Log pelanggaran kronologis | 167-210 | Severity dot, deskripsi, `+score_delta`, timestamp |
| Log telemetri mentah | 212-274 | Tabel per detik: waktu, yaw°, pitch°, status wajah, status (`normal`/`suspicious`/`high_risk`), dipaginasi |
| Ekspor | 9-12 | Tombol ekspor CSV (`route('supervisor.monitor.session.export', ...)`) |

**Ambang warna kartu skor** (`session.blade.php:104-107`):

```php
$score = $session->proctoring_score;
$scoreColor = $score > 30 ? 'text-rose-455 ...'
    : ($score > 15 ? 'text-amber-450 ...' : 'text-emerald-450 ...');
```

> ⚠️ Ambang warna ini (30/15) **tidak sinkron** dengan `max_proctoring_score` per-exam yang sebenarnya menentukan status `flagged`. Dua skema ambang berbeda ditampilkan berdampingan — berpotensi membingungkan pengawas, dan patut dibahas di bagian keterbatasan/rekomendasi perbaikan pada proposal.

### Skema data mentah

**`proctoring_logs`** (migration `2024_01_01_000007_create_proctoring_logs_table.php`) — 1 baris/detik per sesi aktif:
```
yaw, pitch, roll (float, nullable)
face_present, multi_face (boolean)
face_count (integer)
status (enum: normal | suspicious | high_risk)
current_score (integer)   -- skor berjalan versi client
connection_stable (boolean)
```

**`proctoring_events`** (migration `2024_01_01_000008_create_proctoring_events_table.php`) — 1 baris/kejadian:
```
event_type (enum: face_missing, multi_face, look_away, look_down,
                  tab_switch, window_blur, session_start, session_end,
                  camera_error, connection_lost, connection_restored)
severity (enum: info | warning | critical)
score_delta (integer)
duration_ms (integer, nullable)
metadata (json, nullable)
snapshot (text, nullable)  -- base64 JPEG, hanya untuk event dengan snapshot
```

---

## 5. Yang Belum Diimplementasikan (Eksplisit)

Bagian ini ditulis eksplisit sesuai instruksi agar tidak ada yang diasumsikan/dikarang dalam proposal:

- **Tidak ada pembobotan dinamis/adaptif** — seluruh bobot adalah konstanta statis di `SCORE_DELTAS`.
- **Tidak ada mekanisme penurunan skor** — skor hanya bertambah (`increment`), tidak pernah berkurang meski perilaku siswa membaik setelahnya.
- **Tidak ada agregasi lanjutan** seperti moving average, machine learning classifier, atau confidence scoring gabungan CV+Browser — murni penjumlahan linear per event.
- **`roll` (kemiringan kepala) dihitung tapi tidak pernah dipakai sebagai pemicu pelanggaran** apa pun — hanya tersimpan sebagai data log.
- **Ambang warna di kartu skor UI (30/15) tidak disinkronkan** dengan `max_proctoring_score` per-exam yang sebenarnya menentukan status `flagged`.
- **Tidak ada vonis final "curang" yang eksplisit** — sistem hanya menghasilkan status biner `completed`/`flagged` sebagai penanda prioritas review, dengan label UI netral ("Ditinjau"). Keputusan akhir soal kecurangan tetap berada di tangan pengawas/dosen berdasarkan log dan snapshot yang disediakan.

---

*Dokumen ini dihasilkan dari penelusuran langsung kode per 2026-07-17: `resources/js/proctoring.js`, `app/Models/ProctoringEvent.php`, `app/Models/ExamSession.php`, `app/Http/Controllers/Api/ProctoringController.php`, `app/Http/Controllers/ExamSessionController.php`, `resources/views/supervisor/monitor/session.blade.php`, dan migration terkait.*
