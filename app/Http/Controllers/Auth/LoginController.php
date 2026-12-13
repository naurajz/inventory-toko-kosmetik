<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Request\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    private const PESAN_GAGAL = 'Username atau password tidak sesuai.';
    private const ROLE_VALID  = ['Administrator', 'Kasir', 'Staf Gudang'];
    private const MAKS_GAGAL  = 5;
    private const KUNCI_DETIK = 60;

    public function showLoginForm(Request $request)
    {
        if ($request->session()->has('iduser')) {
            return $this->redirectByRole((string) $request->session()->get('nama_role'), $request);
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $data     = $request->validated();
        $username = trim($data['username']);
        $password = $data['password'];

        $kunciUserIp = 'login:user-ip:' . Str::lower($username) . '|' . $request->ip();
        $kunciIp     = 'login:ip:' . $request->ip();

        if (
            RateLimiter::tooManyAttempts($kunciUserIp, self::MAKS_GAGAL) ||
            RateLimiter::tooManyAttempts($kunciIp, self::MAKS_GAGAL * 4)
        ) {
            $detik = max(
                RateLimiter::availableIn($kunciUserIp),
                RateLimiter::availableIn($kunciIp)
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['login' => "Terlalu banyak percobaan gagal. Coba lagi dalam {$detik} detik."]);
        }

        // BERUBAH: SELECT * dari VIEW; kolom memakai alias view.
        $baris = DB::select(
            'SELECT * FROM v_data_user WHERE nama_pengguna = ? LIMIT 1',
            [$username]
        );

        $user           = $baris[0] ?? null;
        $storedPassword = $user->kata_sandi ?? null;

        $cocok = $user !== null
            && $this->passwordCocok($password, $storedPassword)
            && in_array($user->role_name, self::ROLE_VALID, true);

        if (! $cocok) {
            RateLimiter::hit($kunciUserIp, self::KUNCI_DETIK);
            RateLimiter::hit($kunciIp, self::KUNCI_DETIK);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['login' => self::PESAN_GAGAL]);
        }

        // BERUBAH: DB::update diganti DB::statement (aturan proyek).
        if (! $this->isModernHash($storedPassword)) {
            DB::statement(
                'UPDATE user SET password = ? WHERE iduser = ?',
                [Hash::make($password), (int) $user->user_id]
            );
        }

        RateLimiter::clear($kunciUserIp);
        RateLimiter::clear($kunciIp);

        $request->session()->regenerate();

        // Kunci session TIDAK berubah, supaya Service dan middleware tetap jalan.
        $request->session()->put([
            'iduser'    => (int) $user->user_id,
            'username'  => $user->nama_pengguna,
            'idrole'    => (int) $user->role_id,
            'nama_role' => $user->role_name,
        ]);

        return $this->redirectByRole($user->role_name, $request);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda telah keluar.');
    }

    private function redirectByRole(string $roleName, Request $request)
    {
        return match ($roleName) {
            'Administrator' => redirect()->intended(route('admin.dashboard')),
            'Kasir'         => redirect()->intended(route('kasir.dashboard')),
            'Staf Gudang'   => redirect()->intended(route('gudang.dashboard')),
            default         => $this->resetInvalidSession($request),
        };
    }

    private function resetInvalidSession(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return view('auth.login');
    }

    private function isModernHash(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return str_starts_with($value, '$2y$')
            || str_starts_with($value, '$2a$')
            || str_starts_with($value, '$2b$')
            || str_starts_with($value, '$argon2i$')
            || str_starts_with($value, '$argon2id$');
    }

    private function passwordCocok(string $password, ?string $storedPassword): bool
    {
        if ($storedPassword === null || $storedPassword === '') {
            return false;
        }

        if ($this->isModernHash($storedPassword)) {
            return Hash::check($password, $storedPassword);
        }

        // Jika password lama di database berupa MD5 atau SHA-256, sesuaikan baris di bawah ini:
        // Contoh MD5:    return hash_equals(strtolower($storedPassword), md5($password));
        // Contoh SHA256: return hash_equals(strtolower($storedPassword), hash('sha256', $password));

        return hash_equals($storedPassword, $password);
    }
}
