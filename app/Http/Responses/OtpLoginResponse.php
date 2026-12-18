<?php

namespace App\Http\Responses;

use App\Services\OtpVerificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class OtpLoginResponse implements LoginResponseContract
{
    public function __construct(private readonly OtpVerificationService $otp) {}

    public function toResponse($request): Response
    {
        $user = Auth::guard('web')->user();
        $pendingUserId = $request->session()->get('panemu.pending_login_user_id');

        if (
            ! $user
            || (int) $pendingUserId !== $user->id
            || ! $user->account_verified_at
            || (! $user->email_verified_at && ! $user->phone_verified_at)
        ) {
            Auth::guard('web')->logout();
            $request->session()->forget('panemu.pending_login_user_id');

            throw ValidationException::withMessages([
                'email' => 'Akun belum diverifikasi. Silakan selesaikan verifikasi OTP terlebih dahulu.',
            ]);
        }

        $channel = $user->email_verified_at ? 'email' : 'whatsapp';
        $request->session()->put([
            'panemu.pending_otp_user_id' => $user->id,
            'panemu.pending_otp_purpose' => 'login',
            'panemu.pending_otp_channel' => $channel,
            'panemu.remember' => $request->boolean('remember'),
        ]);
        $request->session()->forget('panemu.pending_login_user_id');
        Auth::guard('web')->logout();

        try {
            $this->otp->send($user, 'login', $channel);
        } catch (ValidationException $exception) {
            return redirect()->route('otp.challenge')->withErrors($exception->errors());
        }

        return redirect()->route('otp.challenge')->with(
            'status',
            $channel === 'email'
                ? 'Kode verifikasi masuk telah dikirim ke email Anda.'
                : 'Kode verifikasi masuk telah dikirim ke WhatsApp Anda.',
        );
    }
}
