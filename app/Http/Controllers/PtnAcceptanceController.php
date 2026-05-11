<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PtnAcceptance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class PtnAcceptanceController extends Controller
{
    public function indexSiswa()
    {
        $acceptance = PtnAcceptance::where('user_id', Auth::id())->first();
        return antigravity('Siswa/PtnAcceptance', [
            'acceptance' => $acceptance
        ]);
    }

    public function storeSiswa(Request $request)
    {
        $request->validate([
            'nama_siswa' => 'required',
            'nisn' => 'required',
            'kelas' => 'required',
            'universitas' => 'required',
            'prodi' => 'required',
            'bukti_lulus' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048'
        ]);

        $data = $request->only(['nama_siswa', 'nisn', 'kelas', 'universitas', 'prodi']);
        $data['user_id'] = Auth::id();

        if ($request->hasFile('bukti_lulus')) {
            $path = $request->file('bukti_lulus')->store('bukti_lulus', 'public');
            $data['bukti_lulus'] = $path;
        }

        PtnAcceptance::create($data);

        return response()->json(['message' => 'Data berhasil disimpan']);
    }

    public function indexGuru()
    {
        $acceptances = PtnAcceptance::orderBy('created_at', 'desc')->get();
        return antigravity('Guru/PtnMonitoring', [
            'acceptances' => $acceptances
        ]);
    }

    public function exportSpreadsheet()
    {
        $acceptances = PtnAcceptance::orderBy('created_at', 'desc')->get();
        $filename = "Data_Lolos_PTN_" . date('Y-m-d_H-i') . ".csv";

        return response()->streamDownload(function() use ($acceptances) {
            $handle = fopen('php://output', 'w');
            
            // UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            
            fputcsv($handle, ['No', 'Nama Siswa', 'NISN', 'Kelas', 'Program Studi', 'Universitas']);

            $no = 1;
            foreach ($acceptances as $item) {
                fputcsv($handle, [
                    $no++,
                    $item->nama_siswa,
                    $item->nisn,
                    $item->kelas,
                    $item->prodi,
                    $item->universitas
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function destroy($id)
    {
        $acceptance = PtnAcceptance::findOrFail($id);
        
        if ($acceptance->bukti_lulus) {
            Storage::disk('public')->delete($acceptance->bukti_lulus);
        }
        
        $acceptance->delete();

        return response()->json(['message' => 'Data berhasil dihapus']);
    }
}
