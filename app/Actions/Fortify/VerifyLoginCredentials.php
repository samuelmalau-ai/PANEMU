<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class VerifyLoginCredentials
{
    public function handle(Request $request, $next)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($request->email))
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                Fortify::username() => [trans('auth.failed')],
            ]);
        }

        if (! $user->account_verified_at) {
            throw ValidationException::withMessages([
                Fortify::username() => [
                    'Akun belum diverifikasi. Silakan selesaikan verifikasi OTP terlebih dahulu.',
                ],
            ]);
        }

        // Simpan ID pengguna untuk tahapan OTP berikutnya.
        // Belum membuat sesi autentikasi.
        $request->session()->put('panemu.pending_login_user_id', $user->id);

        return $next($request);
    }
}
