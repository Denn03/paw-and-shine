@extends('layouts.app')
@section('content')
@php
    $admin = auth()->user()?->isAdmin();
    $bookUrl = $admin ? route('admin.appointments.index') : route('appointments.create');
@endphp
<section class="home-hero">
    <div class="site-shell hero-grid">
        <div class="hero-content">
            <p class="section-label"><span class="label-line"></span> GENTLE PET GROOMING</p>
            <h1>Good hair days<br>for <em>good pets.</em></h1>
            <p class="hero-description">From a fresh bath to a full groom, give your pet a little extra care. Choose their services and book a visit that fits your day.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="{{ $bookUrl }}"><x-icon name="calendar3" /> {{ $admin ? 'Manage appointments' : 'Book an appointment' }} <x-icon name="arrow-up-right" /></a>
                <a class="btn btn-outline-primary" href="{{ route('services.index') }}">Explore services</a>
            </div>
        </div>
        <figure class="hero-figure">
            <img src="{{ asset('images/puppy-and-kitten.png') }}" width="736" height="414" alt="A kitten cuddled next to a golden retriever puppy" fetchpriority="high">
        </figure>
    </div>
</section>
<section class="studio-details" aria-label="Studio information">
    <div class="site-shell detail-grid">
        <div class="studio-detail"><span class="icon-tile tone-mint"><x-icon name="clock" /></span><div><strong>Studio hours</strong><span>09:00–18:00 Myanmar time · <a href="{{ route('contact').'#studio-map' }}">Map</a></span></div></div>
        <div class="studio-detail"><span class="icon-tile tone-peach"><x-icon name="heart" /></span><div><strong>Care for dogs and cats</strong><span>Baths, trims and grooming add-ons</span></div></div>
        <div class="studio-detail"><span class="icon-tile tone-lavender"><x-icon name="calendar-check" /></span><div><strong>Flexible booking</strong><span>Choose a time that works for you</span></div></div>
    </div>
</section>
<section class="site-shell public-section" aria-labelledby="service-heading">
    <div class="section-heading"><div><h2 id="service-heading">Grooming services</h2><p>Pick a service or combine a few in one visit.</p></div>
        <a class="text-link" href="{{ route('services.index') }}">View all services <x-icon name="arrow-right" /></a>
    </div>
    @if($services->isEmpty())
        <x-empty title="No services are listed yet" icon="scissors" />
    @else
        <div class="card-grid">@foreach($services as $service)<x-service-card :service="$service" />@endforeach</div>
    @endif
</section>
@endsection
