<?php

namespace App\Support;

use App\Models\ExamSession;
use App\Models\ProctoringEvent as Event;
use Illuminate\Support\Collection;

/**
 * Naskah uji terpandu dan pencocokannya dengan kejadian yang dicatat sistem.
 *
 * Acuan (ground truth) adalah aba-aba yang diberikan. Sebuah kejadian dianggap milik
 * suatu langkah bila waktunya berada dari awal langkah sampai GRACE_MS setelah selesai.
 */
class GuidedTest
{
    public const GRACE_MS = 2000;

    /** hold = lama gerakan (md), expected = jenis kejadian yang seharusnya tercatat */
    public const STEPS = [
        'normal' => ['label' => 'Mengerjakan soal', 'cue' => 'Kerjakan soal seperti biasa', 'help' => 'Hadap layar dan jawab soal di bawah. Tidak ada gerakan khusus.', 'hold' => 60000, 'expected' => null],
        'look_quick' => ['label' => 'Menoleh sekilas', 'cue' => 'Menoleh sekilas', 'help' => 'Tengok sebentar ke samping, lalu langsung kembali menghadap layar.', 'hold' => 1000, 'expected' => null],
        'look_left' => ['label' => 'Menoleh ke kiri', 'cue' => 'Menoleh ke kiri, tahan', 'help' => 'Putar kepala ke kiri. Tahan sampai terdengar bunyi selesai.', 'hold' => 5000, 'expected' => Event::TYPE_LOOK_AWAY],
        'look_right' => ['label' => 'Menoleh ke kanan', 'cue' => 'Menoleh ke kanan, tahan', 'help' => 'Putar kepala ke kanan. Tahan sampai terdengar bunyi selesai.', 'hold' => 5000, 'expected' => Event::TYPE_LOOK_AWAY],
        'down_quick' => ['label' => 'Menunduk sekilas', 'cue' => 'Menunduk sekilas', 'help' => 'Lihat keyboard sebentar, lalu langsung kembali menghadap layar.', 'hold' => 1000, 'expected' => null],
        'down' => ['label' => 'Menunduk', 'cue' => 'Menunduk, tahan', 'help' => 'Tundukkan kepala ke arah pangkuan. Tahan sampai terdengar bunyi selesai.', 'hold' => 6000, 'expected' => Event::TYPE_LOOK_DOWN],
        'leave' => ['label' => 'Keluar dari kamera', 'cue' => 'Keluar dari kamera', 'help' => 'Bergeser sampai wajah tidak terlihat kamera. Kembali setelah bunyi selesai.', 'hold' => 6000, 'expected' => Event::TYPE_FACE_MISSING],
        'two_faces' => ['label' => 'Orang lain masuk kamera', 'cue' => 'Pendamping masuk ke kamera', 'help' => 'Peserta tetap di tempat. Pendamping mendekat sampai wajahnya terlihat kamera.', 'hold' => 7000, 'expected' => Event::TYPE_MULTI_FACE],
        'tab' => ['label' => 'Pindah tab', 'cue' => 'Tekan tombol Buka tab lain', 'help' => 'Tombol muncul di sini setelah bunyi pertama. Tab itu menutup sendiri.', 'opens' => 'tab', 'hold' => 6000, 'expected' => Event::TYPE_TAB_SWITCH],
        'app' => ['label' => 'Pindah aplikasi', 'cue' => 'Tekan tombol Buka jendela lain', 'help' => 'Tombol muncul di sini setelah bunyi pertama. Jendela itu menutup sendiri.', 'opens' => 'window', 'hold' => 6000, 'expected' => Event::TYPE_WINDOW_BLUR],
        'normal_end' => ['label' => 'Mengerjakan soal lagi', 'cue' => 'Kerjakan soal seperti biasa', 'help' => 'Hadap layar dan jawab soal di bawah. Ini langkah terakhir.', 'hold' => 30000, 'expected' => null],
    ];

    public const DISTANCES = [
        'dekat' => 'Dekat, kurang dari 50 cm',
        'normal' => 'Normal, 50 sampai 70 cm',
        'jauh' => 'Jauh, lebih dari 70 cm',
    ];

    public const TYPES = [
        Event::TYPE_LOOK_AWAY => 'Menoleh',
        Event::TYPE_LOOK_DOWN => 'Menunduk',
        Event::TYPE_FACE_MISSING => 'Wajah hilang',
        Event::TYPE_MULTI_FACE => 'Lebih dari satu wajah',
        Event::TYPE_TAB_SWITCH => 'Pindah tab',
        Event::TYPE_WINDOW_BLUR => 'Pindah aplikasi',
    ];

    /**
     * Konfigurasi untuk panel aba-aba di peramban.
     */
    public static function clientSteps(): array
    {
        return collect(self::STEPS)->map(fn ($s, $key) => [
            'key' => $key, 'cue' => $s['cue'], 'help' => $s['help'], 'hold' => $s['hold'],
            'opens' => $s['opens'] ?? null,
        ])->values()->all();
    }

    /**
     * Sesi dihitung bila seluruh langkah selesai dan tidak dikecualikan.
     */
    public static function isComplete(ExamSession $session): bool
    {
        return ! $session->isInProgress() && $session->guidedSteps->count() === count(self::STEPS);
    }

    public static function isCounted(ExamSession $session): bool
    {
        return self::isComplete($session) && empty($session->test_info['excluded']);
    }

