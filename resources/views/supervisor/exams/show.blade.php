{{-- Supervisor: Exam Details --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $exam->title }}
            </h2>
            <div class="space-x-3">
                <a href="{{ route('supervisor.monitor.exam', $exam) }}" 
                   class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm transition">
                    Monitor
                </a>
                <a href="{{ route('supervisor.exams.edit', $exam) }}" 
                   class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm transition">
                    Edit
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Exam Info -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                        <div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">Duration</div>
                            <div class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $exam->duration_minutes }} min</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">Questions</div>
                            <div class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $exam->questions->count() }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">Passing Score</div>
                            <div class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ $exam->passing_score }}%</div>
                        </div>
                        <div>
                            <div class="text-sm text-gray-500 dark:text-gray-400">Status</div>
                            <div class="text-lg font-semibold">
                                @if($exam->isAvailable())
                                    <span class="text-green-600 dark:text-green-400">Available Now</span>
                                @elseif($exam->available_from->isFuture())
                                    <span class="text-yellow-600 dark:text-yellow-400">Upcoming</span>
                                @else
                                    <span class="text-gray-600 dark:text-gray-400">Ended</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($exam->description)
                        <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-2">Description</div>
                            <p class="text-gray-900 dark:text-gray-100">{{ $exam->description }}</p>
                        </div>
                    @endif

                    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Availability Window</div>
                        <p class="text-gray-900 dark:text-gray-100">
                            {{ $exam->available_from->format('M d, Y H:i') }} — {{ $exam->available_until->format('M d, Y H:i') }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Questions -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Questions</h3>
                        <a href="{{ route('supervisor.exams.questions.create', $exam) }}" 
                           class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm transition">
                            + Add Question
                        </a>
                    </div>

                    @if($exam->questions->isEmpty())
                        <p class="text-gray-500 dark:text-gray-400 text-center py-8">No questions added yet.</p>
                    @else
                        <div class="space-y-4">
                            @foreach($exam->questions as $index => $question)
                                <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">
                                                Question {{ $index + 1 }} • {{ $question->points }} point(s)
                                            </div>
                                            <p class="text-gray-900 dark:text-gray-100 font-medium">{{ $question->question_text }}</p>
                                            <div class="mt-3 space-y-1">
                                                @foreach($question->options as $optIndex => $option)
                                                    <div class="text-sm {{ $optIndex === $question->correct_option ? 'text-green-600 dark:text-green-400 font-medium' : 'text-gray-600 dark:text-gray-400' }}">
                                                        {{ chr(65 + $optIndex) }}. {{ $option }}
                                                        @if($optIndex === $question->correct_option)
                                                            <span class="ml-1">✓</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                        <form action="{{ route('supervisor.exams.questions.destroy', [$exam, $question]) }}" method="POST" class="ml-4">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" onclick="return confirm('Delete this question?')"
                                                    class="text-red-600 hover:text-red-800 text-sm">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
