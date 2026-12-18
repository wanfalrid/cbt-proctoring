<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Unduh berkas materi. Boleh diakses admin, dosen pengampu,
 * dan mahasiswa yang terdaftar pada mata kuliahnya.
 */
class MaterialDownloadController extends Controller
{
    public function __invoke(Request $request, Material $material)
    {
        $user = $request->user();
        $course = $material->course;

        $allowed = $user->isAdmin()
            || $course->lecturer_id === $user->id
            || ($user->isStudent() && $course->hasStudent($user));

        abort_unless($allowed, 403, 'Anda tidak terdaftar pada mata kuliah ini.');
        abort_unless($material->file_path && Storage::disk('local')->exists($material->file_path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->download($material->file_path, $material->file_name);
    }
}
