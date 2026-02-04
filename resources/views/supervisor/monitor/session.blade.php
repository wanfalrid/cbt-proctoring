{{-- Supervisor: Session Detail View --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Session Details: {{ $session->user->name }}
            </h2>
            <div class="flex items-center space-x-4">
                <a href="{{ route('supervisor.monitor.session.export', $session) }}" 
                   class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white rounded-lg text-sm transition">
                    Export CSV
                </a>
                <a href="{{ route('supervisor.monitor.exam', $session->exam) }}" 
                   class="text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">
                    ← Back to Monitor
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Session Overview -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                <!-- Student Info -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Student Information</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Name</dt>
                            <dd class="text-gray-900 dark:text-gray-100 font-medium">{{ $session->user->name }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Student ID</dt>
                            <dd class="text-gray-900 dark:text-gray-100">{{ $session->user->student_id ?? 'N/A' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Email</dt>
                            <dd class="text-gray-900 dark:text-gray-100">{{ $session->user->email }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">IP Address</dt>
                            <dd class="text-gray-900 dark:text-gray-100 font-mono text-xs">{{ $session->ip_address ?? 'N/A' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Session Info -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Session Information</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Status</dt>
                            <dd>
                                @if($session->status === 'in_progress')
                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Active</span>
                                @elseif($session->status === 'completed')
                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Completed</span>
                                @elseif($session->status === 'flagged')
                                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">Flagged</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Started</dt>
                            <dd class="text-gray-900 dark:text-gray-100">{{ $session->started_at->format('M d, H:i:s') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Ended</dt>
                            <dd class="text-gray-900 dark:text-gray-100">{{ $session->ended_at?->format('M d, H:i:s') ?? 'In Progress' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Exam Score</dt>
                            <dd class="text-gray-900 dark:text-gray-100 font-medium">
                                @if($session->score !== null)
                                    {{ $session->score }}/{{ $session->total_points }} ({{ number_format($session->percentage_score, 1) }}%)
                                @else
                                    --
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                <!-- Proctoring Summary -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Proctoring Summary</h3>
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Score</dt>
                            <dd class="text-2xl font-bold {{ $session->proctoring_score > 30 ? 'text-red-600' : ($session->proctoring_score > 15 ? 'text-yellow-600' : 'text-green-600') }}">
                                {{ $session->proctoring_score }}
                            </dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Tab Switches</dt>
                            <dd class="text-gray-900 dark:text-gray-100">{{ $session->tab_switches }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Face Present Rate</dt>
                            <dd class="text-gray-900 dark:text-gray-100">{{ $stats['face_present_rate'] }}%</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Total Events</dt>
                            <dd class="text-gray-900 dark:text-gray-100">{{ $stats['total_events'] }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500 dark:text-gray-400">Violations</dt>
                            <dd class="text-red-600">{{ $stats['violation_events'] }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Events by Type -->
            @if(!empty($stats['events_by_type']))
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Events by Type</h3>
                    <div class="flex flex-wrap gap-4">
                        @foreach($stats['events_by_type'] as $type => $count)
                            <div class="px-4 py-2 rounded-lg bg-gray-100 dark:bg-gray-700">
                                <span class="text-sm text-gray-600 dark:text-gray-400">{{ str_replace('_', ' ', ucfirst($type)) }}</span>
                                <span class="ml-2 font-bold text-gray-900 dark:text-gray-100">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Proctoring Events -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Proctoring Events</h3>
                    @if($events->isEmpty())
                        <p class="text-gray-500 dark:text-gray-400 text-center py-4">No events recorded.</p>
                    @else
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            @foreach($events as $event)
                                <div class="flex items-center justify-between p-3 rounded-lg {{ $event->severity === 'critical' ? 'bg-red-50 dark:bg-red-900/20' : ($event->severity === 'warning' ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                                    <div class="flex items-center">
                                        @if($event->severity === 'critical')
                                            <span class="w-2 h-2 rounded-full bg-red-500 mr-3"></span>
                                        @elseif($event->severity === 'warning')
                                            <span class="w-2 h-2 rounded-full bg-yellow-500 mr-3"></span>
                                        @else
                                            <span class="w-2 h-2 rounded-full bg-gray-400 mr-3"></span>
                                        @endif
                                        <span class="text-sm text-gray-900 dark:text-gray-100">{{ $event->description }}</span>
                                    </div>
                                    <div class="flex items-center space-x-3 text-xs">
                                        @if($event->score_delta > 0)
                                            <span class="text-red-600">+{{ $event->score_delta }}</span>
                                        @endif
                                        <span class="text-gray-500 dark:text-gray-400">{{ $event->client_timestamp->format('H:i:s') }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Recent Proctoring Logs -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Recent Logs</h3>
                    @if($logs->isEmpty())
                        <p class="text-gray-500 dark:text-gray-400 text-center py-4">No logs recorded.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-xs">
                                <thead>
                                    <tr class="text-gray-500 dark:text-gray-400">
                                        <th class="text-left py-2">Time</th>
                                        <th class="text-left py-2">Yaw</th>
                                        <th class="text-left py-2">Pitch</th>
                                        <th class="text-left py-2">Face</th>
                                        <th class="text-left py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach($logs as $log)
                                        <tr class="text-gray-900 dark:text-gray-100">
                                            <td class="py-2 font-mono">{{ $log->client_timestamp->format('H:i:s') }}</td>
                                            <td class="py-2 font-mono">{{ $log->yaw ? number_format($log->yaw, 1) : '--' }}°</td>
                                            <td class="py-2 font-mono">{{ $log->pitch ? number_format($log->pitch, 1) : '--' }}°</td>
                                            <td class="py-2">
                                                @if($log->face_present)
                                                    <span class="text-green-600">✓</span>
                                                @else
                                                    <span class="text-red-600">✗</span>
                                                @endif
                                                @if($log->multi_face)
                                                    <span class="text-red-600 ml-1">({{ $log->face_count }})</span>
                                                @endif
                                            </td>
                                            <td class="py-2">
                                                <span class="px-2 py-0.5 rounded text-xs {{ $log->status === 'normal' ? 'bg-green-100 text-green-800' : ($log->status === 'suspicious' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') }}">
                                                    {{ $log->status }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-4">
                            {{ $logs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
