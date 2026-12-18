<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\OtpVerificationService;
use App\Services\WhatsAppOtpSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const PENDING_CONTACT_SESSION_KEY = 'panemu.profile.pending_contact';

    public function show(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.profile', [
            'user' => $user,
            'profile' => $user->profile,
            'roles' => $user->roles()->orderBy('name')->get(),
        ]);
    }

    public function addBuyerRole(Request $request): RedirectResponse
    {
        $buyerRoleId = Role::query()->where('slug', 'buyer')->value('id');
        if ($buyerRoleId === null) {
            throw ValidationException::withMessages([
                'role' => 'Role Pembeli belum tersedia. Silakan hubungi administrator.',
            ]);
        }

        $request->user()->roles()->syncWithoutDetaching([$buyerRoleId]);

        return redirect()->route('profile.show')->with(
            'status',
            'Role Pembeli berhasil ditambahkan. Keranjang dan asisten belanja kini tersedia untuk akun Anda.',
        );
    }

    public function update(
        Request $request,
        OtpVerificationService $otp,
        WhatsAppOtpSender $whatsapp,
    ): RedirectResponse {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^\+?[0-9\s()-]{8,20}$/',
                Rule::unique(User::class, 'phone')->ignore($user->id),
            ],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);

        $submittedPhone = filled($validated['phone'] ?? null) ? trim($validated['phone']) : null;
        $emailChanged = strcasecmp($validated['email'], $user->email) !== 0;
        $phoneChanged = $submittedPhone !== $user->phone;

        if ($emailChanged && $phoneChanged) {
            throw ValidationException::withMessages([
                'email' => 'Ubah dan verifikasi email atau nomor WhatsApp satu per satu.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $submittedPhone, $phoneChanged): void {
            $user->name = $validated['name'];
            if ($phoneChanged && $submittedPhone === null) {
                $user->phone = null;
                $user->phone_verified_at = null;
            }
            $user->save();

            UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                ['address' => $validated['address'] ?? null],
            );
        });

        if (! $emailChanged && ! $phoneChanged) {
            return redirect()->route('profile.show')->with('status', 'Profil berhasil diperbarui.');
        }

        if ($phoneChanged && $submittedPhone === null) {
            return redirect()->route('profile.show')->with('status', 'Nomor WhatsApp berhasil dihapus dari profil.');
        }

        $channel = $emailChanged ? 'email' : 'whatsapp';
        $destination = $emailChanged ? $validated['email'] : $submittedPhone;

        $otp->sendTo($user, 'profile_contact', $channel, $destination, $whatsapp);
        $request->session()->put(self::PENDING_CONTACT_SESSION_KEY, [
            'user_id' => $user->id,
            'channel' => $channel,
            'destination' => $destination,
        ]);

        return redirect()->route('profile.contact.challenge')->with(
            'status',
            $channel === 'email'
                ? 'Kode verifikasi telah dikirim ke alamat email baru.'
                : 'Kode verifikasi telah dikirim ke nomor WhatsApp baru.',
        );
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $pending = $this->pendingContact($request);
        if ($pending === null) {
            return redirect()->route('profile.show')->withErrors([
                'code' => 'Tidak ada perubahan kontak yang menunggu verifikasi.',
            ]);
        }

        return view('dashboard.profile-contact-challenge', [
            'channel' => $pending['channel'],
            'maskedDestination' => $pending['channel'] === 'email'
                ? $this->maskEmail($pending['destination'])
                : $this->maskPhone($pending['destination']),
        ]);
    }

    public function verifyContact(Request $request, OtpVerificationService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $pending = $this->pendingContact($request);
        if ($pending === null) {
            return redirect()->route('profile.show')->withErrors([
                'code' => 'Sesi verifikasi kontak sudah berakhir. Silakan ajukan perubahan kembali.',
            ]);
        }

        $user = $request->user();
        $otp->verify(
            $user,
            'profile_contact',
            $pending['channel'],
            $validated['code'],
            $pending['destination'],
        );

        DB::transaction(function () use ($user, $pending): void {
            $duplicateContact = User::query()
                ->whereKeyNot($user->id)
                ->where($pending['channel'] === 'email' ? 'email' : 'phone', $pending['destination'])
                ->exists();

            if ($duplicateContact) {
                throw ValidationException::withMessages([
                    'code' => 'Kontak ini sudah digunakan akun lain. Ajukan perubahan dengan kontak berbeda.',
                ]);
            }

            $attributes = $pending['channel'] === 'email'
                ? ['email' => $pending['destination'], 'email_verified_at' => now()]
                : ['phone' => $pending['destination'], 'phone_verified_at' => now()];

            $user->forceFill($attributes)->save();
        });

        $request->session()->forget(self::PENDING_CONTACT_SESSION_KEY);

        return redirect()->route('profile.show')->with('status', 'Kontak baru berhasil diverifikasi dan disimpan.');
    }

    public function resendContactCode(
        Request $request,
        OtpVerificationService $otp,
        WhatsAppOtpSender $whatsapp,
    ): RedirectResponse {
        $pending = $this->pendingContact($request);
        if ($pending === null) {
            return redirect()->route('profile.show')->withErrors([
                'code' => 'Sesi verifikasi kontak sudah berakhir. Silakan ajukan perubahan kembali.',
            ]);
        }

        $otp->sendTo(
            $request->user(),
            'profile_contact',
            $pending['channel'],
            $pending['destination'],
            $whatsapp,
        );

        return back()->with('status', 'Kode verifikasi baru telah dikirim.');
    }

    /**
     * @return array{user_id: int, channel: string, destination: string}|null
     */
    private function pendingContact(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_CONTACT_SESSION_KEY);

        if (
            ! is_array($pending)
            || ($pending['user_id'] ?? null) !== $request->user()->id
            || ! in_array($pending['channel'] ?? null, ['email', 'whatsapp'], true)
            || ! is_string($pending['destination'] ?? null)
            || $pending['destination'] === ''
        ) {
            $request->session()->forget(self::PENDING_CONTACT_SESSION_KEY);

            return null;
        }

        return $pending;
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
