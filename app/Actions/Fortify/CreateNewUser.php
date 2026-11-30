<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $validated = Validator::make(
            array_replace(['account_type' => 'personal'], $input),
            [
                'account_type' => ['required', Rule::in(['personal', 'business'])],
                'company_name' => [
                    'exclude_unless:account_type,business',
                    'required',
                    'string',
                    'max:255',
                ],
                'name' => ['required', 'string', 'max:255'],
                'email' => [
                    'required',
                    'string',
                    'email',
                    'max:255',
                    Rule::unique(User::class),
                ],
                'phone' => [
                    'required',
                    'string',
                    'max:20',
                    'regex:/^(\+62|62|0)[0-9]{8,13}$/',
                ],
                'address' => ['required', 'string', 'max:255'],
                'password' => $this->passwordRules(),
            ],
            [
                'account_type.in' => 'Pilih jenis akun pribadi atau bisnis.',
                'company_name.required' => 'Nama perusahaan wajib diisi untuk akun bisnis.',
                'company_name.max' => 'Nama perusahaan maksimal 255 karakter.',
                'phone.required' => 'Nomor telepon wajib diisi.',
                'phone.regex' => 'Format nomor telepon tidak valid.',
                'phone.max' => 'Nomor telepon maksimal 20 karakter.',
                'address.required' => 'address wajib diisi.',
                'address.max' => 'address maksimal 255 karakter.',
            ])->validate();

        return User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'],
            'account_type' => $validated['account_type'],
            'company_name' => $validated['company_name'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);
    }
}
