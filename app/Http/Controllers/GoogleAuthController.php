<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    private const ROLE_SELECTION_SESSION_KEY = 'panemu.pending_google_role_selection';

    private const SELECTABLE_ROLES = ['buyer', 'farmer', 'reseller'];

    public function redirect(): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di .env.',
            ]);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'email', 'profile'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di .env.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi login Google tidak valid atau sudah berakhir. Silakan coba kembali.',
            ]);
        } catch (GuzzleException $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'email' => 'Login Google sedang tidak tersedia. Silakan coba kembali.',
            ]);
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();
        $emailVerified = $googleUser->getRaw()['email_verified'] ?? $googleUser->getRaw()['verified_email'] ?? false;

        if (! $email || ! $googleId || $emailVerified !== true) {
            return redirect()->route('login')->withErrors([
                'email' => 'Google tidak memberikan email terverifikasi untuk akun ini.',
            ]);
        }

        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->where('email', strtolower($email))->first();

        if (! $user) {
            $this->storePendingGoogleAccount($request, null, $googleId, $email, $googleUser->getName());

            return redirect()->route('auth.google.role-selection');
        }

        $linkedGoogleId = $user->getAttribute('google_id');
        if ($linkedGoogleId !== null && $linkedGoogleId !== $googleId) {
            return redirect()->route('login')->withErrors([
                'email' => 'Email ini sudah terhubung dengan akun Google yang berbeda.',
            ]);
        }

        if (! $user->roles()->exists() && ! $this->hasSellerApplication($user)) {
            $this->storePendingGoogleAccount($request, (int) $user->getKey(), $googleId, $email, $googleUser->getName());

            return redirect()->route('auth.google.role-selection');
        }

        $this->connectGoogleAccount($user, $googleId);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        if (! $user->roles()->exists()) {
            return redirect()->route('home');
        }

        return $user->roles()->where('slug', 'admin')->exists()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('home');
    }

    public function showRoleSelection(Request $request): View|RedirectResponse
    {
        $googleAccount = $this->pendingGoogleAccount($request);
        if ($googleAccount === null) {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi pemilihan role tidak tersedia. Silakan masuk dengan Google kembali.',
            ]);
        }

        if (isset($googleAccount['user_id'])) {
            $user = User::query()->find($googleAccount['user_id']);
            if ($user === null) {
                $request->session()->forget(self::ROLE_SELECTION_SESSION_KEY);

                return redirect()->route('login')->withErrors([
                    'email' => 'Akun PANEMU tidak ditemukan. Silakan masuk dengan Google kembali.',
                ]);
            }

            $linkedGoogleId = $user->getAttribute('google_id');
            if ($linkedGoogleId !== null && $linkedGoogleId !== $googleAccount['google_id']) {
                $request->session()->forget(self::ROLE_SELECTION_SESSION_KEY);

                return redirect()->route('login')->withErrors([
                    'email' => 'Email ini sudah terhubung dengan akun Google yang berbeda.',
                ]);
            }

            if ($user->roles()->exists() || $this->hasSellerApplication($user)) {
                $this->connectGoogleAccount($user, $googleAccount['google_id']);
                $request->session()->forget(self::ROLE_SELECTION_SESSION_KEY);
                Auth::guard('web')->login($user);
                $request->session()->regenerate();

                if (! $user->roles()->exists()) {
                    return redirect()->route('home');
                }

                return $user->roles()->where('slug', 'admin')->exists()
                    ? redirect()->route('admin.dashboard')
                    : redirect()->route('home');
            }
        }

        return view('auth.google-role-selection', [
            'googleAccount' => $googleAccount,
            'roleOptions' => [
                [
                    'slug' => 'farmer',
                    'label' => 'Petani',
                    'icon' => 'agriculture',
                    'description' => 'Ajukan profil usaha tani untuk mulai menjual hasil panen.',
                    'benefits' => ['Tampilkan usaha tani', 'Kelola produk setelah disetujui admin'],
                    'note' => 'Hak menjual aktif setelah pengajuan disetujui admin.',
                ],
                [
                    'slug' => 'buyer',
                    'label' => 'Pembeli',
                    'icon' => 'shopping_basket',
                    'description' => 'Temukan dan beli hasil pertanian dari marketplace PANEMU.',
                    'benefits' => ['Jelajahi produk pertanian', 'Gunakan keranjang dan asisten belanja AI'],
                    'note' => 'Anda dapat mengajukan role penjual nanti tanpa menghapus role Pembeli.',
                ],
                [
                    'slug' => 'reseller',
                    'label' => 'Reseller',
                    'icon' => 'storefront',
                    'description' => 'Ajukan profil toko reseller untuk menjual kembali produk pertanian.',
                    'benefits' => ['Ajukan profil toko reseller', 'Kelola produk setelah disetujui admin'],
                    'note' => 'Hak reseller aktif setelah pengajuan disetujui admin.',
                ],
            ],
        ]);
    }

    public function storeRoleSelection(Request $request): RedirectResponse
    {
        $googleAccount = $this->pendingGoogleAccount($request);
        if ($googleAccount === null) {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi pemilihan role tidak tersedia. Silakan masuk dengan Google kembali.',
            ]);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(self::SELECTABLE_ROLES)],
        ]);

        $user = DB::transaction(function () use ($googleAccount, $validated): User {
            if (isset($googleAccount['user_id'])) {
                $user = User::query()->lockForUpdate()->findOrFail($googleAccount['user_id']);
            } else {
                $user = User::query()
                    ->where('google_id', $googleAccount['google_id'])
                    ->lockForUpdate()
                    ->first();

                if ($user === null) {
                    $user = User::query()
                        ->where('email', $googleAccount['email'])
                        ->lockForUpdate()
                        ->first();
                }
            }

            $linkedGoogleId = $user?->getAttribute('google_id');
            if ($linkedGoogleId !== null && $linkedGoogleId !== $googleAccount['google_id']) {
                throw ValidationException::withMessages([
                    'role' => 'Email ini sudah terhubung dengan akun Google yang berbeda.',
                ]);
            }

            if ($user === null) {
                $user = User::create([
                    'name' => $googleAccount['name'] ?: Str::before($googleAccount['email'], '@'),
                    'email' => $googleAccount['email'],
                    'password' => Str::random(64),
                    'google_id' => $googleAccount['google_id'],
                    'email_verified_at' => now(),
                    'account_verified_at' => now(),
                ]);
            } else {
                $this->connectGoogleAccount($user, $googleAccount['google_id']);
            }

            if ($validated['role'] === 'buyer') {
                $buyerRoleId = Role::query()->where('slug', 'buyer')->value('id');
                if ($buyerRoleId === null) {
                    throw ValidationException::withMessages([
                        'role' => 'Role Pembeli belum tersedia. Silakan hubungi administrator.',
                    ]);
                }

                $user->roles()->syncWithoutDetaching([$buyerRoleId]);
            }

            return $user;
        });

        $request->session()->forget(self::ROLE_SELECTION_SESSION_KEY);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        if ($validated['role'] === 'buyer') {
            return redirect()->route('home');
        }

        return redirect()->route('seller.application.create', [
            'seller_type' => $validated['role'],
        ]);
    }

    public function cancelRoleSelection(Request $request): RedirectResponse
    {
        $request->session()->forget(self::ROLE_SELECTION_SESSION_KEY);

        return redirect()->route('login')->with('status', 'Pemilihan role dibatalkan.');
    }

    /**
     * @return array{user_id?: int, google_id: string, email: string, name: string}|null
     */
    private function pendingGoogleAccount(Request $request): ?array
    {
        $account = $request->session()->get(self::ROLE_SELECTION_SESSION_KEY);

        if (
            ! \is_array($account)
            || ! \is_string($account['google_id'] ?? null)
            || $account['google_id'] === ''
            || ! \is_string($account['email'] ?? null)
            || filter_var($account['email'], FILTER_VALIDATE_EMAIL) === false
            || ! \is_string($account['name'] ?? null)
            || isset($account['user_id']) && ! \is_int($account['user_id'])
        ) {
            $request->session()->forget(self::ROLE_SELECTION_SESSION_KEY);

            return null;
        }

        return $account;
    }

    private function storePendingGoogleAccount(
        Request $request,
        ?int $userId,
        string $googleId,
        string $email,
        ?string $name,
    ): void {
        $account = [
            'google_id' => $googleId,
            'email' => strtolower($email),
            'name' => trim((string) $name),
        ];

        if ($userId !== null) {
            $account['user_id'] = $userId;
        }

        $request->session()->put(self::ROLE_SELECTION_SESSION_KEY, $account);
    }

    private function connectGoogleAccount(User $user, string $googleId): void
    {
        $user->forceFill([
            'google_id' => $googleId,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'account_verified_at' => $user->account_verified_at ?? now(),
        ])->save();
    }

    private function hasSellerApplication(User $user): bool
    {
        return $user->farmerProfile()->exists() || $user->resellerProfile()->exists();
    }

    private function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }
}
