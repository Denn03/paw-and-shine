@extends('layouts.app')
@section('title', 'Cookie Policy')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Cookie Policy" description="How cookies support sign-in, forms and the map on Paw & Shine." />
    <article class="surface panel form-panel d-grid gap-4">
        <section>
            <h2 class="h5">Cookies used by Paw &amp; Shine</h2>
            <p>The website uses essential cookies to keep your session active and protect form submissions.</p>
            <ul class="mb-0">
                <li><code>{{ config('session.cookie') }}</code> identifies your session and keeps you signed in as you move between pages.</li>
                <li><code>XSRF-TOKEN</code> helps verify that form requests come from this site.</li>
            </ul>
        </section>
        <section>
            <h2 class="h5">Google Maps</h2>
            <p class="mb-0">The Contact page contains an embedded Google map. Google may use cookies or similar technologies depending on your browser settings. See <a href="https://policies.google.com/technologies/cookies">how Google uses cookies</a>.</p>
        </section>
        <section>
            <h2 class="h5">Managing cookies</h2>
            <p class="mb-0">You can clear or block cookies in your browser settings. Clearing session cookies signs you out. Blocking essential cookies may prevent sign-in and booking forms from working. See our <a href="{{ route('privacy') }}">Privacy Policy</a> for how we use account and booking information.</p>
        </section>
    </article>
</div>
@endsection
