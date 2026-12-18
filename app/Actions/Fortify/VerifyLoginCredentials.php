<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\OtpVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class VerifyLoginCredentials
{
    public function __construct(private readonly OtpVerificationService $otp) {}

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
            $request->session()->forget('panemu.pending_login_user_id');
            $request->session()->put([
                'panemu.pending_otp_user_id' => $user->id,
                'panemu.pending_otp_purpose' => 'registration',
                'panemu.pending_otp_channel' => 'email',
            ]);

            try {
                $this->otp->send($user, 'registration', 'email');
            } catch (ValidationException $exception) {
                return redirect()->route('otp.challenge')->withErrors($exception->errors());
            }

            return redirect()->route('otp.challenge')->with(
                'status',
                'Akun belum diverifikasi. Kode verifikasi pendaftaran telah dikirim ke email Anda.',
            );
        }

        // Simpan ID pengguna untuk tahapan OTP berikutnya.
        // Belum membuat sesi autentikasi.
        $request->session()->put('panemu.pending_login_user_id', $user->id);

        return $next($request);
    }
}
