{{-- Student: Consent Page Before Exam --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Exam Consent') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-4">
                        {{ $exam->title }}
                    </h3>

                    @if($exam->description)
                        <p class="text-gray-600 dark:text-gray-400 mb-6">
                            {{ $exam->description }}
                        </p>
                    @endif

                    <!-- Exam Info -->
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 mb-6">
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Exam Information</h4>
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="text-gray-500 dark:text-gray-400">Duration:</span>
                                <span class="ml-2 text-gray-900 dark:text-gray-100">{{ $exam->duration_minutes }} minutes</span>
                            </div>
                            <div>
                                <span class="text-gray-500 dark:text-gray-400">Questions:</span>
                                <span class="ml-2 text-gray-900 dark:text-gray-100">{{ $exam->questions()->count() }}</span>
                            </div>
                            <div>
                                <span class="text-gray-500 dark:text-gray-400">Passing Score:</span>
                                <span class="ml-2 text-gray-900 dark:text-gray-100">{{ $exam->passing_score }}%</span>
                            </div>
                            <div>
                                <span class="text-gray-500 dark:text-gray-400">Available Until:</span>
                                <span class="ml-2 text-gray-900 dark:text-gray-100">{{ $exam->available_until->format('M d, Y H:i') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Privacy Notice -->
                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4 mb-6">
                        <div class="flex">
                            <svg class="w-6 h-6 text-blue-600 dark:text-blue-400 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <div>
                                <h4 class="font-semibold text-blue-800 dark:text-blue-300 mb-2">Privacy & Proctoring Notice</h4>
                                <p class="text-sm text-blue-700 dark:text-blue-400 mb-2">
                                    This exam uses AI-powered proctoring to ensure academic integrity. Please read the following carefully:
                                </p>
                                <ul class="text-sm text-blue-700 dark:text-blue-400 list-disc list-inside space-y-1">
                                    <li><strong>Camera Access Required:</strong> Your webcam will be used during the exam.</li>
                                    <li><strong>No Video Recording:</strong> Video is processed locally in your browser and is <strong>NOT</strong> recorded or stored.</li>
                                    <li><strong>Local Processing:</strong> All AI face detection runs entirely in your browser.</li>
                                    <li><strong>Data Collected:</strong> Only numeric data (head position angles, face detection status) is sent to the server.</li>
                                    <li><strong>No Face Recognition:</strong> The system does not perform biometric identification.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Rules -->
                    <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4 mb-6">
                        <div class="flex">
                            <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <div>
                                <h4 class="font-semibold text-yellow-800 dark:text-yellow-300 mb-2">Exam Rules</h4>
                                <ul class="text-sm text-yellow-700 dark:text-yellow-400 list-disc list-inside space-y-1">
                                    <li>Keep your face visible to the camera throughout the exam.</li>
                                    <li>Do not switch browser tabs or windows during the exam.</li>
                                    <li>Do not look away from the screen for extended periods.</li>
                                    <li>Only one person should be visible in the camera frame.</li>
                                    <li>The exam will auto-submit when time expires.</li>
                                    <li>Refreshing the page will be tracked but your answers are saved.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Camera Test -->
                    <div class="mb-6">
                        <h4 class="font-semibold text-gray-900 dark:text-gray-100 mb-3">Camera Test</h4>
                        <div class="relative bg-gray-900 rounded-lg overflow-hidden" style="max-width: 320px;">
                            <video id="camera-test" autoplay playsinline muted class="w-full h-auto"></video>
                            <div id="camera-status" class="absolute bottom-2 left-2 px-2 py-1 rounded text-xs font-medium bg-gray-800 text-gray-300">
                                Checking camera...
                            </div>
                        </div>
                        <p id="camera-error" class="mt-2 text-sm text-red-600 dark:text-red-400 hidden"></p>
                    </div>

                    <!-- Consent Form -->
                    <form id="consent-form" action="{{ route('student.exams.start', $exam) }}" method="POST">
                        @csrf
                        <input type="hidden" name="camera_granted" id="camera-granted" value="0">

                        <div class="mb-6">
                            <label class="flex items-start">
                                <input type="checkbox" id="consent-checkbox" required 
                                       class="mt-1 rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                <span class="ml-3 text-sm text-gray-700 dark:text-gray-300">
                                    I understand and agree that this exam uses camera-based proctoring. I consent to have my camera processed locally for monitoring purposes. I understand that <strong>no video is recorded or stored</strong>, and only numeric behavioral data is collected.
                                </span>
                            </label>
                        </div>

                        <div class="flex items-center justify-between">
                            <a href="{{ route('student.exams.available') }}" 
                               class="text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">
                                ← Back to Exams
                            </a>
                            <button type="submit" id="start-btn" disabled
                                    class="px-6 py-3 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed text-white font-semibold rounded-lg transition">
                                Start Exam
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const video = document.getElementById('camera-test');
            const status = document.getElementById('camera-status');
            const errorEl = document.getElementById('camera-error');
            const consentCheckbox = document.getElementById('consent-checkbox');
            const startBtn = document.getElementById('start-btn');
            const cameraGrantedInput = document.getElementById('camera-granted');
            
            let cameraGranted = false;

            // Request camera access
            async function initCamera() {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: { width: 640, height: 480, facingMode: 'user' },
                        audio: false
                    });
                    
                    video.srcObject = stream;
                    cameraGranted = true;
                    cameraGrantedInput.value = '1';
                    status.textContent = 'Camera ready';
                    status.classList.remove('bg-gray-800', 'text-gray-300');
                    status.classList.add('bg-green-600', 'text-white');
                    updateStartButton();
                } catch (err) {
                    cameraGranted = false;
                    status.textContent = 'Camera denied';
                    status.classList.remove('bg-gray-800', 'text-gray-300');
                    status.classList.add('bg-red-600', 'text-white');
                    errorEl.textContent = 'Camera access is required for this exam. Please allow camera access and refresh the page.';
                    errorEl.classList.remove('hidden');
                }
            }

            function updateStartButton() {
                startBtn.disabled = !(cameraGranted && consentCheckbox.checked);
            }

            consentCheckbox.addEventListener('change', updateStartButton);

            // Stop camera when leaving page
            window.addEventListener('beforeunload', () => {
                if (video.srcObject) {
                    video.srcObject.getTracks().forEach(track => track.stop());
                }
            });

            initCamera();
        })();
    </script>
</x-app-layout>
