<?php

use App\Http\Requests\AccountDetails;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('paw:create-admin', function () {
    $name = trim((string) $this->ask('Full name'));
    $email = Str::lower(trim((string) $this->ask('Email address')));
    $password = (string) $this->secret('Password (at least 12 characters)');
    $confirmation = (string) $this->secret('Confirm password');

    $validator = Validator::make([
        'name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation,
    ], [
        'name' => ['required', 'max:120'],
        'email' => ['required', 'email', 'max:254', 'unique:users,email'],
        'password' => AccountDetails::passwordRules(12),
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $admin = new User($validator->safe()->only(['name', 'email', 'password']));
    $admin->role = 'admin';
    $admin->save();
    $this->info('Administrator account created.');

    return 0;
})->purpose('Create an administrator account with a hidden password prompt');
