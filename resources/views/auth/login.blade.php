@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="site-shell workspace">
    <div class="auth-shell">
        <section class="surface panel auth-panel">
            <x-page-heading title="Welcome back" description="Log in to Paw & Shine." />
            <form action="{{ route('login.store') }}" method="post" class="form-stack">
                @csrf
                <x-field name="email" label="Email address" type="email" autocomplete="email" required />
                <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
                <button class="btn btn-primary" type="submit">Log in <x-icon name="arrow-right" /></button>
            </form>
            <p class="auth-footnote">New to Paw &amp; Shine? <a href="{{ route('register') }}">Create an account</a></p>
        </section>
    </div>
</div>
@endsection
