<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AcademicRecord;
use App\Models\FinalAverage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AcademicController extends Controller
{
    public function index()
    {
    // Ambil data ranking untuk tabel utama
    $records = \App\Models\AcademicRecord::select(
            'nama_siswa', 'nisn', 'kelas', 
            \Illuminate\Support\Facades\DB::raw('ROUND(AVG(nilai), 2) as rata_rata')
        )
        ->groupBy('nama_siswa', 'nisn', 'kelas')
        ->orderBy('rata_rata', 'desc')
        ->get();

    // Ambil semua detail nilai untuk modal detail
    $details = \App\Models\AcademicRecord::orderBy('semester', 'asc')->get();

    return antigravity('Guru/Dashboard', [
        'records' => $records,
        'details' => $details
    ]);
    }

    public function indexSiswa()
    {
        $user = Auth::user();
        
        // --- LOGIKA SINKRONISASI OTOMATIS (Lazy Sync) ---
        // Jika siswa belum punya record yang terlink ke user_id-nya, cari yang NISN & Nama-nya sama
        $hasLinkedRecords = AcademicRecord::where('user_id', $user->id)->exists();
        
        if (!$hasLinkedRecords) {
            $orphanedRecords = AcademicRecord::where('nisn', $user->nisn_nip)
                ->where(DB::raw('LOWER(TRIM(nama_siswa))'), strtolower(trim($user->name)))
                ->get();

            if ($orphanedRecords->isNotEmpty()) {
                AcademicRecord::where('nisn', $user->nisn_nip)
                    ->where(DB::raw('LOWER(TRIM(nama_siswa))'), strtolower(trim($user->name)))
                    ->update(['user_id' => $user->id]);

                // Hitung ulang rata-rata
                $totalNilai = $orphanedRecords->sum('nilai');
                $jumlahMapel = $orphanedRecords->count();
                $rataRata = $jumlahMapel > 0 ? round($totalNilai / $jumlahMapel, 2) : 0;

                FinalAverage::updateOrCreate(
                    ['user_id' => $user->id],
                    ['rata_rata_keseluruhan' => $rataRata]
                );
            }
        }
        // ------------------------------------------------

        $records = \App\Models\AcademicRecord::select(
            'nama_siswa', 'nisn', 'kelas', 
            \Illuminate\Support\Facades\DB::raw('ROUND(AVG(nilai), 2) as rata_rata')
        )
        ->groupBy('nama_siswa', 'nisn', 'kelas')
        ->orderBy('rata_rata', 'desc')
        ->get();

        // ONLY get detail for the logged in student to prevent data leakage!
        $details = \App\Models\AcademicRecord::where('nisn', $user->nisn_nip)
                        ->orderBy('semester', 'asc')->get();

        $summary = \App\Models\FinalAverage::where('user_id', $user->id)->first() ?? ['rata_rata_keseluruhan' => 'N/A'];
        $snbp = \App\Models\SnbpSubmission::where('user_id', $user->id)->first();

        return antigravity('Siswa/Dashboard', [
            'records' => $records,
            'details' => $details,
            'summary' => $summary,
            'snbp' => $snbp
        ]);
    }

    public function storeBulk(Request $request)
    {
        $rows = $request->input('data');
        if (!$rows || !is_array($rows)) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak valid atau kosong.'], 400);
        }

        DB::beginTransaction();
        try {
            $count = 0;
            $uniqueStudents = [];
            $line = 0;

            foreach ($rows as $row) {
                $line++;
                
                // Helper to find value from multiple possible keys
                $getValue = function($keys, $data) {
                    foreach ($keys as $k) {
                        foreach ($data as $rowKey => $rowVal) {
                            if (str_contains(strtolower((string)$rowKey), strtolower($k))) {
                                return $rowVal;
                            }
                        }
                    }
                    return null;
                };

                $namaSiswa = (string)$getValue(['nama', 'name', 'siswa', 'student'], $row);
                $nisn = (string)$getValue(['nisn', 'nip', 'id', 'nomor'], $row);
                $kelas = (string)$getValue(['kelas', 'class', 'grade', 'rombel'], $row);
                $nilai = $getValue(['nilai', 'rata', 'average', 'score', 'total', 'point'], $row);
                
                // Jika data minimal (Nama & NISN) tidak ada, lewati
                if (empty($namaSiswa) || empty($nisn)) {
                    continue;
                }

                // Cari apakah siswa sudah punya akun
                $siswa = \App\Models\User::where('nisn_nip', $nisn)->first();
                $targetUserId = $siswa ? $siswa->id : Auth::id();

                // Cek detail mapel (opsional)
                $mapel = (string)$getValue(['mapel', 'mata pelajaran', 'subject'], $row) ?: 'RATA-RATA (IMPORT)';
                $semester = (int)$getValue(['semester', 'period'], $row) ?: 0;

                AcademicRecord::create([
                    'user_id'        => $targetUserId,
                    'nama_siswa'     => trim($namaSiswa),
                    'nisn'           => trim($nisn),
                    'kelas'          => trim($kelas) ?: '-',
                    'semester'       => $semester,
                    'mata_pelajaran' => trim($mapel),
                    'nilai'          => (float)$nilai,
                ]);

                $uniqueStudents[$nisn] = [
                    'user_id' => $targetUserId,
                    'is_real_student' => $siswa ? true : false
                ];
                $count++;
            }

            \Illuminate\Support\Facades\Log::info("Bulk Import JSON Selesai. Total: $count baris.");


            // Recalculate FinalAverage for all affected students
            foreach ($uniqueStudents as $nisn => $info) {
                $avg = AcademicRecord::where('nisn', $nisn)->avg('nilai');
                
                // Update FinalAverage only if it's a real student account or current user is student
                if ($info['is_real_student']) {
                    DB::table('final_averages')->updateOrInsert(
                        ['user_id' => $info['user_id']],
                        [
                            'rata_rata_keseluruhan' => round($avg, 2),
                            'updated_at' => now(),
                            'created_at' => now()
                        ]
                    );
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'count' => $count]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Detail: ' . $e->getMessage()], 500);
        }
    }

    public function storeFullManual(Request $request)
    {
        // ... (bagian validasi tetap sama)

        DB::beginTransaction();
        try {
            // JALUR DARURAT: Cek & Buat kolom rata_rata_keseluruhan jika hilang
            if (!\Illuminate\Support\Facades\Schema::hasColumn('final_averages', 'rata_rata_keseluruhan')) {
                \Illuminate\Support\Facades\Schema::table('final_averages', function ($table) {
                    $table->double('rata_rata_keseluruhan', 8, 2)->nullable();
                });
            }

            $namaSiswa = $request->nama_siswa;
            $nisn = $request->nisn;
            $kelas = $request->kelas;
            $dataSemesters = $request->data_semesters;

            // Cari apakah siswa sudah punya akun
            $siswa = \App\Models\User::where('nisn_nip', $nisn)->first();
            $targetUserId = $siswa ? $siswa->id : Auth::id();

            $totalNilai = 0;
            $jumlahMapel = 0;

            foreach ($dataSemesters as $semesterNum => $rows) {
                foreach ($rows as $item) {
                    if (!empty($item['mapel']) && isset($item['nilai']) && $item['nilai'] !== '') {
                        AcademicRecord::create([
                            'user_id'        => $targetUserId,
                            'nama_siswa'     => $namaSiswa,
                            'nisn'           => $nisn,
                            'kelas'          => $kelas,
                            'semester'       => (int)$semesterNum,
                            'mata_pelajaran' => $item['mapel'],
                            'nilai'          => (float)$item['nilai'],
                        ]);
                        $totalNilai += (float)$item['nilai'];
                        $jumlahMapel++;
                    }
                }
            }

            if ($jumlahMapel > 0) {
                $rataRata = round($totalNilai / $jumlahMapel, 2);

                // Update tab FinalAverage hanya ke user target. Jika siswa belum daftar, jangan nimpa milik guru!
                if ($siswa || Auth::user()->role === 'Siswa') {
                    DB::table('final_averages')->updateOrInsert(
                        ['user_id' => $targetUserId],
                        [
                            'rata_rata_keseluruhan' => $rataRata,
                            'updated_at' => now(),
                            'created_at' => now()
                        ]
                    );
                }

                DB::commit();
                return response()->json(['status' => 'success', 'rata_rata' => $rataRata]);
            }
            
            return response()->json(['status' => 'error', 'message' => 'Isi nilai dulu ya!'], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Detail: ' . $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            AcademicRecord::create([
                'user_id'        => Auth::id(),
                'nama_siswa'     => $request->nama_siswa,
                'nisn'           => $request->nisn,
                'kelas'          => $request->kelas,
                'semester'       => $request->semester,
                'mata_pelajaran' => $request->mata_pelajaran,
                'nilai'          => $request->nilai,
            ]);
            return response()->json(['message' => 'Berhasil']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    // Tambahkan di dalam class AcademicController

    public function updateSiswa(Request $request)
{
    try {
        DB::beginTransaction();
        $oldNisn = $request->old_nisn;
        $newNisn = $request->nisn;

        // Update semua record yang memiliki NISN tersebut
        AcademicRecord::where('nisn', $oldNisn)->update([
            'nama_siswa' => $request->nama_siswa,
            'nisn' => $newNisn,
            'kelas' => $request->kelas
        ]);

        DB::commit();
        return response()->json(['status' => 'success']);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
    }

    public function deleteSiswa($nisn)
    {
    try {
        // Hapus semua nilai milik siswa tersebut
        AcademicRecord::where('nisn', $nisn)->delete();
        return response()->json(['status' => 'success']);
    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
    }

    // Tambahkan/Update fungsi ini di AcademicController.php

    public function updateFullRapor(Request $request)
    {
    try {
        DB::beginTransaction();
        $oldNisn = $request->old_nisn;
        $newNisn = $request->nisn;

        // 1. Update Identitas di semua record lama
        AcademicRecord::where('nisn', $oldNisn)->update([
            'nama_siswa' => $request->nama_siswa,
            'nisn' => $newNisn,
            'kelas' => $request->kelas
        ]);

        $siswa = \App\Models\User::where('nisn_nip', $newNisn)->first();
        $targetUserId = $siswa ? $siswa->id : Auth::id();

        // 2. Update Nilai per Semester
        foreach ($request->data_semesters as $semesterNum => $rows) {
            foreach ($rows as $item) {
                if (!empty($item['mapel'])) {
                    AcademicRecord::updateOrCreate(
                        [
                            'nisn' => $newNisn,
                            'semester' => (int)$semesterNum,
                            'mata_pelajaran' => $item['mapel']
                        ],
                        [
                            'nilai' => (float)$item['nilai'],
                            'user_id' => $targetUserId
                        ]
                    );
                }
            }
        }

        DB::commit();
        return response()->json(['status' => 'success']);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
    }
    }

    public function exportRanking()
    {
        $records = AcademicRecord::select(
                'nama_siswa', 'nisn', 'kelas', 
                DB::raw('ROUND(AVG(nilai), 2) as rata_rata_keseluruhan')
            )
            ->groupBy('nama_siswa', 'nisn', 'kelas')
            ->orderBy('rata_rata_keseluruhan', 'desc')
            ->get();

        $filename = "Ranking_Siswa_" . date('Y-m-d_H-i') . ".csv";
        $handle = fopen('php://output', 'w');

        // Set Headers for Download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        // Column headers
        fputcsv($handle, [
            'Rank',
            'Nama Siswa',
            'NISN',
            'Kelas',
            'Rata-rata Smt 1',
            'Rata-rata Smt 2',
            'Rata-rata Smt 3',
            'Rata-rata Smt 4',
            'Rata-rata Smt 5',
            'Rata-rata Keseluruhan'
        ]);

        $rank = 1;
        foreach ($records as $record) {
            // Get semester averages for this student
            $smtAverages = [];
            for ($i = 1; $i <= 5; $i++) {
                $avg = AcademicRecord::where('nisn', $record->nisn)
                    ->where('semester', $i)
                    ->avg('nilai');
                $smtAverages[] = $avg ? round($avg, 2) : '-';
            }

            fputcsv($handle, array_merge(
                [$rank++],
                [$record->nama_siswa, $record->nisn, $record->kelas],
                $smtAverages,
                [$record->rata_rata_keseluruhan]
            ));
        }

        fclose($handle);
        exit;
    }
}
