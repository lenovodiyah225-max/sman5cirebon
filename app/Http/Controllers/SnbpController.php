<?php

namespace App\Http\Controllers;

use App\Models\SnbpSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SnbpController extends Controller
{
    // Siswa menyimpan atau mengupdate pilihan PTN mereka
    public function store(Request $request)
    {
    $validated = $request->validate([
        'ptn_1'   => 'required|string',
        'prodi_1' => 'required|string',
        'ptn_2'   => 'nullable|string',
        'prodi_2' => 'nullable|string',
    ]);

    \App\Models\SnbpSubmission::updateOrCreate(
        ['user_id' => auth()->id()],
        array_merge($validated, ['status' => 'Submitted'])
    );

    return redirect()->back()->with('success', 'Pilihan PTN berhasil disimpan!');
    }

    // Siswa melihat halaman aspirasi PTN mereka
    public function showAspirasi()
    {
        if (Auth::user()->role !== 'Siswa') return redirect('/guru/dashboard');
        
        $snbp = SnbpSubmission::where('user_id', Auth::id())->first();
        
        return antigravity('Siswa/Aspirasi', [
            'snbp' => $snbp,
            'form' => [
                'ptn_1' => $snbp->ptn_1 ?? '',
                'prodi_1' => $snbp->prodi_1 ?? '',
                'ptn_2' => $snbp->ptn_2 ?? '',
                'prodi_2' => $snbp->prodi_2 ?? ''
            ]
        ]);
    }

    // Guru BK melihat daftar semua pilihan siswa
    public function showMonitoring(Request $request)
    {
        if (Auth::user()->role !== 'Guru_BK') {
            return redirect('/siswa/dashboard');
        }

        $submissions = SnbpSubmission::with('user:id,name,nisn_nip')->get();
        
        return antigravity('Guru/AspirasiMonitoring', [
            'snbpList' => $submissions,
            'searchQuery' => ''
        ]);
    }

    // API: Guru BK melihat daftar semua pilihan siswa (JSON)
    public function index()
    {
        if (Auth::user()->role !== 'Guru_BK') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $submissions = SnbpSubmission::with('user:id,name,nisn_nip')->get();
        return response()->json($submissions);
    }
}
