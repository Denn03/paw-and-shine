@extends('layouts.app')
@section('title', 'Privacy Policy')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Privacy Policy" description="How Paw & Shine uses information when you visit the site or book a grooming appointment." />
    <article class="surface panel form-panel d-grid gap-4">
        <section>
            <h2 class="h5">Information you provide</h2>
            <p class="mb-0">Your account includes your name, email, phone number, the location details you enter and any profile picture you upload. Your pet profiles include the details, notes and photos you choose to share. We also keep records of your appointments, selected services and payment status.</p>
        </section>
        <section>
            <h2 class="h5">How we use it</h2>
            <p class="mb-0">We use this information to manage accounts, schedule grooming, prepare for your pet's visit and keep booking records. Studio staff can access the customer, pet and appointment details they need to manage visits.</p>
        </section>
        <section>
            <h2 class="h5">Third-party services</h2>
            <p class="mb-0">On the Contact page, your browser connects to Google to display the studio location. Our server requests public breed catalogues separately from your account and pet records. See <a href="https://policies.google.com/privacy">Google's Privacy Policy</a> for details about the map.</p>
        </section>
        <section>
            <h2 class="h5">Updating your information</h2>
            <p class="mb-0">Sign in to update your account details in <a href="{{ route('profile.edit') }}">Profile</a> or edit a pet in <a href="{{ route('pets.index') }}">My pets</a>. See our <a href="{{ route('cookies') }}">Cookie Policy</a> for information about browser cookies.</p>
        </section>
    </article>
</div>
@endsection
