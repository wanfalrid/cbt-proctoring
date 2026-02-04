{{-- Supervisor: Monitor Exam Sessions --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Monitor: {{ $exam->title }}
            </h2>
            <div class="flex items-center space-x-4">
                <span id="live-indicator" class="flex items-center text-sm text-gray-600 dark:text-gray-400">
                    <span class="flex h-2 w-2 mr-2">
                        <span class="animate-ping absolute inline-flex h-2 w-2 rounded-full bg-green-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-green-500"></span>
                    </span>
                    Live
                </span>
                <a href="{{ route('supervisor.exams.show', $exam) }}" 
                   class="text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">
                    ← Back to Exam
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats -->
            <div class="grid grid-cols-4 gap-4 mb-6">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-4">
                    <div class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="stat-total">{{ $sessions->total() }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Total Sessions</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-4">
                    <div class="text-2xl font-bold text-green-600" id="stat-active">{{ $sessions->where('status', 'in_progress')->count() }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Active Now</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-4">
                    <div class="text-2xl font-bold text-blue-600" id="stat-completed">{{ $sessions->where('status', 'completed')->count() }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Completed</div>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-4">
                    <div class="text-2xl font-bold text-red-600" id="stat-flagged">{{ $sessions->where('status', 'flagged')->count() }}</div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Flagged</div>
                </div>
            </div>

            <!-- Sessions Table -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Sessions</h3>
                    
                    @if($sessions->isEmpty())
                        <p class="text-gray-500 dark:text-gray-400 text-center py-8">No sessions yet.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Student</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Progress</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Proctoring Score</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tab Switches</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Started</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700" id="sessions-tbody">
                                    @foreach($sessions as $session)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700" data-session-id="{{ $session->id }}">
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900 dark:text-gray-100">{{ $session->user->name }}</div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">{{ $session->user->student_id ?? $session->user->email }}</div>
                                            </td>
                                            <td class="px-4 py-3">
                                                @if($session->status === 'in_progress')
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100">
                                                        <span class="w-2 h-2 mr-1 rounded-full bg-green-500 animate-pulse"></span>
                                                        Active
                                                    </span>
                                                @elseif($session->status === 'completed')
                                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100">
                                                        Completed
                                                    </span>
                                                @elseif($session->status === 'flagged')
                                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-800 dark:text-red-100">
                                                        Flagged
                                                    </span>
                                                @else
                                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-600 dark:text-gray-100">
                                                        {{ ucfirst($session->status) }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-gray-900 dark:text-gray-100">
                                                {{ count($session->answers ?? []) }}/{{ $exam->questions->count() }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="font-mono {{ $session->proctoring_score > 30 ? 'text-red-600' : ($session->proctoring_score > 15 ? 'text-yellow-600' : 'text-green-600') }}">
                                                    {{ $session->proctoring_score }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-900 dark:text-gray-100">
                                                {{ $session->tab_switches }}
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                                {{ $session->started_at->format('H:i:s') }}
                                            </td>
                                            <td class="px-4 py-3 text-right space-x-2">
                                                <a href="{{ route('supervisor.monitor.session', $session) }}" 
                                                   class="text-blue-600 hover:text-blue-800 dark:text-blue-400 text-sm">
                                                    Details
                                                </a>
                                                <a href="{{ route('supervisor.monitor.session.export', $session) }}" 
                                                   class="text-gray-600 hover:text-gray-800 dark:text-gray-400 text-sm">
                                                    Export
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            {{ $sessions->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-refresh for active sessions
        let refreshInterval;
        
        function refreshData() {
            fetch('{{ route('supervisor.monitor.exam.live', $exam) }}')
                .then(response => response.json())
                .then(data => {
                    // Update stats would go here for live updates
                    console.log('Live data:', data);
                })
                .catch(err => console.error('Refresh error:', err));
        }

        // Refresh every 5 seconds if there are active sessions
        @if($sessions->where('status', 'in_progress')->count() > 0)
            refreshInterval = setInterval(refreshData, 5000);
        @endif

        // Clean up on page leave
        window.addEventListener('beforeunload', () => {
            if (refreshInterval) clearInterval(refreshInterval);
        });
    </script>
</x-app-layout>
