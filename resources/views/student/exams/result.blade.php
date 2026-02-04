{{-- Student: Exam Result Page --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Exam Result') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <!-- Result Card -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-2">
                        {{ $session->exam->title }}
                    </h3>
                    
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
                        Completed on {{ $session->ended_at?->format('F d, Y \a\t H:i') ?? 'N/A' }}
                    </p>

                    <!-- Score Display -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <!-- Exam Score -->
                        <div class="text-center p-6 rounded-lg {{ $session->percentage_score >= $session->exam->passing_score ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20' }}">
                            <div class="text-4xl font-bold {{ $session->percentage_score >= $session->exam->passing_score ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ number_format($session->percentage_score, 1) }}%
                            </div>
                            <div class="text-sm text-gray-600 dark:text-gray-400 mt-2">
                                {{ $session->score }} / {{ $session->total_points }} points
                            </div>
                            <div class="mt-2">
                                @if($session->percentage_score >= $session->exam->passing_score)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                        </svg>
                                        Passed
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                        </svg>
                                        Not Passed
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Session Status -->
                        <div class="text-center p-6 rounded-lg bg-gray-50 dark:bg-gray-700">
                            <div class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                Session Status
                            </div>
                            <div class="mt-2">
                                @if($session->status === 'completed')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                        Completed
                                    </span>
                                @elseif($session->status === 'flagged')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-800 dark:text-yellow-100">
                                        Flagged for Review
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-100">
                                        {{ ucfirst($session->status) }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Proctoring Score -->
                        <div class="text-center p-6 rounded-lg {{ $session->isHighRisk() ? 'bg-red-50 dark:bg-red-900/20' : 'bg-gray-50 dark:bg-gray-700' }}">
                            <div class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                                Proctoring Score
                            </div>
                            <div class="text-3xl font-bold mt-2 {{ $session->isHighRisk() ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                                {{ $session->proctoring_score }}
                            </div>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                                Threshold: {{ $session->exam->max_proctoring_score }}
                            </div>
                        </div>
                    </div>

                    <!-- Session Info -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg text-sm">
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">Started:</span>
                            <span class="ml-1 text-gray-900 dark:text-gray-100">{{ $session->started_at->format('H:i:s') }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">Ended:</span>
                            <span class="ml-1 text-gray-900 dark:text-gray-100">{{ $session->ended_at?->format('H:i:s') ?? 'N/A' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">Tab Switches:</span>
                            <span class="ml-1 text-gray-900 dark:text-gray-100">{{ $session->tab_switches }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400">Suspicious Events:</span>
                            <span class="ml-1 text-gray-900 dark:text-gray-100">{{ $session->suspicious_event_count }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Proctoring Events Summary -->
            @if($session->proctoringEvents->count() > 0)
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h4 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">
                            Proctoring Events
                        </h4>
                        <div class="space-y-2 max-h-64 overflow-y-auto">
                            @foreach($session->proctoringEvents as $event)
                                <div class="flex items-center justify-between p-3 rounded-lg {{ $event->severity === 'critical' ? 'bg-red-50 dark:bg-red-900/20' : ($event->severity === 'warning' ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                                    <div class="flex items-center">
                                        @if($event->severity === 'critical')
                                            <svg class="w-5 h-5 text-red-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                            </svg>
                                        @elseif($event->severity === 'warning')
                                            <svg class="w-5 h-5 text-yellow-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                            </svg>
                                        @else
                                            <svg class="w-5 h-5 text-gray-400 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                            </svg>
                                        @endif
                                        <span class="text-gray-900 dark:text-gray-100">{{ $event->description }}</span>
                                    </div>
                                    <div class="flex items-center space-x-4 text-sm">
                                        @if($event->score_delta > 0)
                                            <span class="text-red-600 dark:text-red-400">+{{ $event->score_delta }}</span>
                                        @endif
                                        <span class="text-gray-500 dark:text-gray-400">{{ $event->client_timestamp->format('H:i:s') }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Back Button -->
            <div class="text-center">
                <a href="{{ route('student.exams.available') }}" 
                   class="inline-flex items-center px-6 py-3 bg-gray-600 hover:bg-gray-700 text-white rounded-lg transition">
                    ← Back to Available Exams
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
