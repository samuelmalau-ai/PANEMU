<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\OtpVerificationService;
use App\Services\WhatsAppOtpSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OtpVerificationController extends Controller
{
    public function show(
        Request $request,
        OtpVerificationService $otp,
        WhatsAppOtpSender $whatsapp,
    ): View|RedirectResponse {
        $user = User::find($request->session()->get('panemu.pending_otp_user_id'));
        $purpose = $request->session()->get('panemu.pending_otp_purpose');
        $selectedChannel = $request->session()->get('panemu.pending_otp_channel', 'email');

        if (
            ! $user
            || ! in_array($purpose, ['registration', 'login'], true)
            || ! in_array($selectedChannel, ['email', 'whatsapp'], true)
            || ! $this->isChallengeAllowed($user, $purpose)
        ) {
            $request->session()->forget([
                'panemu.pending_otp_user_id',
                'panemu.pending_otp_purpose',
                'panemu.pending_otp_channel',
            ]);

            return redirect()->route('login');
        }

        return view('auth.verify-otp', [
            'maskedEmail' => $this->maskEmail($user->email),
            'maskedPhone' => $user->phone ? $this->maskPhone($user->phone) : null,
            'selectedChannel' => $selectedChannel,
            'emailAvailable' => $otp->canSend(
                $user,
                $purpose,
                'email',
                $whatsapp,
            ),
            'whatsappAvailable' => $otp->canSend(
                $user,
                $purpose,
                'whatsapp',
                $whatsapp,
            ),
        ]);
    }

    public function verify(Request $request, OtpVerificationService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = User::find($request->session()->get('panemu.pending_otp_user_id'));
        $purpose = $request->session()->get('panemu.pending_otp_purpose');
        $channel = $request->session()->get('panemu.pending_otp_channel', 'email');

        if (
            ! $user
            || ! in_array($purpose, ['registration', 'login'], true)
            || ! in_array($channel, ['email', 'whatsapp'], true)
            || ! $this->isChallengeAllowed($user, $purpose)
        ) {
            $request->session()->forget([
                'panemu.pending_otp_user_id',
                'panemu.pending_otp_purpose',
                'panemu.pending_otp_channel',
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi verifikasi sudah berakhir. Silakan masuk kembali.',
            ]);
        }

        $otp->verify($user, $purpose, $channel, $validated['code']);

        Auth::login($user, (bool) $request->session()->pull('panemu.remember', false));
        $request->session()->forget([
            'panemu.pending_otp_user_id',
            'panemu.pending_otp_purpose',
            'panemu.pending_otp_channel',
            'panemu.pending_login_user_id',
        ]);
        $request->session()->regenerate();

        return $user->roles()->where('slug', 'admin')->exists()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('home');
    }

    public function resend(Request $request, OtpVerificationService $otp): RedirectResponse
    {
        $user = User::find($request->session()->get('panemu.pending_otp_user_id'));
        $purpose = $request->session()->get('panemu.pending_otp_purpose');
        $validated = $request->validate([
            'channel' => ['required', 'in:email,whatsapp'],
        ]);

        if (
            ! $user
            || ! in_array($purpose, ['registration', 'login'], true)
            || ! $this->isChallengeAllowed($user, $purpose)
        ) {
            $request->session()->forget([
                'panemu.pending_otp_user_id',
                'panemu.pending_otp_purpose',
                'panemu.pending_otp_channel',
            ]);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi verifikasi sudah berakhir. Silakan masuk kembali.',
            ]);
        }

        $otp->send($user, $purpose, $validated['channel']);
        $request->session()->put('panemu.pending_otp_channel', $validated['channel']);

        return back()->with('status', $validated['channel'] === 'email'
            ? 'Kode verifikasi baru telah dikirim ke email Anda.'
            : 'Kode verifikasi baru telah dikirim ke WhatsApp Anda.');
    }

    private function isChallengeAllowed(User $user, string $purpose): bool
    {
        return $purpose === 'registration'
            ? $user->account_verified_at === null
            : $user->account_verified_at !== null;
    }

    private function maskEmail(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2);

        return substr($name, 0, 1).str_repeat('*', max(strlen($name) - 1, 3)).'@'.$domain;
    }

    private function maskPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return str_repeat('*', max(strlen($digits) - 4, 4)).substr($digits, -4);
    }
}
