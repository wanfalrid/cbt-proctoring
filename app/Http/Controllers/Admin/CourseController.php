<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $courses = Course::with('lecturer')
            ->withCount(['students', 'exams', 'materials'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('code')
            ->paginate(12)
            ->withQueryString();

        return view('admin.courses.index', compact('courses', 'search'));
    }

    public function create(): View
    {
        return view('admin.courses.form', [
            'course' => new Course,
            'lecturers' => $this->lecturers(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $course = Course::create($this->validated($request));

        return redirect()->route('admin.courses.show', $course)
            ->with('success', 'Mata kuliah dibuat. Sekarang daftarkan mahasiswanya.');
    }

    public function show(Course $course): View
    {
        $course->load(['lecturer', 'students'])->loadCount(['exams', 'materials']);

        $availableStudents = User::where('role', 'student')
            ->whereNotIn('id', $course->students->pluck('id'))
            ->orderBy('name')
            ->get();

        return view('admin.courses.show', compact('course', 'availableStudents'));
    }

    public function edit(Course $course): View
    {
        return view('admin.courses.form', [
            'course' => $course,
            'lecturers' => $this->lecturers(),
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $course->update($this->validated($request, $course));

        return redirect()->route('admin.courses.show', $course)->with('success', 'Mata kuliah diperbarui.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        $course->delete();

        return redirect()->route('admin.courses.index')->with('success', 'Mata kuliah dihapus.');
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', Rule::exists('pengguna', 'id')->where('role', 'student')],
        ], ['student_ids.required' => 'Pilih minimal satu mahasiswa.']);

        $course->students()->syncWithoutDetaching($data['student_ids']);

        return back()->with('success', count($data['student_ids']).' mahasiswa didaftarkan.');
    }

    public function unenroll(Course $course, User $user): RedirectResponse
    {
        $course->students()->detach($user->id);

        return back()->with('success', "{$user->name} dikeluarkan dari mata kuliah.");
    }

    private function lecturers()
    {
        return User::where('role', 'supervisor')->orderBy('name')->get();
    }

    private function validated(Request $request, ?Course $course = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('kelas')->ignore($course?->id)],
            'name' => ['required', 'string', 'max:255'],
            'semester' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string'],
            'lecturer_id' => ['nullable', Rule::exists('pengguna', 'id')->where('role', 'supervisor')],
        ], [], [
            'code' => 'kode',
            'name' => 'nama mata kuliah',
            'lecturer_id' => 'dosen pengampu',
        ]);
    }
}
