{{-- Student: Main Exam Taking Interface with Proctoring --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $exam->title }} - CBT Proctoring</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <style>
        /* Prevent text selection during exam */
        .no-select {
            user-select: none;
            -webkit-user-select: none;
        }
        
        /* Proctoring panel styles */
        #proctoring-panel {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1000;
            width: 200px;
        }
        
        #proctoring-video {
            width: 100%;
            border-radius: 8px;
            transform: scaleX(-1); /* Mirror effect */
        }
        
        .status-indicator {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        
        .status-normal { background-color: #10b981; }
        .status-suspicious { background-color: #f59e0b; }
        .status-high-risk { background-color: #ef4444; }
        .status-unknown { background-color: #6b7280; }
        
        /* Timer warning states */
        .timer-warning { color: #f59e0b; }
        .timer-critical { color: #ef4444; animation: pulse 1s infinite; }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* Question navigation */
        .question-nav-btn {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .question-nav-btn.answered {
            background-color: #10b981;
            color: white;
        }
        
        .question-nav-btn.current {
            ring: 2px;
            ring-color: #3b82f6;
        }
    </style>
</head>
<body class="font-sans antialiased bg-gray-100 dark:bg-gray-900 no-select">
    <!-- Header Bar -->
    <header class="fixed top-0 left-0 right-0 bg-white dark:bg-gray-800 shadow-sm z-50">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100 truncate max-w-md">
                    {{ $exam->title }}
                </h1>
            </div>
            
            <div class="flex items-center space-x-6">
                <!-- Timer -->
                <div id="timer" class="text-2xl font-mono font-bold text-gray-900 dark:text-gray-100">
                    --:--
                </div>
                
                <!-- Connection Status -->
                <div id="connection-status" class="flex items-center text-sm">
                    <span class="status-indicator status-normal" id="connection-indicator"></span>
                    <span class="text-gray-600 dark:text-gray-400">Online</span>
                </div>
                
                <!-- Submit Button -->
                <button id="submit-btn" onclick="submitExam()" 
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition">
                    Submit Exam
                </button>
            </div>
        </div>
    </header>

    <!-- Proctoring Panel (Top Right) -->
    <div id="proctoring-panel" class="bg-white dark:bg-gray-800 rounded-lg shadow-lg overflow-hidden">
        <video id="proctoring-video" autoplay playsinline muted></video>
        <div class="p-3 space-y-2 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-gray-600 dark:text-gray-400">Status:</span>
                <span id="proctor-status" class="flex items-center">
                    <span class="status-indicator status-unknown"></span>
                    <span>Initializing</span>
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600 dark:text-gray-400">Face:</span>
                <span id="face-status" class="text-gray-900 dark:text-gray-100">--</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-600 dark:text-gray-400">Score:</span>
                <span id="proctor-score" class="font-mono text-gray-900 dark:text-gray-100">0</span>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="pt-20 pb-8 px-4">
        <div class="max-w-4xl mx-auto mr-60">
            <!-- Question Navigation -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-4 mb-6">
                <div class="flex flex-wrap gap-2" id="question-nav">
                    @foreach($questions as $index => $question)
                        <button type="button" 
                                onclick="goToQuestion({{ $index }})"
                                class="question-nav-btn bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600"
                                data-question="{{ $index }}"
                                data-id="{{ $question->id }}">
                            {{ $index + 1 }}
                        </button>
                    @endforeach
                </div>
                <div class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                    Progress: <span id="progress-text">0</span> / {{ count($questions) }} answered
                </div>
            </div>

            <!-- Question Display -->
            <div id="questions-container">
                @foreach($questions as $index => $question)
                    <div class="question-card bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 mb-6 {{ $index > 0 ? 'hidden' : '' }}"
                         data-question-index="{{ $index }}"
                         data-question-id="{{ $question->id }}">
                        
                        <div class="mb-4">
                            <span class="text-sm text-gray-500 dark:text-gray-400">
                                Question {{ $index + 1 }} of {{ count($questions) }}
                                @if($question->points > 1)
                                    <span class="ml-2 px-2 py-1 bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 rounded text-xs">
                                        {{ $question->points }} points
                                    </span>
                                @endif
                            </span>
                        </div>
                        
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-6">
                            {{ $question->question_text }}
                        </h2>
                        
                        <div class="space-y-3">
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
                                <label class="flex items-center p-4 border border-gray-200 dark:border-gray-700 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition option-label"
                                       data-question="{{ $question->id }}"
                                       data-option="{{ $displayIndex }}">
                                    <input type="radio" 
                                           name="question_{{ $question->id }}" 
                                           value="{{ $displayIndex }}"
                                           class="w-4 h-4 text-blue-600 border-gray-300 focus:ring-blue-500"
                                           onchange="saveAnswer({{ $question->id }}, {{ $displayIndex }})">
                                    <span class="ml-3 text-gray-700 dark:text-gray-300">
                                        <span class="font-medium">{{ chr(65 + $optIndex) }}.</span>
                                        {{ $displayOption }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        
                        <!-- Question Navigation Buttons -->
                        <div class="flex justify-between mt-8">
                            <button type="button" 
                                    onclick="goToQuestion({{ $index - 1 }})"
                                    class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 {{ $index === 0 ? 'invisible' : '' }}">
                                ← Previous
                            </button>
                            
                            @if($index < count($questions) - 1)
                                <button type="button" 
                                        onclick="goToQuestion({{ $index + 1 }})"
                                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                                    Next →
                                </button>
                            @else
                                <button type="button" 
                                        onclick="submitExam()"
                                        class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg">
                                    Submit Exam
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </main>

    <!-- Submit Confirmation Modal -->
    <div id="submit-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full mx-4 p-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Submit Exam?</h3>
            <p class="text-gray-600 dark:text-gray-400 mb-2">
                You have answered <span id="modal-answered" class="font-bold">0</span> out of <span class="font-bold">{{ count($questions) }}</span> questions.
            </p>
            <p class="text-gray-600 dark:text-gray-400 mb-6">
                Once submitted, you cannot change your answers.
            </p>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="hideSubmitModal()" 
                        class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">
                    Cancel
                </button>
                <button type="button" onclick="confirmSubmit()" 
                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                    Submit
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
