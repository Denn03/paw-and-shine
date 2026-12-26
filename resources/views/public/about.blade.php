@extends('layouts.app')
@section('title', 'About')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="About Paw & Shine" />
    <section class="split-panel">
        <div class="surface story-card">
            <h2>A grooming visit built around your pet.</h2>
            <p>From a quick nail trim to a full groom, choose what your pet needs in a single visit. Add notes about coat care, sensitivities or handling preferences when booking.</p>
            <p>Already have an account? Save each pet’s details so you can select them when you book and look back at their past visits.</p>
            <a class="btn btn-primary" href="{{ route('services.index') }}">Explore grooming services <x-icon name="arrow-right" /></a>
        </div>
        <img class="story-photo" src="{{ asset('images/puppy-and-kitten.png') }}" width="736" height="414" alt="A kitten cuddled next to a golden retriever puppy">
    </section>
</div>
@endsection
