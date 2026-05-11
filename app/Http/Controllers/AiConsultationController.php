<?php

namespace App\Http\Controllers;

use App\Models\FinalAverage;
use App\Models\SnbpSubmission;
use App\Models\AcademicRecord;
use App\Models\Alumni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class AiConsultationController extends Controller
{
    public function consult(Request $request)
    {
        $user = Auth::user();

        // 1. Ambil Data Nilai Siswa
        $average = FinalAverage::where('user_id', $user->id)->first();
        $snbp = SnbpSubmission::where('user_id', $user->id)->first();
        
        $records = AcademicRecord::where('user_id', $user->id)->get();
        $mapelSums = [];
        $mapelCounts = [];
        foreach($records as $r) {
            if (!isset($mapelSums[$r->mata_pelajaran])) {
                $mapelSums[$r->mata_pelajaran] = 0;
                $mapelCounts[$r->mata_pelajaran] = 0;
            }
            $mapelSums[$r->mata_pelajaran] += (float)$r->nilai;
            $mapelCounts[$r->mata_pelajaran]++;
        }
        $rataMapelArray = [];
        foreach($mapelSums as $mapel => $sum) {
            $rataMapelArray[] = $mapel . ': ' . round($sum / $mapelCounts[$mapel], 2);
        }

        $rataRataText = $average ? $average->rata_rata_keseluruhan : 'Belum tersedia';
        $rataMapelText = count($rataMapelArray) > 0 ? implode(', ', $rataMapelArray) : 'Belum tersedia';

        // 2. Ambil Data Alumni (Tracer)
        $alumnis = Alumni::all();
        $alumniText = "";
        foreach($alumnis as $al) {
             $alumniText .= "- Lulusan {$al->tahun_lulus} diterima di {$al->universitas} ({$al->jurusan}).\n";
        }
        if($alumnis->isEmpty()) $alumniText = "Belum ada rekam jejak alumni yang tercatat.";

        $userMessage = $request->input('message');
        $history = array_slice($request->input('history', []), -5); // Kurangi history untuk meringankan beban API

        $snbpPilihan = $snbp ? "Pilihan 1: {$snbp->ptn_1} ({$snbp->prodi_1}) | Pilihan 2: {$snbp->ptn_2} ({$snbp->prodi_2})" : "Belum ditentukan";

        $systemInstruction = "Identitas: NELAPEDIA AI (Konsultan Strategis SMAN 5 Cirebon).
        Misi: Memberikan analisis PTN yang tajam, profesional, dan cerdas. WAJIB memberikan jawaban yang LENGKAP, DETAIL, dan TUNTAS hingga akhir.
        
        DATA SISWA: Nama: {$user->name} | Rerata: {$rataRataText} | Aspirasi: {$snbpPilihan}.
        DETAIL NILAI: {$rataMapelText}. 
        REKAM JEJAK ALUMNI: {$alumniText}.
        
        PROTOKOL WAJIB:
        1. PENOMORAN & ANGKA: Gunakan angka (1, 2, 3, dst) untuk semua informasi numerik, urutan, persentase, dan poin daftar. DILARANG KERAS menulis angka menggunakan huruf (contoh: tulis '1.' bukan 'Satu.', tulis '85' bukan 'delapan puluh lima').
        2. STRUKTUR ANALISIS: Gunakan penomoran (1., 2., 3.) untuk memisahkan poin-poin utama. Gunakan HURUF KAPITAL untuk judul bagian (contoh: ANALISIS PELUANG, STRUKTUR NILAI, REKOMENDASI).
        3. CLEAN TEXT: Jangan gunakan simbol Markdown seperti bintang (*), pagar (#), atau garis bawah (_). Gunakan baris baru (Enter) ganda untuk memisahkan paragraf agar mudah dibaca.
        4. KECERDASAN ANALITIS: 
           - Hubungkan nilai mata pelajaran spesifik dengan syarat prodi yang dipilih.
           - Bandingkan profil siswa dengan keberhasilan alumni di masa lalu.
           - Berikan estimasi peluang lolos dalam bentuk persentase (angka).
           - Berikan strategi taktis untuk SNBP atau jalur alternatif jika peluang rendah.
        5. TONE: Profesional, lugas, dan sangat strategis.";




        $contents = [];
        foreach ($history as $msg) {
            if (str_contains($msg['text'], 'Halo! Saya Konsultan')) continue;
            $contents[] = [
                'role' => $msg['role'] === 'ai' ? 'model' : 'user',
                'parts' => [['text' => $msg['text']]]
            ];
        }

        if ($userMessage) {
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => $userMessage]]
            ];
        } else {
            $contents[] = [
                'role' => 'user',
                'parts' => [['text' => 'Beri saya analisis peluang SNBP berdasarkan profil nilai saya.']]
            ];
        }

        try {
            $apiKey = env('GEMINI_API_KEY');
            if (!$apiKey) {
                return response()->json(['error' => 'API Key Gemini missing'], 500);
            }

            $response = Http::retry(3, 5000)->withoutVerifying()
                ->withOptions([
                    'curl' => [
                        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                        CURLOPT_SSL_CIPHER_LIST => 'DEFAULT@SECLEVEL=1',
                    ],
                ])
                ->timeout(60)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent?key={$apiKey}", [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemInstruction]]
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 4096,
                    ]
                ]);




            if ($response->successful()) {
                $advice = $response->json('candidates.0.content.parts.0.text');
                
                return response()->json([
                    'siswa' => $user->name,
                    'analisis_ai' => $advice
                ]);
            }

            // Jika gagal mendapatkan respon
            return response()->json([
                'error' => 'Gagal mendapatkan respon dari AI. Status: ' . $response->status(),
                'details' => $response->json()
            ], $response->status() === 200 ? 500 : $response->status());

        } catch (\Exception $e) {
            return response()->json(['error' => 'Koneksi AI terputus: ' . $e->getMessage()], 500);
        }
    }
}
