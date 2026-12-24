@extends('layouts.app')
@section('title', 'Register')
@section('content')
<div class="site-shell workspace">
    <div class="auth-shell register-shell">
        <section class="surface panel auth-panel">
            <x-page-heading title="Create your account" description="Add your pets, book a groom and track your upcoming visits." />
            <form action="{{ route('register.store') }}" method="post" enctype="multipart/form-data" class="form-stack">
                @csrf
                @include('account.details-fields', ['customer' => null])
                <x-profile-photo-field />
                <div class="form-grid">
                    <x-field name="password" label="Password" type="password" autocomplete="new-password" help="Use at least 8 characters." minlength="8" maxlength="72" required />
                    <x-field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required />
                </div>
                <button class="btn btn-primary align-self-start" type="submit">Create account <x-icon name="arrow-right" /></button>
            </form>
            <p class="auth-footnote">Already registered? <a href="{{ route('login') }}">Log in</a></p>
        </section>
    </div>
</div>
@endsection
