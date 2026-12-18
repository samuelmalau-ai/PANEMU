<?php

namespace App\Http\Controllers;

use App\Models\FarmerProfile;
use App\Models\ResellerProfile;
use App\Models\User;
use App\Services\OtpVerificationService;
use App\Services\WhatsAppOtpSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SellerStoreProfileController extends Controller
{
    private const SELLER_TYPES = ['farmer', 'reseller'];

    private const OPERATING_DAYS = [
        'mon' => 'Senin',
        'tue' => 'Selasa',
        'wed' => 'Rabu',
        'thu' => 'Kamis',
        'fri' => 'Jumat',
        'sat' => 'Sabtu',
        'sun' => 'Minggu',
    ];

    private const PENDING_CONTACT_SESSION_KEY = 'panemu.seller.pending_contact';

    public function edit(Request $request): View
    {
        [$sellerType, $profile, $sellerTypes] = $this->profileFor($request, $request->query('seller_type'));
        $storeName = $sellerType === 'farmer' ? $profile->farm_name : $profile->store_name;

        return view('dashboard.seller-store-profile', [
            'sellerType' => $sellerType,
            'sellerTypes' => $sellerTypes,
            'profile' => $profile,
            'user' => $request->user(),
            'storeName' => $storeName ?? '',
            'sellerLabel' => $sellerType === 'farmer' ? 'Petani' : 'Reseller',
            'operatingDays' => self::OPERATING_DAYS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        [$sellerType, $profile] = $this->profileFor($request, $request->input('seller_type'));

        $validated = $request->validate([
            'seller_type' => ['required', Rule::in($this->sellerTypes($request->user()))],
            'store_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'operating_days' => ['required', 'array', 'min:1'],
            'operating_days.*' => ['required', 'distinct', Rule::in(array_keys(self::OPERATING_DAYS))],
            'opening_time' => ['required', 'date_format:H:i'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
            'store_status' => ['required', Rule::in(['active', 'holiday'])],
            'holiday_note' => ['nullable', 'string', 'max:1000'],
            'store_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);
        if (
            ! $profile->exists
            && (! filled($request->user()->phone) || $request->user()->phone_verified_at === null)
        ) {
            throw ValidationException::withMessages([
                'phone' => 'Verifikasi nomor WhatsApp di Profil Saya sebelum membuat profil toko.',
            ]);
        }

        $oldImagePath = $profile->profile_image_path;
        $newImagePath = null;
        if ($request->hasFile('store_image')) {
            $newImagePath = $request->file('store_image')->store('seller-stores', 'public');

            if (! is_string($newImagePath)) {
                throw new RuntimeException('Foto profil toko gagal disimpan. Silakan coba kembali.');
            }
        }

        $attributes = [
            'description' => $validated['description'] ?? null,
            'province' => $validated['province'],
            'city' => $validated['city'],
            'district' => $validated['district'] ?? null,
            'village' => $validated['village'] ?? null,
            'address' => $validated['address'] ?? null,
            'operating_days' => $validated['operating_days'],
            'opening_time' => $validated['opening_time'],
            'closing_time' => $validated['closing_time'],
            'store_status' => $validated['store_status'],
            'holiday_note' => $validated['holiday_note'] ?? null,
        ];
        if (! $profile->exists) {
            $attributes['phone'] = $request->user()->phone;
            $attributes['contact_email'] = $request->user()->email_verified_at !== null
                ? $request->user()->email
                : null;
        }
        $attributes[$sellerType === 'farmer' ? 'farm_name' : 'store_name'] = $validated['store_name'];

        if ($newImagePath !== null) {
            $attributes['profile_image_path'] = $newImagePath;
        }

        try {
            DB::transaction(function () use ($profile, $attributes, $request): void {
                $profile->fill($attributes);
                if (! $profile->exists) {
                    $profile->user()->associate($request->user());
                }
                $profile->save();
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        if ($oldImagePath !== null && $newImagePath !== null && $oldImagePath !== $newImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('seller.store-profile.edit', ['seller_type' => $sellerType])
            ->with('status', 'Profil toko berhasil diperbarui.');
    }

    public function contactEdit(Request $request): View
    {
        [$sellerType, $profile] = $this->profileFor($request, $request->query('seller_type'));
        abort_unless($profile->exists, 404);
        $channel = $request->query('channel');
        abort_unless(in_array($channel, ['email', 'whatsapp'], true), 404);

        return view('dashboard.seller-store-contact-edit', [
            'sellerType' => $sellerType,
            'channel' => $channel,
            'currentDestination' => $channel === 'email' ? $profile->contact_email : $profile->phone,
        ]);
    }

    public function requestContactChange(
        Request $request,
        OtpVerificationService $otp,
        WhatsAppOtpSender $whatsapp,
    ): RedirectResponse {
        [$sellerType, $profile] = $this->profileFor($request, $request->input('seller_type'));
        abort_unless($profile->exists, 404);
        $channel = $request->input('channel');
        abort_unless(in_array($channel, ['email', 'whatsapp'], true), 404);

        $destinationRules = $channel === 'email'
            ? ['required', 'email', 'max:255']
            : ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s()-]{8,20}$/'];
        $validated = $request->validate([
            'seller_type' => ['required', Rule::in($this->sellerTypes($request->user()))],
            'channel' => ['required', Rule::in(['email', 'whatsapp'])],
            'destination' => $destinationRules,
        ]);
        $destination = trim($validated['destination']);
        $currentDestination = $channel === 'email' ? $profile->contact_email : $profile->phone;
        $sameDestination = $channel === 'email'
            ? strcasecmp((string) $currentDestination, $destination) === 0
            : preg_replace('/\D+/', '', (string) $currentDestination) === preg_replace('/\D+/', '', $destination);

        if ($sameDestination) {
            return redirect()
                ->route('seller.store-profile.edit', ['seller_type' => $sellerType])
                ->with('status', 'Kontak toko masih sama; tidak ada perubahan yang perlu diverifikasi.');
        }

        $otp->sendTo($request->user(), 'seller_contact', $channel, $destination, $whatsapp);
        $request->session()->put(self::PENDING_CONTACT_SESSION_KEY, [
            'user_id' => $request->user()->id,
            'seller_type' => $sellerType,
            'profile_id' => $profile->getKey(),
            'channel' => $channel,
            'destination' => $destination,
        ]);

        return redirect()->route('seller.store-profile.contact.challenge')->with(
            'status',
            $channel === 'email'
                ? 'Kode verifikasi telah dikirim ke email toko yang baru.'
                : 'Kode verifikasi telah dikirim ke WhatsApp toko yang baru.',
        );
    }

    public function contactChallenge(Request $request): View|RedirectResponse
    {
        $pending = $this->pendingContact($request);
        if ($pending === null) {
            return redirect()->route('seller.store-profile.edit')->withErrors([
                'code' => 'Tidak ada perubahan kontak toko yang menunggu verifikasi.',
            ]);
        }

        return view('dashboard.seller-store-contact-challenge', [
            'channel' => $pending['channel'],
            'sellerType' => $pending['seller_type'],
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
            return redirect()->route('seller.store-profile.edit')->withErrors([
                'code' => 'Sesi verifikasi kontak toko sudah berakhir. Silakan ajukan perubahan kembali.',
            ]);
        }

        $otp->verify(
            $request->user(),
            'seller_contact',
            $pending['channel'],
            $validated['code'],
            $pending['destination'],
        );
        [, $profile] = $this->profileFor($request, $pending['seller_type']);
        abort_unless((int) $profile->getKey() === $pending['profile_id'], 404);

        $attribute = $pending['channel'] === 'email' ? 'contact_email' : 'phone';
        $profile->forceFill([$attribute => $pending['destination']])->save();
        $request->session()->forget(self::PENDING_CONTACT_SESSION_KEY);

        return redirect()
            ->route('seller.store-profile.edit', ['seller_type' => $pending['seller_type']])
            ->with('status', 'Kontak toko baru berhasil diverifikasi dan disimpan.');
    }

    public function resendContactCode(Request $request, OtpVerificationService $otp, WhatsAppOtpSender $whatsapp): RedirectResponse
    {
        $pending = $this->pendingContact($request);
        if ($pending === null) {
            return redirect()->route('seller.store-profile.edit')->withErrors([
                'code' => 'Sesi verifikasi kontak toko sudah berakhir. Silakan ajukan perubahan kembali.',
            ]);
        }

        $otp->sendTo(
            $request->user(),
            'seller_contact',
            $pending['channel'],
            $pending['destination'],
            $whatsapp,
        );

        return back()->with('status', 'Kode verifikasi baru telah dikirim.');
    }

    /** @return array{0: string, 1: Model, 2: list<string>} */
    private function profileFor(Request $request, mixed $requestedType): array
    {
        $user = $request->user();
        $sellerTypes = $this->sellerTypes($user);
        abort_if($sellerTypes === [], 403);

        $sellerType = is_string($requestedType) && in_array($requestedType, $sellerTypes, true)
            ? $requestedType
            : $sellerTypes[0];
        $profile = $sellerType === 'farmer'
            ? ($user->farmerProfile ?? new FarmerProfile)
            : ($user->resellerProfile ?? new ResellerProfile);

        abort_unless(! $profile->exists || $profile->review_status === 'approved', 404);
        if (! $profile->exists) {
            $profile->phone = $user->phone_verified_at !== null ? $user->phone : null;
            $profile->contact_email = $user->email_verified_at !== null ? $user->email : null;
        }

        return [$sellerType, $profile, $sellerTypes];
    }

    /**
     * @return list<string>
     */
    private function sellerTypes(User $user): array
    {
        return array_values(array_intersect(
            self::SELLER_TYPES,
            $user->approvedSellerTypes(),
        ));
    }

    /**
     * @return array{user_id: int, seller_type: string, profile_id: int, channel: string, destination: string}|null
     */
    private function pendingContact(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_CONTACT_SESSION_KEY);

        if (
            ! is_array($pending)
            || ($pending['user_id'] ?? null) !== $request->user()->id
            || ! in_array($pending['seller_type'] ?? null, self::SELLER_TYPES, true)
            || ! is_int($pending['profile_id'] ?? null)
            || ! in_array($pending['channel'] ?? null, ['email', 'whatsapp'], true)
            || ! is_string($pending['destination'] ?? null)
            || $pending['destination'] === ''
        ) {
            $request->session()->forget(self::PENDING_CONTACT_SESSION_KEY);

            return null;
        }

        [$sellerType, $profile] = $this->profileFor($request, $pending['seller_type']);
        if ($sellerType !== $pending['seller_type'] || (int) $profile->getKey() !== $pending['profile_id']) {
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
