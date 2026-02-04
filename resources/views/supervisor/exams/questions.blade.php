{{-- Supervisor: Add Questions to Exam --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Add Questions - {{ $exam->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Add Question Form -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">Add New Question</h3>
                    
                    <form action="{{ route('supervisor.exams.questions.store', $exam) }}" method="POST">
                        @csrf
                        
                        <div class="space-y-4">
                            <!-- Question Text -->
                            <div>
                                <label for="question_text" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Question <span class="text-red-500">*</span>
                                </label>
                                <textarea name="question_text" id="question_text" rows="3" required
                                          class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('question_text') }}</textarea>
                                @error('question_text')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Options -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Options <span class="text-red-500">*</span>
                                </label>
                                <div class="space-y-2" id="options-container">
                                    @for($i = 0; $i < 4; $i++)
                                        <div class="flex items-center space-x-2">
                                            <span class="w-8 text-gray-500 dark:text-gray-400">{{ chr(65 + $i) }}.</span>
                                            <input type="text" name="options[]" required
                                                   value="{{ old('options.' . $i) }}"
                                                   placeholder="Option {{ chr(65 + $i) }}"
                                                   class="flex-1 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                            <label class="flex items-center">
                                                <input type="radio" name="correct_option" value="{{ $i }}" required
                                                       {{ old('correct_option') == $i ? 'checked' : '' }}
                                                       class="text-blue-600 border-gray-300 focus:ring-blue-500">
                                                <span class="ml-1 text-sm text-gray-600 dark:text-gray-400">Correct</span>
                                            </label>
                                        </div>
                                    @endfor
                                </div>
                                @error('options')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                                @error('correct_option')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Points -->
                            <div>
                                <label for="points" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Points <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="points" id="points" required
                                       value="{{ old('points', 1) }}" min="1" max="100"
                                       class="mt-1 block w-32 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        <div class="mt-6">
                            <button type="submit" 
                                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                                Add Question
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Existing Questions -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Questions ({{ $exam->questions->count() }})
                        </h3>
                        <a href="{{ route('supervisor.exams.show', $exam) }}" 
                           class="text-blue-600 hover:text-blue-800 dark:text-blue-400 text-sm">
                            Done Adding →
                        </a>
                    </div>

                    @if($exam->questions->isEmpty())
                        <p class="text-gray-500 dark:text-gray-400 text-center py-8">No questions added yet.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($exam->questions as $index => $question)
                                <div class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">
                                                Q{{ $index + 1 }} • {{ $question->points }} pt
                                            </div>
                                            <p class="text-gray-900 dark:text-gray-100">{{ Str::limit($question->question_text, 100) }}</p>
                                            <p class="text-sm text-green-600 dark:text-green-400 mt-1">
                                                Answer: {{ chr(65 + $question->correct_option) }}
                                            </p>
                                        </div>
                                        <form action="{{ route('supervisor.exams.questions.destroy', [$exam, $question]) }}" method="POST">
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
