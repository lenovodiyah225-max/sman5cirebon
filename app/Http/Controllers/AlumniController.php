<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Alumni;
use Illuminate\Support\Facades\Storage;

class AlumniController extends Controller
{
    public function indexGuru()
    {
        $alumnis = Alumni::orderBy('created_at', 'desc')->get();
        return antigravity('Guru/ManageAlumni', [
            'alumnis' => $alumnis
        ]);
    }

    public function indexSiswa()
    {
        $alumnis = Alumni::orderBy('created_at', 'desc')->get();
        return antigravity('Siswa/ViewAlumni', [
            'alumnis' => $alumnis
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'dokumen' => 'nullable|file|mimes:pdf,doc,docx,zip,rar,xls,xlsx,csv|max:20480', // max 20MB, tambah excel
            'foto' => 'nullable|file|mimes:png,jpg,jpeg|max:5120',
        ]);

        $alumni = new Alumni();
        $alumni->nama_lengkap = $request->nama_lengkap; // Digunakan sebagai Judul Arsip
        
        // Simpan dokumen jika ada
        if ($request->hasFile('dokumen')) {
            $path = $request->file('dokumen')->store('alumni_docs', 'public');
            $alumni->dokumen_path = $path;
        }

        // Simpan foto jika diupload via input file biasa
        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('alumni_fotos', 'public');
            $alumni->foto_path = $path;
        } else if ($request->filled('foto_base64')) {
            // Jika foto dari jepret langsung webcam
            $alumni->foto_base64 = $request->foto_base64;
        }

        $alumni->save();

        return response()->json(['message' => 'Data Alumni berhasil disimpan', 'alumni' => $alumni]);
    }

    public function delete($id)
    {
        $alumni = Alumni::findOrFail($id);
        if ($alumni->dokumen_path) {
            Storage::disk('public')->delete($alumni->dokumen_path);
        }
        if ($alumni->foto_path) {
            Storage::disk('public')->delete($alumni->foto_path);
        }
        $alumni->delete();

        return response()->json(['message' => 'Data terhapus']);
    }
}
