<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Storage;

class AuthController extends Controller
{
    public function showLogin()
    {
        return antigravity('Auth/Login');
    }

    public function showRegister()
    {
        return antigravity('Auth/Register');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            $request->session()->regenerate();

            // Redirect based on role
            $role = Auth::user()->role;
            if ($role === 'Siswa') {
                return redirect()->intended('/siswa/dashboard');
            } elseif ($role === 'admin') {
                return redirect()->intended('/guru/dashboard');
            } else {
                return redirect()->intended('/guru/dashboard');
            }
        }

        return back()->withErrors([
            'email' => 'Kredensial email atau password yang diberikan tidak cocok.',
        ])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'nisn_nip' => 'required|string|max:255|unique:users',
            'role' => 'required|in:Guru_BK,Siswa',
            'password' => 'required|string|min:8',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'nisn_nip' => $request->nisn_nip,
            'role' => $request->role,
            'password' => Hash::make($request->password),
        ]);

        if ($user->role === 'Siswa') {
            // Sinkronkan nilai dengan pengguna akun jika guru sudah mengunggah nilainya
            $records = \App\Models\AcademicRecord::where('nisn', $user->nisn_nip)
                        ->where(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(nama_siswa))'), strtolower(trim($user->name)))
                        ->get();

            if ($records->isNotEmpty()) {
                // Pindahkan kepemilikan nilai ke akun siswa ini
                \App\Models\AcademicRecord::where('nisn', $user->nisn_nip)
                    ->where(\Illuminate\Support\Facades\DB::raw('LOWER(TRIM(nama_siswa))'), strtolower(trim($user->name)))
                    ->update(['user_id' => $user->id]);

                // Hitung dan buat Final Average untuk AI Consultant
                $totalNilai = $records->sum('nilai');
                $jumlahMapel = $records->count();
                $rataRata = $jumlahMapel > 0 ? round($totalNilai / $jumlahMapel, 2) : 0;

                \App\Models\FinalAverage::updateOrCreate(
                    ['user_id' => $user->id],
                    ['rata_rata_keseluruhan' => $rataRata]
                );
            }
        } else if ($user->role === 'Guru_BK') {
            // Cek apakah ini guru pertama yang terdaftar (untuk memulihkan database lama)
            $guruCount = User::where('role', 'Guru_BK')->count();
            if ($guruCount === 1) {
                $seeder = new \Database\Seeders\InitialGuruDataSeeder();
                $seeder->run($user->id);
            }
        }

        Auth::login($user);

        // Redirect based on role
        if ($user->role === 'Siswa') {
            return redirect('/siswa/dashboard');
        } else {
            return redirect('/guru/dashboard');
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'identifier' => 'required|string|max:255',
            'avatar_file' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
        ]);

        $user = Auth::user();
        
        $exists = User::where('nisn_nip', $request->identifier)->where('id', '!=', $user->id)->first();
        if ($exists) {
            return response()->json(['error' => 'NISN/NIP tersebut sudah dipakai akun lain'], 400);
        }

        $user->name = $request->name;
        $user->nisn_nip = $request->identifier;

        if ($request->hasFile('avatar_file')) {
            // Delete old avatar if exists
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $path = $request->file('avatar_file')->store('avatars', 'public');
            $user->avatar = $path;
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully',
            'avatar_url' => $user->avatar ? asset('storage/' . $user->avatar) : null
        ]);
    }

    public function deleteAccount(Request $request)
    {
        $user = Auth::user();
        
        // Selamatkan data akademik siswa agar tidak terhapus (karena foreign cascade)
        if ($user->role === 'Siswa') {
            $guru = User::where('role', 'Guru_BK')->first();
            if ($guru) {
                \App\Models\AcademicRecord::where('user_id', $user->id)
                    ->update(['user_id' => $guru->id]);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $user->delete();

        return response()->json(['message' => 'Akun berhasil dihapus.']);
    }

    public function showForgotPassword()
    {
        return antigravity('Auth/ForgotPassword');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::broker()->sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
                    ? back()->with(['status' => __($status)])
                    : back()->withErrors(['email' => __($status)]);
    }

    public function showResetPassword(Request $request, $token = null)
    {
        return antigravity('Auth/ResetPassword', ['token' => $token, 'email' => $request->email]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
                    ? redirect('/login')->with('status', __($status))
                    : back()->withErrors(['email' => [__($status)]]);
    }
}
