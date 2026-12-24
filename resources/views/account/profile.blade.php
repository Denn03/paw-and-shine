@extends('layouts.app')
@section('title', 'My profile')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="My profile" description="Manage your profile picture, contact details and password." />
    <section class="surface panel form-panel mb-4">
        <h2 class="h4 mb-3">Profile picture</h2>
        <form method="post" action="{{ route('profile.image.update') }}" enctype="multipart/form-data" class="form-stack">
            @csrf @method('PATCH')
            <x-profile-photo-field :customer="$customer"
                :label="$customer->image_path ? 'Change profile picture' : 'Upload profile picture'" required />
            <button class="btn btn-primary align-self-start" type="submit">Save photo</button>
        </form>
    </section>
    <section class="surface panel form-panel">
        <h2 class="h4 mb-4">Contact details</h2>
        <form method="post" action="{{ route('profile.update') }}" class="form-stack">
            @csrf @method('PATCH')
            @include('account.details-fields')
            <button class="btn btn-primary align-self-start" type="submit">Save profile</button>
        </form>
    </section>
    <section class="surface panel form-panel mt-4">
        <h2 class="h4 mb-4">Change password</h2>
        <form method="post" action="{{ route('profile.password') }}" class="form-stack">
            @csrf @method('PUT')
            <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
            <div class="form-grid">
                <x-field name="password" label="New password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required />
                <x-field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required />
            </div>
            <button class="btn btn-primary align-self-start" type="submit">Update password</button>
        </form>
    </section>
</div>
@endsection
