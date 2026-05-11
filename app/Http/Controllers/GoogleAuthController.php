<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['email' => 'Gagal masuk dengan Google.']);
        }

        $user = User::where('google_id', $googleUser->id)->first();

        if (!$user) {
            $user = User::where('email', $googleUser->email)->first();

            if ($user) {
                // Link account
                $user->update([
                    'google_id' => $googleUser->id,
                    'avatar_google' => $googleUser->avatar,
                ]);
            } else {
                // Create new user
                $user = User::create([
                    'name' => $googleUser->name,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'avatar_google' => $googleUser->avatar,
                    'password' => Hash::make(Str::random(24)),
                    'role' => null, // Will select later
                ]);
            }
        }

        Auth::login($user);

        if (!$user->role) {
            return redirect('/select-role');
        }

        return $user->role === 'Siswa' ? redirect('/siswa/dashboard') : redirect('/guru/dashboard');
    }

    public function showSelectRole()
    {
        if (!Auth::check() || Auth::user()->role) {
            return redirect('/');
        }
        return antigravity('Auth/SelectRole');
    }

    public function updateRole(Request $request)
    {
        $request->validate([
            'role' => 'required|in:Guru_BK,Siswa',
            'nisn_nip' => 'required|string|unique:users,nisn_nip,' . Auth::id(),
        ]);

        $user = Auth::user();
        $user->update([
            'role' => $request->role,
            'nisn_nip' => $request->nisn_nip,
        ]);

        // Logic similar to register in AuthController for synchronization
        if ($user->role === 'Siswa') {
            $records = \App\Models\AcademicRecord::where('nisn', $user->nisn_nip)
                        ->where(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(nama_siswa))'), strtolower(trim($user->name)))
                        ->get();

            if ($records->isNotEmpty()) {
                \App\Models\AcademicRecord::where('nisn', $user->nisn_nip)
                    ->where(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(nama_siswa))'), strtolower(trim($user->name)))
                    ->update(['user_id' => $user->id]);

                $totalNilai = $records->sum('nilai');
                $jumlahMapel = $records->count();
                $rataRata = $jumlahMapel > 0 ? round($totalNilai / $jumlahMapel, 2) : 0;

                \App\Models\FinalAverage::updateOrCreate(
                    ['user_id' => $user->id],
                    ['rata_rata_keseluruhan' => $rataRata]
                );
            }
        } else if ($user->role === 'Guru_BK') {
            $guruCount = User::where('role', 'Guru_BK')->count();
            if ($guruCount === 1) {
                $seeder = new \Database\Seeders\InitialGuruDataSeeder();
                $seeder->run($user->id);
            }
        }

        return response()->json(['message' => 'Role updated successfully', 'redirect' => $user->role === 'Siswa' ? '/siswa/dashboard' : '/guru/dashboard']);
    }
}