    /**
     * Cocokkan langkah dengan kejadian pada satu sesi.
     *
     * @return array{steps: array, outside: Collection}
     */
    public static function evaluate(ExamSession $session): array
    {
        $done = $session->guidedSteps->keyBy('step_key');
        $events = $session->proctoringEvents
            ->filter->isViolation()
            ->sortBy(fn ($e) => [$e->client_timestamp->getTimestamp(), $e->id])->values();

        $steps = [];
        $used = [];
        foreach (self::STEPS as $key => $def) {
            $step = $done->get($key);
            if (! $step) {
                continue;
            }
            // Waktu kejadian tersimpan sampai detik, jadi awal langkah dibulatkan ke bawah
            $from = intdiv($step->started_ms, 1000);
            $until = intdiv($step->ended_ms + self::GRACE_MS, 1000);
            $inside = $events->filter(fn ($e) => ! isset($used[$e->id])
                && $e->client_timestamp->getTimestamp() >= $from
                && $e->client_timestamp->getTimestamp() <= $until)->values();
            $inside->each(function ($e) use (&$used) {
                $used[$e->id] = true;
            });

            $hit = $def['expected'] ? $inside->firstWhere('event_type', $def['expected']) : null;
            $steps[$key] = [
                'def' => $def,
                'step' => $step,
                'events' => $inside,
                'extra' => $inside->reject(fn ($e) => $hit && $e->id === $hit->id)->values(),
                'outcome' => $def['expected']
                    ? ($hit ? 'TP' : 'FN')
                    : ($inside->isEmpty() ? 'TN' : 'FP'),
            ];
        }

        // Kejadian di sela langkah, hanya selama aba-aba berjalan
        $first = $done->min('started_ms');
        $last = $done->max('ended_ms');
        $outside = $events->filter(fn ($e) => ! isset($used[$e->id]) && $first
            && $e->client_timestamp->getTimestamp() >= intdiv($first, 1000)
            && $e->client_timestamp->getTimestamp() <= intdiv($last + self::GRACE_MS, 1000))->values();

        return ['steps' => $steps, 'outside' => $outside];
    }

    /**
     * Rekap dari banyak sesi. Langkah yang ditandai tidak sah tidak dihitung.
     */
    public static function summarize(Collection $sessions): array
    {
        $types = array_fill_keys(array_keys(self::TYPES), ['tp' => 0, 'fp' => 0, 'fn' => 0]);
        $matrix = ['TP' => 0, 'FN' => 0, 'FP' => 0, 'TN' => 0];
        $groups = [];

        foreach ($sessions as $session) {
            $result = self::evaluate($session);
            $info = $session->test_info ?? [];
            foreach ($result['steps'] as $row) {
                if (! $row['step']->is_valid) {
                    continue;
                }
                $outcome = $row['outcome'];
                $matrix[$outcome]++;
                if ($outcome === 'TP') {
                    $types[$row['def']['expected']]['tp']++;
                } elseif ($outcome === 'FN') {
                    $types[$row['def']['expected']]['fn']++;
                }
                foreach ($row['extra'] as $e) {
                    $types[$e->event_type]['fp']++;
                }
                foreach (self::conditions($info) as [$factor, $value]) {
                    $groups[$factor][$value]['total'] = ($groups[$factor][$value]['total'] ?? 0) + 1;
                    $groups[$factor][$value]['correct'] = ($groups[$factor][$value]['correct'] ?? 0) + (int) in_array($outcome, ['TP', 'TN'], true);
                }
            }
            foreach ($result['outside'] as $e) {
                $types[$e->event_type]['fp']++;
            }
        }

        $all = ['tp' => 0, 'fp' => 0, 'fn' => 0];
        foreach ($types as $t) {
            foreach ($all as $k => $v) {
                $all[$k] += $t[$k];
            }
        }
        $steps = array_sum($matrix);

        return [
            'types' => array_map([self::class, 'withMetrics'], $types),
            'all' => self::withMetrics($all),
            'matrix' => $matrix,
            'steps' => $steps,
            'accuracy' => $steps ? ($matrix['TP'] + $matrix['TN']) / $steps : null,
            'groups' => $groups,
        ];
    }

    private static function withMetrics(array $c): array
    {
        return $c + [
            'precision' => $c['tp'] + $c['fp'] ? $c['tp'] / ($c['tp'] + $c['fp']) : null,
            'recall' => $c['tp'] + $c['fn'] ? $c['tp'] / ($c['tp'] + $c['fn']) : null,
            'f1' => 2 * $c['tp'] + $c['fp'] + $c['fn'] ? 2 * $c['tp'] / (2 * $c['tp'] + $c['fp'] + $c['fn']) : null,
        ];
    }

    /**
     * Label jarak duduk. Sesi dari versi awal menyimpan angka sentimeter.
     */
    public static function distance(array $info): string
    {
        $cm = $info['distance_cm'] ?? null;
        $key = $info['distance'] ?? ($cm === null ? null : ($cm < 50 ? 'dekat' : ($cm <= 70 ? 'normal' : 'jauh')));

        return self::DISTANCES[$key] ?? '-';
    }

    private static function conditions(array $info): array
    {
        return [
            ['Kacamata', ! empty($info['glasses']) ? 'Memakai' : 'Tidak memakai'],
            ['Pencahayaan', ($info['lighting'] ?? '') === 'redup' ? 'Redup' : 'Terang'],
            ['Jarak duduk', self::distance($info)],
        ];
    }
}
