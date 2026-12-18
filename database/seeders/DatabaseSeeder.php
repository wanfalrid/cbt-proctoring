<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Exam;
use App\Models\Material;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Data contoh LMS: 1 admin, 2 dosen, 5 mahasiswa, 3 mata kuliah,
     * materi, dan 3 ujian. Semua akun memakai kata sandi "password".
     */
    public function run(): void
    {
        $make = fn (string $email, array $attrs) => User::updateOrCreate(
            ['email' => $email],
            $attrs + ['password' => Hash::make('password'), 'email_verified_at' => now()]
        );

        // Akun
        $admin = $make('admin@example.com', ['name' => 'Admin Akademik', 'role' => 'admin']);

        $dosen = $make('supervisor@example.com', [
            'name' => 'Dr. Ahmad Fauzi, M.Kom.',
            'role' => 'supervisor',
            'student_id' => '0412038801',
        ]);

        $dosen2 = $make('dosen2@example.com', [
            'name' => 'Rina Kartika, S.T., M.T.',
            'role' => 'supervisor',
            'student_id' => '0415079002',
        ]);

        $students = collect([
            ['alice@example.com', 'Alice Pratiwi', '202304001'],
            ['bob@example.com', 'Bob Santoso', '202304002'],
            ['charlie@example.com', 'Charlie Wijaya', '202304003'],
            ['diana@example.com', 'Diana Putri', '202304004'],
            ['eve@example.com', 'Eve Rahmawati', '202304005'],
        ])->map(fn ($s) => $make($s[0], ['name' => $s[1], 'role' => 'student', 'student_id' => $s[2]]));

        // Mata kuliah
        $algo = Course::updateOrCreate(['code' => 'TRPL-201'], [
            'name' => 'Algoritma dan Pemrograman',
            'semester' => 'Ganjil 2026/2027',
            'description' => 'Konsep dasar algoritma, struktur data, dan pemrograman terstruktur.',
            'lecturer_id' => $dosen->id,
        ]);

        $basdat = Course::updateOrCreate(['code' => 'TRPL-305'], [
            'name' => 'Basis Data',
            'semester' => 'Ganjil 2026/2027',
            'description' => 'Perancangan basis data relasional, normalisasi, dan SQL.',
            'lecturer_id' => $dosen->id,
        ]);

        $keamanan = Course::updateOrCreate(['code' => 'TRPL-407'], [
            'name' => 'Keamanan Jaringan',
            'semester' => 'Ganjil 2026/2027',
            'description' => 'Prinsip keamanan informasi, kriptografi, dan pengamanan jaringan.',
            'lecturer_id' => $dosen2->id,
        ]);

        $algo->students()->syncWithoutDetaching($students->pluck('id'));
        $basdat->students()->syncWithoutDetaching($students->take(4)->pluck('id'));
        $keamanan->students()->syncWithoutDetaching($students->slice(2)->pluck('id'));

        // Materi
        foreach ([
            [$algo, 'Pertemuan 1: Pengantar Algoritma', 'Definisi algoritma, flowchart, dan pseudocode.'],
            [$algo, 'Pertemuan 2: Struktur Kontrol', 'Percabangan dan perulangan beserta contoh kasus.'],
            [$basdat, 'Pertemuan 1: Model Relasional', 'Entitas, atribut, relasi, dan kunci.'],
            [$basdat, 'Pertemuan 2: Normalisasi', 'Bentuk normal 1NF sampai BCNF.'],
            [$keamanan, 'Pertemuan 1: Prinsip CIA', 'Confidentiality, integrity, availability.'],
        ] as [$course, $title, $desc]) {
            Material::firstOrCreate(['course_id' => $course->id, 'title' => $title], ['description' => $desc]);
        }

        // Ujian 1
        $exam1 = Exam::updateOrCreate(
            ['title' => 'Kuis Dasar Ilmu Komputer', 'created_by' => $dosen->id],
            [
                'course_id' => $algo->id,
                'description' => 'Kuis konsep dasar ilmu komputer: algoritma, struktur data, dan dasar pemrograman.',
                'duration_minutes' => 30,
                'passing_score' => 60,
                'is_active' => true,
                'available_from' => now()->subHour(),
                'available_until' => now()->addMonth(),
            ]
        );

        $this->seedQuestions($exam1, [
            ['Manakah yang BUKAN tipe data primitif pada sebagian besar bahasa pemrograman?', ['Integer', 'String', 'Array', 'Boolean'], 2],
            ['Berapa kompleksitas waktu algoritma binary search?', ['O(n)', 'O(log n)', 'O(n²)', 'O(1)'], 1],
            ['Struktur data yang memakai prinsip FIFO (First In First Out) adalah...', ['Stack', 'Queue', 'Tree', 'Graph'], 1],
            ['Kepanjangan dari CPU adalah...', ['Central Processing Unit', 'Computer Personal Unit', 'Central Peripheral Unit', 'Computer Processing Unit'], 0],
            ['Algoritma pengurutan dengan kompleksitas rata-rata terbaik adalah...', ['Bubble Sort', 'Selection Sort', 'Quick Sort', 'Insertion Sort'], 2],
            ['Apa fungsi compiler?', ['Menjalankan program secara langsung', 'Menerjemahkan kode sumber menjadi kode mesin', 'Mencari bug program', 'Mengelola memori'], 1],
            ['Manakah yang termasuk bahasa pemrograman tingkat tinggi?', ['Assembly', 'Kode mesin', 'Python', 'Biner'], 2],
            ['Apa yang dimaksud rekursi dalam pemrograman?', ['Perulangan tanpa akhir', 'Fungsi yang memanggil dirinya sendiri', 'Sejenis variabel', 'Metode pengurutan'], 1],
            ['Protokol yang dipakai untuk mengirim halaman web adalah...', ['FTP', 'SMTP', 'HTTP', 'TCP'], 2],
            ['Nilai desimal dari bilangan biner 1010 adalah...', ['8', '10', '12', '14'], 1],
        ]);

        // Ujian 2
        $exam2 = Exam::updateOrCreate(
            ['title' => 'UTS Basis Data', 'created_by' => $dosen->id],
            [
                'course_id' => $basdat->id,
                'description' => 'Ujian tengah semester: SQL, normalisasi, dan perancangan basis data.',
                'duration_minutes' => 25,
                'passing_score' => 70,
                'is_active' => true,
                'available_from' => now()->subHour(),
                'available_until' => now()->addMonth(),
            ]
        );

        $this->seedQuestions($exam2, [
            ['Perintah SQL untuk mengambil data dari basis data adalah...', ['UPDATE', 'INSERT', 'SELECT', 'DELETE'], 2],
            ['Kepanjangan ACID pada transaksi basis data adalah...', ['Atomicity, Consistency, Isolation, Durability', 'Accuracy, Consistency, Integrity, Durability', 'Atomicity, Concurrency, Isolation, Dependency', 'Accuracy, Concurrency, Integrity, Dependency'], 0],
            ['Bentuk normal yang menghilangkan ketergantungan transitif adalah...', ['1NF', '2NF', '3NF', 'BCNF'], 2],
            ['Satu record di tabel A dapat berelasi dengan banyak record di tabel B. Ini disebut relasi...', ['One-to-One', 'One-to-Many', 'Many-to-Many', 'Self-referencing'], 1],
            ['Kata kunci SQL untuk menggabungkan tabel adalah...', ['MERGE', 'COMBINE', 'JOIN', 'LINK'], 2],
            ['Apa itu primary key?', ['Kunci untuk mengenkripsi data', 'Pengenal unik untuk setiap record', 'Kolom pertama sebuah tabel', 'Kata sandi basis data'], 1],
            ['Klausa SQL untuk menyaring hasil pengelompokan adalah...', ['WHERE', 'HAVING', 'ORDER BY', 'GROUP BY'], 1],
            ['Apa tujuan index pada basis data?', ['Menyimpan cadangan data', 'Mempercepat pencarian data', 'Mengenkripsi data', 'Membuat relasi antartabel'], 1],
        ]);

        // Ujian 3 (draf)
        Exam::updateOrCreate(
            ['title' => 'Kuis Keamanan Jaringan (Draf)', 'created_by' => $dosen2->id],
            [
                'course_id' => $keamanan->id,
                'description' => 'Kuis prinsip dan praktik keamanan jaringan. Masih disiapkan.',
                'duration_minutes' => 45,
                'passing_score' => 65,
                'is_active' => false,
                'available_from' => now()->addWeek(),
                'available_until' => now()->addWeeks(2),
            ]
        );

        $this->command?->info('Data contoh berhasil dibuat. Kata sandi semua akun: password');
        $this->command?->table(['Peran', 'Email'], [
            ['Admin', $admin->email],
            ['Dosen', $dosen->email.' / '.$dosen2->email],
            ['Mahasiswa', 'alice@example.com (juga bob, charlie, diana, eve)'],
        ]);
    }

    private function seedQuestions(Exam $exam, array $questions): void
    {
        foreach ($questions as $i => [$text, $options, $correct]) {
            Question::updateOrCreate(
                ['exam_id' => $exam->id, 'order' => $i + 1],
                ['question_text' => $text, 'options' => $options, 'correct_option' => $correct, 'points' => 10]
            );
        }
    }
}
