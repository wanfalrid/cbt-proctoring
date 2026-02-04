{{-- Supervisor: Dashboard --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Supervisor Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Total Exams</div>
                        <div class="text-3xl font-bold text-gray-900 dark:text-gray-100">{{ $stats['total_exams'] }}</div>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Active Sessions</div>
                        <div class="text-3xl font-bold text-blue-600 dark:text-blue-400">{{ $stats['active_sessions'] }}</div>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Flagged Today</div>
                        <div class="text-3xl font-bold text-red-600 dark:text-red-400">{{ $stats['flagged_today'] }}</div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Active Sessions -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Active Sessions</h3>
                            @if($activeSessions->isNotEmpty())
                                <span class="flex h-3 w-3">
                                    <span class="animate-ping absolute inline-flex h-3 w-3 rounded-full bg-green-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                                </span>
                            @endif
                        </div>

                        @if($activeSessions->isEmpty())
                            <p class="text-gray-500 dark:text-gray-400 text-center py-8">No active sessions</p>
                        @else
                            <div class="space-y-3 max-h-96 overflow-y-auto">
                                @foreach($activeSessions as $session)
                                    <a href="{{ route('supervisor.monitor.session', $session) }}" 
                                       class="block p-4 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <div class="font-medium text-gray-900 dark:text-gray-100">
                                                    {{ $session->user->name }}
                                                </div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                                    {{ $session->exam->title }}
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-lg font-mono {{ $session->proctoring_score > 30 ? 'text-red-600' : ($session->proctoring_score > 15 ? 'text-yellow-600' : 'text-green-600') }}">
                                                    {{ $session->proctoring_score }}
                                                </div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                                    Score
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Recent Exams -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Your Exams</h3>
                            <a href="{{ route('supervisor.exams.create') }}" 
                               class="text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                                + Create New
                            </a>
                        </div>

                        @if($exams->isEmpty())
                            <div class="text-center py-8">
                                <p class="text-gray-500 dark:text-gray-400 mb-4">No exams created yet</p>
                                <a href="{{ route('supervisor.exams.create') }}" 
                                   class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                                    Create Your First Exam
                                </a>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach($exams as $exam)
                                    <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <a href="{{ route('supervisor.exams.show', $exam) }}" 
                                                   class="font-medium text-gray-900 dark:text-gray-100 hover:text-blue-600 dark:hover:text-blue-400">
                                                    {{ $exam->title }}
                                                </a>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">
                                                    {{ $exam->questions_count }} questions • {{ $exam->sessions_count }} sessions
                                                </div>
                                            </div>
                                            <div class="flex items-center space-x-2">
                                                @if($exam->active_sessions_count > 0)
                                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                        {{ $exam->active_sessions_count }} active
                                                    </span>
                                                @endif
                                                @if($exam->flagged_sessions_count > 0)
                                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                                                        {{ $exam->flagged_sessions_count }} flagged
                                                    </span>
                                                @endif
                                                <a href="{{ route('supervisor.monitor.exam', $exam) }}" 
                                                   class="text-sm text-blue-600 hover:text-blue-800 dark:text-blue-400">
                                                    Monitor →
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            
                            <div class="mt-4 text-center">
                                <a href="{{ route('supervisor.exams.index') }}" 
                                   class="text-sm text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200">
                                    View All Exams →
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
