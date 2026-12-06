<?php

namespace App\Http\Controllers\Api;

use App\Models\Pengguna;
use App\Support\Presenters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'identifier' => 'required|string|max:150',
            'password'   => 'required|string|max:255',
        ]);

        $id = mb_strtolower(trim($data['identifier']));

        $query = Pengguna::query()->where('status', 'AKTIF');
        if (str_contains($id, '@')) {
            $query->where('email', $id);
        } else {
            // Tabel tidak punya kolom username: "budi" cocok dengan budi@... (harus unik).
            $query->where('email', 'like', addcslashes($id, '%_\\') . '@%');
        }
        $matches = $query->limit(2)->get();
        $user = $matches->count() === 1 ? $matches->first() : null;

        if (! $user || ! $this->passwordMatches($data['password'], (string) $user->kata_sandi)) {
            return response()->json(['message' => 'Email/username atau kata sandi salah.'], 422);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(Presenters::user($user));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function me(Request $request)
    {
        return response()->json(Presenters::user($request->user()));
    }

    private function passwordMatches(string $plain, string $hash): bool
    {
        try {
            return Hash::check($plain, $hash);
        } catch (\RuntimeException $e) {
            // Sandi di database belum di-hash (data contoh). Jalankan: php artisan wargaku:hash-passwords
            return false;
        }
    }
}
