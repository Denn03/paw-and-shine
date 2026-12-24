<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountDetails
{
    public static function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:254', Rule::unique(User::class)->ignore($user)],
            'phone' => ['required', 'string', 'regex:/^[+0-9][0-9 ()-]{5,31}$/'],
            'region' => ['required', 'string', 'max:100'],
            'township' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function passwordRules(int $minimum = 8): array
    {
        return [
            'bail',
            'required',
            'string',
            'confirmed',
            Password::min($minimum),
            function (string $attribute, string $password, \Closure $fail) {
                if (strlen($password) > 72 || str_contains($password, "\0")) {
                    $fail('Use a password of at most 72 bytes with no null characters.');
                }
            },
        ];
    }
}
