<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Actions\Fortify\VerifyLoginCredentials;
use App\Http\Responses\OtpLoginResponse;
use App\Http\Responses\OtpRegisterResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->singleton(LoginResponse::class, OtpLoginResponse::class);
        $this->app->singleton(RegisterResponse::class, OtpRegisterResponse::class);

        Fortify::loginView('auth.login');
        Fortify::requestPasswordResetLinkView('auth.forgot-password');
        Fortify::resetPasswordView('auth.reset-password');
        Fortify::registerView('auth.register');
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::authenticateThrough(function () {
            return array_filter([
                config('fortify.limiters.login') ? null : EnsureLoginIsNotThrottled::class,
                config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
                VerifyLoginCredentials::class,
                AttemptToAuthenticate::class,
                PrepareAuthenticatedSession::class,
            ]);
        });
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });

        RateLimiter::for('otp-verification', function (Request $request) {
            $identity = $request->session()->get('panemu.pending_otp_user_id') ?? $request->session()->getId();

            return Limit::perMinute(10)->by($identity.'|'.$request->ip());
        });

        RateLimiter::for('otp-resend', function (Request $request) {
            $identity = $request->session()->get('panemu.pending_otp_user_id') ?? $request->session()->getId();

            return Limit::perMinute(3)->by($identity.'|'.$request->ip());
        });

        RateLimiter::for('gemini-assistant', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->getAuthIdentifier().'|'.$request->ip());
        });

        RateLimiter::for('google-oauth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        // Polling status pembayaran: cukup longgar untuk interval wajar,
        // tetapi tetap membatasi penyalahgunaan endpoint baca.
        RateLimiter::for('checkout-status', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->getAuthIdentifier().'|'.$request->ip());
        });
    }
}
