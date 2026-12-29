@extends('layouts.app')
@section('title', 'Contact')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Contact the studio" description="Find us and plan your visit." />
    <section id="studio-map" class="surface panel studio-widget mb-4" aria-labelledby="studio-map-title">
        <header class="studio-widget-heading">
            <span class="icon-tile tone-mint"><x-icon name="geo-alt" /></span>
            <div>
                <h2 id="studio-map-title" class="h4 mb-1">Studio location</h2>
                <p class="mb-0">{{ $mapLocation }}</p>
            </div>
            <a class="text-link studio-map-link" href="{{ $mapLink }}" target="_blank" rel="noopener noreferrer">Open in Google Maps <x-icon name="arrow-up-right" /></a>
        </header>
        <iframe class="studio-map" title="Map of {{ $mapLocation }}" src="{{ $mapUrl }}"
            loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    </section>
    <div class="two-columns">
        <section class="surface panel">
            <span class="icon-tile tone-mint"><x-icon name="clock" /></span>
            <h2 class="h4 mt-3">Studio hours</h2>
            <p>09:00–18:00 Myanmar time</p>
            @if(config('studio.email'))<p><a href="mailto:{{ config('studio.email') }}">{{ config('studio.email') }}</a></p>@endif
            @if(config('studio.phone'))<p><a href="tel:{{ preg_replace('/[^+0-9]/', '', config('studio.phone')) }}">{{ config('studio.phone') }}</a></p>@endif
        </section>
        <section class="surface panel">
            <span class="icon-tile tone-peach"><x-icon name="chat-square-dots" /></span>
            <h2 class="h4 mt-3">Requests for your visit</h2>
            <p>Add any questions, coat concerns or special handling instructions when you make your appointment.</p>
            <a class="btn btn-primary" href="{{ route(auth()->user()?->isAdmin() ? 'admin.appointments.index' : 'appointments.create') }}">
                {{ auth()->user()?->isAdmin() ? 'Manage appointments' : 'Book an appointment' }}
            </a>
        </section>
    </div>
</div>
@endsection
