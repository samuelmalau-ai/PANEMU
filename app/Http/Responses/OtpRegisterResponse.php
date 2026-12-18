<?php

namespace App\Http\Responses;

use App\Services\OtpVerificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

class OtpRegisterResponse implements RegisterResponseContract
{
    public function __construct(private readonly OtpVerificationService $otp) {}

    public function toResponse($request): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user) {
            return redirect()->route('register')->withErrors([
                'email' => 'Pendaftaran tidak dapat dilanjutkan. Silakan coba kembali.',
            ]);
        }

        $request->session()->put([
            'panemu.pending_otp_user_id' => $user->id,
            'panemu.pending_otp_purpose' => 'registration',
            'panemu.pending_otp_channel' => 'email',
        ]);
        Auth::guard('web')->logout();

        try {
            $this->otp->send($user, 'registration');
        } catch (ValidationException $exception) {
            return redirect()->route('otp.challenge')->withErrors($exception->errors());
        }

        return redirect()->route('otp.challenge')
            ->with('status', 'Kode verifikasi telah dikirim ke email Anda.');
    }
}
