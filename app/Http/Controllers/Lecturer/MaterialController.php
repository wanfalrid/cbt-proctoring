<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Material;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        abort_unless(Auth::user()->canManageCourse($course), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'max:20480', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,png,jpg,jpeg,txt'],
            'link_url' => ['nullable', 'url', 'max:500'],
        ], [], [
            'title' => 'judul materi',
            'file' => 'berkas',
            'link_url' => 'tautan',
        ]);

        if (! $request->hasFile('file') && empty($data['link_url']) && empty($data['description'])) {
            return back()->withErrors(['file' => 'Isi minimal salah satu: berkas, tautan, atau deskripsi.'])->withInput();
        }

        $material = new Material([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'link_url' => $data['link_url'] ?? null,
        ]);

        if ($file = $request->file('file')) {
            $material->file_path = $file->store("materials/{$course->id}", 'local');
            $material->file_name = $file->getClientOriginalName();
            $material->file_size = $file->getSize();
        }

        $course->materials()->save($material);

        return redirect()->route('lecturer.courses.show', [$course, 'tab' => 'materi'])
            ->with('success', 'Materi berhasil diunggah.');
    }

    public function destroy(Course $course, Material $material): RedirectResponse
    {
        abort_unless(Auth::user()->canManageCourse($course) && $material->course_id === $course->id, 403);

        if ($material->file_path) {
            Storage::disk('local')->delete($material->file_path);
        }
        $material->delete();

        return redirect()->route('lecturer.courses.show', [$course, 'tab' => 'materi'])
            ->with('success', 'Materi dihapus.');
    }
}
