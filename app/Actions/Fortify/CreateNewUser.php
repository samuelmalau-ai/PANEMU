<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],

            'password' => $this->passwordRules(),

            'roles' => [
                'required',
                'array',
                'min:1',
            ],

            'roles.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(['farmer', 'buyer', 'reseller']),
                Rule::exists('roles', 'slug'),
            ],
        ])->validate();

        return DB::transaction(function () use ($input) {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $roleIds = Role::whereIn('slug', $input['roles'])
                ->pluck('id');

            if ($roleIds->count() !== count($input['roles'])) {
                throw ValidationException::withMessages([
                    'roles' => 'Role yang dipilih tidak tersedia.',
                ]);
            }

            $user->roles()->sync($roleIds);

            return $user;
        });
    }
}
