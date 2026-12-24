{{--
    Halaman pengerjaan ujian.
    PENTING: id, class (question-card, question-nav-btn, status-indicator, option-label),
    data-* dan handler onclick di halaman ini dipakai oleh resources/js/exam.js dan proctoring.js.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head', ['title' => $exam->title])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="no-select">
    <header class="sticky top-0 z-30 border-b border-line bg-surface">
        <div class="mx-auto flex max-w-[1320px] items-center gap-4 px-4 py-3 sm:px-6">
            <x-application-logo class="size-8 shrink-0" />
            <div class="min-w-0 flex-1">
                <div class="truncate font-serif text-[17px] font-semibold leading-tight">{{ $exam->title }}</div>
                <div class="truncate text-[13px] text-muted">{{ $exam->course?->name ?? 'Ujian umum' }}, {{ auth()->user()->name }}</div>
            </div>

            <div class="flex items-center gap-2 rounded-md border border-line px-3 py-1.5" title="Sisa waktu">
                <x-icon name="clock" class="text-muted" />
                <span class="sr-only">Sisa waktu</span>
                <span id="timer" class="text-xl font-semibold tabular-nums">--:--</span>
            </div>

            <div id="connection-status" class="hidden items-center gap-2 text-[13px] text-muted md:flex">
                <span id="connection-indicator" class="status-indicator status-normal"></span>
                <span>Tersambung</span>
            </div>

            <button id="submit-btn" type="button" onclick="submitExam()" class="btn btn-primary {{ $exam->is_guided_test ? 'hidden' : '' }}" disabled>Kumpulkan</button>
        </div>
    </header>

    {{-- Soal terkunci sampai kamera dan detektor wajah siap (dibuka oleh exam.js) --}}
    <div id="camera-gate" class="fixed inset-0 z-20 grid place-items-center bg-paper px-4">
        <div class="card w-full max-w-md p-6" aria-live="polite">
            <div id="camera-gate-loading">
                <h2 class="font-serif text-xl font-semibold">Menyiapkan kamera</h2>
                <p class="mt-3 text-muted">Soal akan terbuka setelah kamera dan deteksi wajah siap.</p>
            </div>
            <div id="camera-gate-failed" hidden>
                <h2 class="font-serif text-xl font-semibold">Kamera belum siap</h2>
                <p class="mt-3 text-muted">Izinkan akses kamera di peramban, tutup aplikasi lain yang memakai kamera, dan periksa koneksi internet. Waktu ujian tetap berjalan.</p>
                <button id="camera-retry-btn" type="button" class="btn btn-primary mt-6">Coba lagi</button>
            </div>
        </div>
    </div>

    <main id="exam-main" inert class="mx-auto grid max-w-[1320px] gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        {{-- Soal --}}
        <section id="questions-container" class="min-w-0">
            @if ($exam->is_guided_test)
                @include('student.exams._guided-panel')
            @endif
            @foreach ($questions as $index => $question)
                <article class="question-card card {{ $index > 0 ? 'hidden' : '' }}"
                         data-question-index="{{ $index }}"
                         data-question-id="{{ $question->id }}">
                    <div class="flex items-center justify-between border-b border-line px-6 py-3 text-sm text-muted">
                        <span>Soal <strong class="font-semibold text-ink tabular-nums">{{ $index + 1 }}</strong> dari <span class="tabular-nums">{{ count($questions) }}</span></span>
                        <span class="tabular-nums">{{ $question->points }} poin</span>
                    </div>

                    <div class="px-6 py-7 sm:px-8">
                        <h2 class="text-lg leading-relaxed font-medium whitespace-pre-line sm:text-xl">{{ $question->question_text }}</h2>

                        @php
                            $options = $question->options;
                            if ($exam->shuffle_options) {
                                $shuffledIndices = range(0, count($options) - 1);
                                shuffle($shuffledIndices);
                            }
                        @endphp
                        <div class="mt-7 space-y-2.5" role="radiogroup" aria-label="Pilihan jawaban soal {{ $index + 1 }}">
                            @foreach ($options as $optIndex => $option)
                                @php
                                    $displayIndex = $exam->shuffle_options ? $shuffledIndices[$optIndex] : $optIndex;
                                    $displayOption = $options[$displayIndex];
                                @endphp
                                <label class="option-label flex cursor-pointer items-start gap-4 rounded-lg border border-line-strong bg-surface px-4 py-3.5 transition-colors hover:border-accent"
                                       data-question="{{ $question->id }}"
                                       data-option="{{ $displayIndex }}">
                                    <input type="radio"
                                           name="question_{{ $question->id }}"
                                           value="{{ $displayIndex }}"
                                           class="sr-only"
                                           onchange="saveAnswer({{ $question->id }}, {{ $displayIndex }})">
                                    <span class="option-letter flex size-8 shrink-0 items-center justify-center rounded-full border border-line-strong text-sm font-semibold text-muted">{{ chr(65 + $optIndex) }}</span>
                                    <span class="pt-1">{{ $displayOption }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex items-center justify-between border-t border-line px-6 py-4">
                        <button type="button" onclick="goToQuestion({{ $index - 1 }})" class="btn btn-ghost" @disabled($index === 0)>
                            <x-icon name="arrow-left" :size="16" /> Sebelumnya
                        </button>
                        @if ($index < count($questions) - 1)
                            <button type="button" onclick="goToQuestion({{ $index + 1 }})" class="btn btn-secondary">
                                Berikutnya <x-icon name="chevron-right" :size="16" />
                            </button>
                        @elseif (! $exam->is_guided_test)
                            <button type="button" onclick="submitExam()" class="btn btn-primary">Kumpulkan jawaban</button>
                        @endif
                    </div>
                </article>
            @endforeach
        </section>

        {{-- Panel samping --}}
        <aside class="space-y-4 lg:sticky lg:top-[4.75rem] lg:self-start">
            <section id="proctoring-panel" class="card overflow-hidden">
                <div class="relative aspect-[4/3] bg-ink">
                    <video id="proctoring-video" autoplay playsinline muted></video>
                </div>
                {{-- Pada uji terpandu, hasil deteksi disembunyikan agar tidak memengaruhi gerakan peserta --}}
                <div class="px-4 py-4 {{ $exam->is_guided_test ? 'hidden' : '' }}">
                    <div id="proctor-status" class="flex items-center gap-2.5 text-lg font-semibold" aria-live="polite">
                        <span class="status-indicator status-unknown"></span>
                        <span>Menyiapkan</span>
                    </div>
                    <dl class="mt-3 grid grid-cols-2 gap-3 border-t border-line pt-3 text-sm">
                        <div>
                            <dt class="text-[13px] text-muted">Wajah</dt>
                            <dd id="face-status" class="font-medium">-</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] text-muted">Skor pelanggaran</dt>
                            <dd class="font-medium tabular-nums"><span id="proctor-score">0</span><span class="text-faint"> / {{ $exam->max_proctoring_score }}</span></dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card">
                <div class="flex items-center justify-between border-b border-line px-4 py-3">
                    <h2 class="text-sm font-semibold">Daftar soal</h2>
                    <span class="text-[13px] text-muted"><span id="progress-text" class="font-semibold text-ink tabular-nums">0</span> / {{ count($questions) }} dijawab</span>
                </div>
                <div id="question-nav" class="grid grid-cols-5 gap-2 p-4">
                    @foreach ($questions as $index => $question)
                        <button type="button"
                                onclick="goToQuestion({{ $index }})"
                                class="question-nav-btn {{ $index === 0 ? 'is-current' : '' }}"
                                data-question="{{ $index }}"
                                data-id="{{ $question->id }}"
                                aria-label="Soal {{ $index + 1 }}">
                            {{ $index + 1 }}
                        </button>
                    @endforeach
                </div>
                <div class="flex gap-4 border-t border-line px-4 py-3 text-[12px] text-muted">
                    <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-accent"></span> Dijawab</span>
                    <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm border border-line-strong"></span> Belum</span>
                    <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm border-2 border-ink"></span> Dibuka</span>
                </div>
            </section>
        </aside>
    </main>

    {{-- Konfirmasi pengumpulan --}}
    <div id="submit-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="submit-title">
        <div class="absolute inset-0 bg-ink/50" onclick="hideSubmitModal()"></div>
        <div class="relative mx-auto mt-[18vh] w-[calc(100%-2rem)] max-w-md card p-6 shadow-xl">
            <h3 id="submit-title" class="font-serif text-xl font-semibold">Kumpulkan jawaban?</h3>
            <p class="mt-3 text-muted">
                Anda sudah menjawab <strong id="modal-answered" class="text-ink tabular-nums">0</strong> dari <strong class="text-ink tabular-nums">{{ count($questions) }}</strong> soal.
                Setelah dikumpulkan, jawaban tidak bisa diubah.
            </p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" onclick="hideSubmitModal()" class="btn btn-ghost">Kembali ke soal</button>
                <button type="button" onclick="confirmSubmit()" class="btn btn-primary">Kirim jawaban</button>
            </div>
        </div>
    </div>

    <script>
        window.examConfig = {
            sessionId: {{ $session->id }},
            examId: {{ $exam->id }},
            remainingTime: {{ $session->remaining_time }},
            totalQuestions: {{ count($questions) }},
            scoreWeights: @json($exam->scoreWeights()),
            csrfToken: '{{ csrf_token() }}',
            routes: {
                saveAnswer: '{{ route('student.exams.answer', $session) }}',
                submit: '{{ route('student.exams.submit', $session) }}',
                status: '{{ route('student.exams.status', $session) }}',
                proctoringLog: '{{ route('api.proctoring.log', $session) }}',
                proctoringLogBatch: '{{ route('api.proctoring.logs.batch', $session) }}',
                proctoringEvent: '{{ route('api.proctoring.event', $session) }}',
                proctoringEventBatch: '{{ route('api.proctoring.events.batch', $session) }}',
                heartbeat: '{{ route('api.proctoring.heartbeat', $session) }}',
                result: '{{ route('student.exams.result', $session) }}'
            },
            savedAnswers: @json($session->answers ?? []),
            @if ($exam->is_guided_test)
            guidedTest: {
                steps: @json(\App\Support\GuidedTest::clientSteps($session)),
                done: @json($session->guidedSteps->pluck('step_key')),
                route: '{{ route('student.exams.step', $session) }}'
            },
            @endif
        };
    </script>

    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/face_detection/face_detection.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
    @if ($exam->is_guided_test)
        @vite('resources/js/guided-test.js')
    @endif
    @vite(['resources/js/proctoring.js', 'resources/js/exam.js'])
</body>
</html>
