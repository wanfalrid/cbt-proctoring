{{-- Supervisor: Edit Exam --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Edit Exam') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <form action="{{ route('supervisor.exams.update', $exam) }}" method="POST" class="p-6">
                    @csrf
                    @method('PUT')

                    <div class="space-y-6">
                        <!-- Title -->
                        <div>
                            <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Exam Title <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="title" id="title" required
                                   value="{{ old('title', $exam->title) }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('title')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Description -->
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Description
                            </label>
                            <textarea name="description" id="description" rows="3"
                                      class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $exam->description) }}</textarea>
                        </div>

                        <div class="grid grid-cols-2 gap-6">
                            <!-- Duration -->
                            <div>
                                <label for="duration_minutes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Duration (minutes) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="duration_minutes" id="duration_minutes" required
                                       value="{{ old('duration_minutes', $exam->duration_minutes) }}" min="5" max="480"
                                       class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <!-- Passing Score -->
                            <div>
                                <label for="passing_score" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Passing Score (%) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" name="passing_score" id="passing_score" required
                                       value="{{ old('passing_score', $exam->passing_score) }}" min="0" max="100"
                                       class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-6">
                            <!-- Available From -->
                            <div>
                                <label for="available_from" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Available From <span class="text-red-500">*</span>
                                </label>
                                <input type="datetime-local" name="available_from" id="available_from" required
                                       value="{{ old('available_from', $exam->available_from->format('Y-m-d\TH:i')) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <!-- Available Until -->
                            <div>
                                <label for="available_until" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Available Until <span class="text-red-500">*</span>
                                </label>
                                <input type="datetime-local" name="available_until" id="available_until" required
                                       value="{{ old('available_until', $exam->available_until->format('Y-m-d\TH:i')) }}"
                                       class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        <!-- Max Proctoring Score -->
                        <div>
                            <label for="max_proctoring_score" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Max Proctoring Score <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="max_proctoring_score" id="max_proctoring_score" required
                                   value="{{ old('max_proctoring_score', $exam->max_proctoring_score) }}" min="10" max="200"
                                   class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <!-- Options -->
                        <div class="space-y-3">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_active" value="1"
                                       {{ old('is_active', $exam->is_active) ? 'checked' : '' }}
                                       class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Exam is active</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="shuffle_questions" value="1"
                                       {{ old('shuffle_questions', $exam->shuffle_questions) ? 'checked' : '' }}
                                       class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Shuffle questions</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="shuffle_options" value="1"
                                       {{ old('shuffle_options', $exam->shuffle_options) ? 'checked' : '' }}
                                       class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500">
                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Shuffle options</span>
                            </label>
                        </div>
                    </div>

                    <div class="mt-8 flex items-center justify-between">
                        <a href="{{ route('supervisor.exams.show', $exam) }}" 
                           class="text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200">
                            ← Cancel
                        </a>
                        <div class="space-x-3">
                            <a href="{{ route('supervisor.exams.questions.create', $exam) }}" 
                               class="px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                                Manage Questions
                            </a>
                            <button type="submit" 
                                    class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition">
                                Update Exam
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
