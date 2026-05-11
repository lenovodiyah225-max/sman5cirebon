<?php

namespace Database\Seeders;

use App\Models\Ptn;
use App\Models\PtnFaculty;
use App\Models\PtnStudyProgram;
use App\Models\PtnUkm;
use App\Models\PtnActivity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class PtnSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF;');
        PtnStudyProgram::truncate();
        PtnFaculty::truncate();
        PtnUkm::truncate();
        PtnActivity::truncate();
        Ptn::query()->delete();
        DB::statement('PRAGMA foreign_keys = ON;');

        $jsonPath = base_path('scratch/pt.json');
        $csvPath = base_path('scratch/prodi.csv');

        if (!file_exists($jsonPath) || !file_exists($csvPath)) {
            $this->command->error("Data files not found in scratch directory!");
            return;
        }

        $ptData = json_decode(file_get_contents($jsonPath), true);
        
        // Manual Kedinasan Data
        $kedinasanManual = [
            ['nama' => 'Politeknik Keuangan Negara STAN (PKN STAN)', 'provinsi' => 'Banten', 'kabupatenKota' => 'Tangerang Selatan', 'tautan' => 'pknstan.ac.id', 'surel' => 'humas@pknstan.ac.id', 'alamat' => 'Jl. Bintaro Utama Sektor V, Bintaro Jaya'],
            ['nama' => 'Institut Pemerintahan Dalam Negeri (IPDN)', 'provinsi' => 'Jawa Barat', 'kabupatenKota' => 'Sumedang', 'tautan' => 'ipdn.ac.id', 'surel' => 'info@ipdn.ac.id', 'alamat' => 'Jl. Raya Bandung - Sumedang Km 20'],
            ['nama' => 'Politeknik Statistika STIS', 'provinsi' => 'DKI Jakarta', 'kabupatenKota' => 'Jakarta Timur', 'tautan' => 'stis.ac.id', 'surel' => 'stis@stis.ac.id', 'alamat' => 'Jl. Otto唯 Iskandardinata No.64 C'],
            ['nama' => 'Sekolah Tinggi Intelijen Negara (STIN)', 'provinsi' => 'Jawa Barat', 'kabupatenKota' => 'Bogor', 'tautan' => 'stin.ac.id', 'surel' => 'info@stin.ac.id', 'alamat' => 'Sumur Batu, Babakan Madang, Sentul'],
            ['nama' => 'Sekolah Tinggi Pertanahan Nasional (STPN)', 'provinsi' => 'DI Yogyakarta', 'kabupatenKota' => 'Sleman', 'tautan' => 'stpn.ac.id', 'surel' => 'stpn@stpn.ac.id', 'alamat' => 'Jl. Tata Bumi No.5, Banyuraden'],
            ['nama' => 'Sekolah Tinggi Meteorologi Klimatologi dan Geofisika (STMKG)', 'provinsi' => 'Banten', 'kabupatenKota' => 'Tangerang Selatan', 'tautan' => 'stmkg.ac.id', 'surel' => 'info@stmkg.ac.id', 'alamat' => 'Jl. Perhubungan I No.5, Pondok Betung'],
            ['nama' => 'Politeknik Siber dan Sandi Negara (Poltek SSN)', 'provinsi' => 'Jawa Barat', 'kabupatenKota' => 'Bogor', 'tautan' => 'poltekssn.ac.id', 'surel' => 'info@poltekssn.ac.id', 'alamat' => 'Jl. Raya H. Usa, Ciseeng'],
            ['nama' => 'Politeknik Ilmu Pemasyarakatan (Poltekip)', 'provinsi' => 'Jawa Barat', 'kabupatenKota' => 'Depok', 'tautan' => 'poltekip.ac.id', 'surel' => 'info@poltekip.ac.id', 'alamat' => 'Jl. Raya Gandul No.4, Cinere'],
            ['nama' => 'Politeknik Imigrasi (Poltekim)', 'provinsi' => 'Jawa Barat', 'kabupatenKota' => 'Depok', 'tautan' => 'poltekim.ac.id', 'surel' => 'info@poltekim.ac.id', 'alamat' => 'Jl. Raya Gandul No.4, Cinere'],
            ['nama' => 'Politeknik Transportasi Darat Indonesia (STTD)', 'provinsi' => 'Jawa Barat', 'kabupatenKota' => 'Bekasi', 'tautan' => 'ptdisttd.ac.id', 'surel' => 'info@ptdisttd.ac.id', 'alamat' => 'Jl. Raya Setu No.58, Cibuntu'],
        ];

        $ptnsData = array_filter($ptData, function($item) {
            $isPtn = ($item['kelompokKoordinator'] ?? '') === 'PTN';
            $isPoltekkes = strpos($item['nama'], 'Politeknik Kesehatan') !== false || strpos($item['nama'], 'Poltekkes') !== false;
            return $isPtn || $isPoltekkes;
        });

        // Merge manual kedinasan
        $allPtData = array_merge($ptnsData, $kedinasanManual);

        $this->command->info("Found " . count($allPtData) . " Institutions (including Manual Kedinasan).");

        // Verified URLs Mapping for Major PTNs
        $verifiedUrls = [
            'universitas indonesia' => 'https://www.ui.ac.id',
            'institut teknologi bandung' => 'https://www.itb.ac.id',
            'universitas gadjah mada' => 'https://www.ugm.ac.id',
            'institut pertanian bogor' => 'https://www.ipb.ac.id',
            'ipb university' => 'https://www.ipb.ac.id',
            'universitas padjadjaran' => 'https://www.unpad.ac.id',
            'universitas diponegoro' => 'https://www.undip.ac.id',
            'universitas brawijaya' => 'https://www.ub.ac.id',
            'universitas airlangga' => 'https://www.unair.ac.id',
            'institut teknologi sepuluh nopember' => 'https://www.its.ac.id',
            'universitas sebelas maret' => 'https://www.uns.ac.id',
            'universitas pendidikan indonesia' => 'https://www.upi.edu',
            'universitas hasanuddin' => 'https://www.unhas.ac.id',
            'universitas negeri yogyakarta' => 'https://www.uny.ac.id',
            'universitas negeri malang' => 'https://www.um.ac.id',
            'universitas negeri semarang' => 'https://www.unnes.ac.id',
            'universitas negeri jakarta' => 'https://www.unj.ac.id',
            'universitas sriwijaya' => 'https://www.unsri.ac.id',
            'universitas syiah kuala' => 'https://www.usk.ac.id',
            'universitas lampung' => 'https://www.unila.ac.id',
            'universitas andalas' => 'https://www.unand.ac.id',
            'universitas udayana' => 'https://www.unud.ac.id',
            'universitas sumatera utara' => 'https://www.usu.ac.id',
            'universitas mulawarman' => 'https://www.unmul.ac.id',
            'pkn stan' => 'https://pknstan.ac.id',
            'stis' => 'https://stis.ac.id',
            'ipdn' => 'https://ipdn.ac.id',
            'stin' => 'https://stin.ac.id',
            'stpn' => 'https://stpn.ac.id',
            'stmkg' => 'https://stmkg.ac.id',
            'poltek ssn' => 'https://poltekssn.ac.id',
            'poltekip' => 'https://poltekip.ac.id',
            'poltekim' => 'https://poltekim.ac.id',
        ];

        DB::beginTransaction();
        try {
            foreach ($allPtData as $index => $pData) {
                $name = $pData['nama'];
                $lowerName = strtolower($name);
                
                $type = 'Universitas';
                $isKedinasan = false;

                // Kedinasan Detection
                $kedinasanKeywords = ['STAN', 'IPDN', 'STIS', 'STIN', 'STPN', 'STMKG', 'SSN', 'Poltekip', 'Poltekim', 'STTD', 'AIM', 'AKIP'];
                foreach ($kedinasanKeywords as $kw) {
                    if (strpos($name, $kw) !== false) {
                        $isKedinasan = true;
                        break;
                    }
                }

                if ($isKedinasan) {
                    $type = 'Kedinasan';
                } elseif (strpos($name, 'Institut') !== false) {
                    $type = 'Institut';
                } elseif (strpos($name, 'Politeknik') !== false || strpos($name, 'Poltekkes') !== false) {
                    $type = 'Politeknik';
                } elseif (strpos($name, 'Akademi') !== false) {
                    $type = 'Akademi';
                } elseif (strpos($name, 'Sekolah Tinggi') !== false) {
                    $type = 'Sekolah Tinggi';
                } elseif (strpos($name, 'Universitas') !== false) {
                    $type = 'Universitas';
                }

                // Website Logic
                $website = $pData['tautan'] ?? null;
                
                // Manual Override Check
                foreach ($verifiedUrls as $kw => $url) {
                    if (strpos($lowerName, $kw) !== false) {
                        $website = $url;
                        break;
                    }
                }

                // Clean existing website if no manual override
                if ($website && strpos($website, 'http') === false) {
                    $website = 'https://' . ltrim($website, '/');
                } elseif ($website) {
                    // Ensure it starts with https instead of http
                    $website = str_replace('http://', 'https://', $website);
                }

                $description = "$name merupakan salah satu institusi pendidikan tinggi negeri unggulan yang berlokasi di " . $pData['kabupatenKota'] . ", " . $pData['provinsi'] . ". Kampus ini memiliki komitmen tinggi dalam mencetak lulusan berkualitas di berbagai bidang ilmu.";
                $ptn = Ptn::create([
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'type' => $type,
                    'province' => str_replace(['Prop. ', 'D.K.I. Jakarta', 'D.I. Yogyakarta'], ['', 'DKI Jakarta', 'DI Yogyakarta'], $pData['provinsi']),
                    'city' => $pData['kabupatenKota'],
                    'description' => $description,
                    'image_url' => null, 
                    'logo_url' => null, 
                    'website' => $website,
                    'email' => $pData['surel'] ?? null,
                    'address' => $pData['alamat'] ?: $pData['kabupatenKota'],
                ]);
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error("Seeding failed: " . $e->getMessage());
        }
    }
}