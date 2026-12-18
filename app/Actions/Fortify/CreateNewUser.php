<?php

namespace App\Actions\Fortify;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        $registrationKey = 'panemu-registration:'.request()->ip();

        if (RateLimiter::tooManyAttempts($registrationKey, 3)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan pendaftaran. Silakan coba lagi setelah satu menit.',
            ]);
        }

        RateLimiter::hit($registrationKey, 60);

        $email = is_string($input['email'] ?? null)
            ? strtolower(trim($input['email']))
            : '';
        $input['email'] = $email;

        $existingUser = $email === ''
            ? null
            : User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($existingUser?->account_verified_at !== null) {
            throw $this->alreadyRegistered();
        }

        try {
            $validated = $this->validateRegistration($input, $existingUser?->getKey());
        } catch (ValidationException $exception) {
            if ($existingUser !== null || ! array_key_exists('email', $exception->errors())) {
                throw $exception;
            }

            $existingUser = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($existingUser === null) {
                throw $exception;
            }

            if ($existingUser->account_verified_at !== null) {
                throw $this->alreadyRegistered();
            }

            $validated = $this->validateRegistration($input, $existingUser->getKey());
        }

        if ($existingUser !== null) {
            return $this->updatePendingUser($existingUser, $validated);
        }

        try {
            return DB::transaction(function () use ($validated) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'] ?? null,
                    'password' => $validated['password'],
                ]);

                $buyerRoleId = Role::query()->where('slug', 'buyer')->value('id');
                if ($buyerRoleId === null) {
                    throw ValidationException::withMessages([
                        'roles' => 'Peran pembeli belum tersedia. Silakan hubungi administrator.',
                    ]);
                }

                $user->roles()->sync([$buyerRoleId]);

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existingUser = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($existingUser === null) {
                throw $exception;
            }

            if ($existingUser->account_verified_at !== null) {
                throw $this->alreadyRegistered();
            }

            $validated = $this->validateRegistration($input, $existingUser->getKey());

            return $this->updatePendingUser($existingUser, $validated);
        }
    }

    /**
     * @return array{name: string, email: string, phone?: string|null, password: string}
     */
    private function validateRegistration(array $input, int|string|null $existingUserId): array
    {
        return Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($existingUserId),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^\+?[0-9\s()-]{8,20}$/',
                Rule::unique(User::class, 'phone')->ignore($existingUserId),
            ],
            'password' => $this->passwordRules(),
        ])->validate();
    }

    /**
     * @param  array{name: string, email: string, phone?: string|null, password: string}  $validated
     */
    private function updatePendingUser(User $existingUser, array $validated): User
    {
        return DB::transaction(function () use ($existingUser, $validated): User {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($existingUser->getKey());

            if ($user->account_verified_at !== null) {
                throw $this->alreadyRegistered();
            }

            $phone = $validated['phone'] ?? null;
            $attributes = [
                'name' => $validated['name'],
                'phone' => $phone,
                'password' => $validated['password'],
            ];

            if ($user->phone !== $phone) {
                $attributes['phone_verified_at'] = null;
            }

            $user->fill($attributes)->save();

            return $user;
        });
    }

    private function alreadyRegistered(): ValidationException
    {
        return ValidationException::withMessages([
            'email' => 'Email ini sudah memiliki akun aktif. Silakan masuk.',
        ]);
    }
}
