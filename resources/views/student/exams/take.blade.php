{{-- Student: Main Exam Taking Interface with Proctoring --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $exam->title }} - CBT Proctoring</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #0b0f19;
        }

        /* Prevent text selection during exam */
        .no-select {
            user-select: none;
            -webkit-user-select: none;
        }
        
        .glow-blur {
            filter: blur(120px);
            opacity: 0.12;
        }
        
        #proctoring-video {
            width: 100%;
            transform: scaleX(-1); /* Mirror effect */
        }
        
        .status-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        
        .status-normal { background-color: #10b981; box-shadow: 0 0 8px #10b981; }
        .status-suspicious { background-color: #f59e0b; box-shadow: 0 0 8px #f59e0b; }
        .status-high-risk { background-color: #ef4444; box-shadow: 0 0 8px #ef4444; }
        .status-unknown { background-color: #6b7280; }
        
        /* Timer warning states */
        .timer-warning {
            color: #f59e0b;
            text-shadow: 0 0 10px rgba(245, 158, 11, 0.3);
        }
        .timer-critical {
            color: #ef4444;
            text-shadow: 0 0 10px rgba(239, 68, 68, 0.4);
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* Question navigation styles */
        .question-nav-btn {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.825rem;
            transition: all 0.2s ease;
            border: 1px solid rgba(30, 41, 59, 0.8);
            background-color: rgba(14, 19, 34, 0.4);
            color: #94a3b8;
            cursor: pointer;
        }

        .question-nav-btn:hover {
            background-color: rgba(14, 19, 34, 0.8);
            color: #ffffff;
            border-color: rgba(71, 85, 105, 0.6);
        }
        
        .question-nav-btn.answered {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
            border-color: rgba(16, 185, 129, 0.4) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);
        }
        
        .question-nav-btn.ring-blue-500 {
            box-shadow: 0 0 0 2px #0b0f19, 0 0 0 4px #6366f1 !important;
            border-color: transparent !important;
            color: #ffffff !important;
        }

        /* Option selected highlight */
        .option-label:has(input[type="radio"]:checked) {
            background-color: rgba(99, 102, 241, 0.08) !important;
            border-color: rgba(99, 102, 241, 0.4) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 15px rgba(99, 102, 241, 0.05);
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-200 min-h-screen relative overflow-x-hidden selection:bg-indigo-500 selection:text-white no-select">
    
    <!-- Background Glowing Orbs -->
    <div class="absolute top-[-10%] left-[-10%] w-[50%] h-[50%] rounded-full bg-indigo-650 glow-blur -z-10"></div>
    <div class="absolute bottom-[-10%] right-[-10%] w-[50%] h-[50%] rounded-full bg-violet-650 glow-blur -z-10"></div>
    <div class="absolute top-[40%] right-[10%] w-[35%] h-[35%] rounded-full bg-emerald-650 glow-blur -z-10 opacity-5"></div>

    <!-- Header Bar -->
    <header class="fixed top-0 left-0 right-0 bg-[#0e1322]/80 backdrop-blur border-b border-slate-800/80 z-50 shadow-lg shadow-black/10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex items-center justify-between">
            <div class="flex items-center space-x-3.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-550 flex items-center justify-center shadow-md shadow-indigo-600/20 text-white font-extrabold text-sm tracking-wider">
                    CBT
                </div>
                <h1 class="text-base font-extrabold text-white truncate max-w-xs md:max-w-md">
                    {{ $exam->title }}
                </h1>
            </div>
            
            <div class="flex items-center space-x-6">
                <!-- Timer -->
                <div class="flex items-center gap-2 bg-[#090d16]/60 border border-slate-800/60 rounded-xl px-4 py-1.5 shadow-inner">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div id="timer" class="text-lg font-mono font-black text-white leading-none">
                        --:--
                    </div>
                </div>
                
                <!-- Connection Status -->
                <div id="connection-status" class="hidden md:flex items-center gap-1.5 bg-[#090d16]/40 border border-slate-800/50 rounded-lg px-2.5 py-1 text-xs">
                    <span class="status-indicator status-normal" id="connection-indicator"></span>
                    <span class="text-slate-450 font-semibold">Online</span>
                </div>
                
                <!-- Submit Button -->
                <button id="submit-btn" onclick="submitExam()" 
                        class="px-4 py-2 bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-500 hover:to-red-500 text-white rounded-xl text-xs font-bold uppercase tracking-wider transition shadow-lg shadow-rose-600/10">
                    Selesai Ujian
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content Grid -->
    <main class="pt-24 pb-12 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Left Panel: Question Display Card (8 cols) -->
            <div class="lg:col-span-8 space-y-6">
                
                <!-- Questions Container -->
                <div id="questions-container">
                    @foreach($questions as $index => $question)
                        <div class="question-card bg-[#0e1322]/50 border border-slate-800/80 rounded-2xl shadow-xl p-6 md:p-8 backdrop-blur {{ $index > 0 ? 'hidden' : '' }}"
                             data-question-index="{{ $index }}"
                             data-question-id="{{ $question->id }}">
                            
                            <div class="flex items-center justify-between border-b border-slate-800/60 pb-4 mb-6">
                                <span class="text-xs font-semibold text-slate-400">
                                    Soal <strong class="text-white text-sm font-extrabold">{{ $index + 1 }}</strong> dari {{ count($questions) }}
                                </span>
                                @if($question->points > 1)
                                    <span class="px-2 py-0.5 bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 rounded-md text-[10px] font-extrabold uppercase tracking-wide">
                                        {{ $question->points }} Poin
                                    </span>
                                @endif
                            </div>
                            
                            <h2 class="text-lg font-bold text-white mb-8 leading-relaxed">
                                {{ $question->question_text }}
                            </h2>
                            
                            <div class="space-y-3.5">
                                @php
                                    $options = $question->options;
                                    if ($exam->shuffle_options) {
                                        $shuffledIndices = range(0, count($options) - 1);
                                        shuffle($shuffledIndices);
                                    }
                                @endphp
                                
                                @foreach($options as $optIndex => $option)
                                    @php
                                        $displayIndex = $exam->shuffle_options ? $shuffledIndices[$optIndex] : $optIndex;
                                        $displayOption = $options[$displayIndex];
                                    @endphp
                                    <label class="flex items-center p-4 border border-slate-800/80 bg-[#0e1322]/30 rounded-xl cursor-pointer hover:bg-[#0e1322]/60 hover:border-slate-700/80 transition duration-150 option-label group text-slate-300"
                                           data-question="{{ $question->id }}"
                                           data-option="{{ $displayIndex }}">
                                        <input type="radio" 
                                               name="question_{{ $question->id }}" 
                                               value="{{ $displayIndex }}"
                                               class="w-4 h-4 text-indigo-600 border-slate-800 bg-slate-950 focus:ring-indigo-500 focus:ring-offset-slate-950 rounded-full"
                                               onchange="saveAnswer({{ $question->id }}, {{ $displayIndex }})">
                                        <span class="ml-3.5 text-sm select-none font-medium leading-relaxed">
                                            <span class="font-extrabold text-slate-400 group-hover:text-white mr-1.5">{{ chr(65 + $optIndex) }}.</span>
                                            {{ $displayOption }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            
                            <!-- Question Navigation Action Buttons -->
                            <div class="flex justify-between items-center mt-10 pt-6 border-t border-slate-800/60">
                                <button type="button" 
                                        onclick="goToQuestion({{ $index - 1 }})"
                                        class="inline-flex items-center gap-1.5 px-4.5 py-2.5 border border-slate-800 hover:border-slate-750 bg-slate-900/50 hover:bg-slate-900 text-slate-400 hover:text-white rounded-xl text-sm font-semibold transition cursor-pointer select-none {{ $index === 0 ? 'invisible' : '' }}">
                                    <span>← Sebelumnya</span>
                                </button>
                                
                                @if($index < count($questions) - 1)
                                    <button type="button" 
                                            onclick="goToQuestion({{ $index + 1 }})"
                                            class="inline-flex items-center gap-1.5 px-6 py-2.5 bg-gradient-to-r from-indigo-650 to-violet-650 hover:from-indigo-600 hover:to-violet-600 text-white rounded-xl text-sm font-semibold transition hover:shadow-lg hover:shadow-indigo-600/10 cursor-pointer select-none">
                                        <span>Selanjutnya →</span>
                                    </button>
                                @else
                                    <button type="button" 
                                            onclick="submitExam()"
                                            class="inline-flex items-center gap-1.5 px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-550 hover:to-teal-550 text-white rounded-xl text-sm font-semibold transition hover:shadow-lg hover:shadow-emerald-600/10 cursor-pointer select-none">
                                        <span>Kirim Ujian ✓</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Right Panel: Proctoring & Navigation Sidebar (4 cols) -->
            <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                
                <!-- Webcam telemetry / Proctoring Card -->
                <div id="proctoring-panel" class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-4.5 backdrop-blur flex flex-col gap-4">
                    <h4 class="font-extrabold text-xs uppercase tracking-wider text-slate-400">Pengawasan AI</h4>
                    
                    <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-slate-950 border border-slate-850 shadow-inner flex items-center justify-center">
                        <!-- Camera Feed -->
                        <video id="proctoring-video" class="w-full h-full object-cover scale-x-[-1] z-10" autoplay playsinline muted></video>
                        
                        <!-- Scanning Grid Matrix Overlay -->
                        <div class="absolute inset-0 bg-[linear-gradient(rgba(99,102,241,0.02)_1px,transparent_1px),linear-gradient(90deg,rgba(99,102,241,0.02)_1px,transparent_1px)] bg-[size:8px_8px] z-20 pointer-events-none"></div>
                    </div>
                    
                    <div class="space-y-2 text-xs font-semibold text-slate-400">
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-800/40">
                            <span>Status AI:</span>
                            <span id="proctor-status" class="flex items-center text-slate-200">
                                <span class="status-indicator status-unknown"></span>
                                <span>Menghubungkan</span>
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-slate-800/40">
                            <span>Wajah:</span>
                            <span id="face-status" class="text-slate-200 font-bold">--</span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span>Poin Pelanggaran:</span>
                            <span id="proctor-score" class="font-mono font-black text-rose-450 bg-rose-500/10 border border-rose-500/20 px-2.5 py-0.5 rounded text-sm">0</span>
                        </div>
                    </div>
                </div>
                
                <!-- Question Navigation Card -->
                <div class="bg-[#0e1322]/50 border border-slate-800/80 shadow-xl rounded-2xl p-5 backdrop-blur space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="font-extrabold text-xs uppercase tracking-wider text-slate-400">Navigasi Soal</h4>
                        <div class="text-[11px] text-slate-455 font-semibold bg-[#090d16]/50 border border-slate-800 px-2 py-0.5 rounded">
                            Progres: <span id="progress-text" class="text-white font-extrabold">0</span> / {{ count($questions) }}
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-5 gap-2.5" id="question-nav">
                        @foreach($questions as $index => $question)
                            <button type="button" 
                                    onclick="goToQuestion({{ $index }})"
                                    class="question-nav-btn"
                                    data-question="{{ $index }}"
                                    data-id="{{ $question->id }}">
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                    
                    <div class="pt-2.5 border-t border-slate-800/60 flex items-center justify-between text-[10px] text-slate-500 font-semibold uppercase tracking-wider">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded bg-slate-900 border border-slate-800"></span>
                            <span>Belum</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded bg-emerald-500 border border-emerald-400/20"></span>
                            <span>Terjawab</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded ring-2 ring-indigo-500 ring-offset-2 ring-offset-slate-950 bg-slate-900"></span>
                            <span>Aktif</span>
                        </div>
                    </div>
                </div>
                
            </div>
            
        </div>
    </main>

    <!-- Submit Confirmation Modal -->
    <div id="submit-modal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 hidden flex items-center justify-center">
        <div class="bg-[#0e1322]/95 border border-slate-850/80 rounded-2xl shadow-2xl max-w-md w-full mx-4 p-6.5 text-slate-200">
            <h3 class="text-lg font-black text-white mb-3">Selesaikan Ujian Sekarang?</h3>
            <p class="text-xs text-slate-400 leading-relaxed mb-2">
                Anda telah menjawab <span id="modal-answered" class="font-extrabold text-white">0</span> dari <span class="font-extrabold text-white">{{ count($questions) }}</span> butir soal.
            </p>
            <p class="text-xs text-slate-400 leading-relaxed mb-6">
                Jawaban Anda akan segera dikunci dan tidak dapat diubah setelah Anda mengirim ujian ini.
            </p>
            <div class="flex justify-end gap-3 font-semibold text-xs uppercase tracking-wider">
                <button type="button" onclick="hideSubmitModal()" 
                        class="px-4 py-2.5 border border-slate-800 hover:border-slate-750 bg-slate-900/60 hover:bg-slate-900 text-slate-400 hover:text-white rounded-xl transition cursor-pointer">
                    Batal
                </button>
                <button type="button" onclick="confirmSubmit()" 
                        class="px-5 py-2.5 bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-500 hover:to-red-500 text-white rounded-xl transition shadow-lg shadow-rose-600/10 cursor-pointer">
                    Kirim & Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- Session Data -->
    <script>
        window.examConfig = {
            sessionId: {{ $session->id }},
            examId: {{ $exam->id }},
            remainingTime: {{ $session->remaining_time }},
            totalQuestions: {{ count($questions) }},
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
            savedAnswers: @json($session->answers ?? [])
        };
    </script>
    
    <!-- MediaPipe Face Detection -->
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/face_detection/face_detection.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@mediapipe/camera_utils/camera_utils.js" crossorigin="anonymous"></script>
    
    <!-- Proctoring Module -->
    @vite(['resources/js/proctoring.js', 'resources/js/exam.js'])
</body>
</html>
