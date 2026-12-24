<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountDetails;
use App\Support\GroomingImage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.profile', ['customer' => $request->user()]);
    }

    public function update(Request $request)
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }

        $user = $request->user();
        $user->fill($request->validate(AccountDetails::rules($user)));
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return back()->with('success', 'Your profile was updated.');
    }

    public function image(Request $request)
    {
        return GroomingImage::response($request->user()->image_path);
    }

    public function updateImage(Request $request)
    {
        $data = $request->validate([
            'image' => ['required', ...array_diff(GroomingImage::RULES, ['nullable'])],
        ]);
        GroomingImage::save($request, $data, $request->user(), 'profile-photos');

        return redirect()->route('profile.edit')->with('success', 'Your profile picture was updated.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => AccountDetails::passwordRules(),
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('success', 'Your password was updated.');
    }
}
