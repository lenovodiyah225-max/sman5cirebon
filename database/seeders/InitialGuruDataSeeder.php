<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AcademicRecord;
use App\Models\Alumni;
use App\Models\FinalAverage;
use Illuminate\Support\Facades\DB;

class InitialGuruDataSeeder extends Seeder
{
    /**
     * Seed for a specific guru user.
     */
    public function run($guruId = null): void
    {
        if (!$guruId) return;

        // 1. DATA SISWA & NILAI (AKADEMIK)
        $students = [
            ['nama' => 'Ahmad Fauzi', 'nisn' => '0061234501', 'kelas' => 'XII A'],
            ['nama' => 'Siti Aminah', 'nisn' => '0061234502', 'kelas' => 'XII B'],
            ['nama' => 'Budi Santoso', 'nisn' => '0061234503', 'kelas' => 'XII C'],
            ['nama' => 'Dewi Lestari', 'nisn' => '0061234504', 'kelas' => 'XII A'],
            ['nama' => 'Randi Yusuf', 'nisn' => '0061234505', 'kelas' => 'XII D'],
        ];

        $subjects = [
            'Matematika', 'Fisika', 'Kimia', 'Biologi', 
            'Bahasa Indonesia', 'Bahasa Inggris', 'PAI', 'PKn'
        ];

        foreach ($students as $s) {
            $totalNilaiSiswa = 0;
            $countNilaiSiswa = 0;

            for ($sem = 1; $sem <= 5; $sem++) {
                foreach ($subjects as $mapel) {
                    $nilai = rand(80, 95); // Nilai acak antara 80-95 agar realistis
                    AcademicRecord::create([
                        'user_id'        => $guruId,
                        'nama_siswa'     => $s['nama'],
                        'nisn'           => $s['nisn'],
                        'kelas'          => $s['kelas'],
                        'semester'       => $sem,
                        'mata_pelajaran' => $mapel,
                        'nilai'          => $nilai,
                    ]);
                    $totalNilaiSiswa += $nilai;
                    $countNilaiSiswa++;
                }
            }
        }

        // 2. DATA ALUMNI
        $alumnis = [
            [
                'nama_lengkap' => 'Andi Pratama',
                'tahun_lulus'  => 2023,
                'universitas'  => 'Institut Teknologi Bandung (ITB)',
                'jurusan'      => 'Teknik Informatika'
            ],
            [
                'nama_lengkap' => 'Rina Wijaya',
                'tahun_lulus'  => 2023,
                'universitas'  => 'Universitas Indonesia (UI)',
                'jurusan'      => 'Kedokteran'
            ],
            [
                'nama_lengkap' => 'Fajar Ramadhan',
                'tahun_lulus'  => 2024,
                'universitas'  => 'Universitas Gadjah Mada (UGM)',
                'jurusan'      => 'Hukum'
            ],
            [
                'nama_lengkap' => 'Siska Putri',
                'tahun_lulus'  => 2024,
                'universitas'  => 'Universitas Padjadjaran (UNPAD)',
                'jurusan'      => 'Ilmu Komunikasi'
            ],
            [
                'nama_lengkap' => 'Doni Kusuma',
                'tahun_lulus'  => 2024,
                'universitas'  => 'Institut Pertanian Bogor (IPB)',
                'jurusan'      => 'Teknologi Pangan'
            ],
        ];

        foreach ($alumnis as $al) {
            Alumni::create($al);
        }
    }
}
