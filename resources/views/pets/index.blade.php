@extends('layouts.app')
@section('title', 'My pets')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="My pets" description="Save profiles for the pets you bring in for grooming.">
        <a class="btn btn-primary" href="{{ route('pets.create') }}"><x-icon name="plus-lg" /> Add pet</a>
    </x-page-heading>
    @if($pets->isEmpty())
        <x-empty title="You haven’t added a pet yet"><a class="btn btn-primary mt-2" href="{{ route('pets.create') }}">Add your first pet</a></x-empty>
    @else
        <div class="card-grid">
            @foreach($pets as $pet)
                <article class="surface panel pet-card">
                    @if($pet->image_path)
                        <img class="pet-avatar" src="{{ route('pets.image', $pet) }}" alt="" loading="lazy">
                    @else
                        <span class="icon-tile pet-avatar"><x-icon name="paw" /></span>
                    @endif
                    <div><h2 class="h4 mb-1">{{ $pet->name }}</h2><p class="text-muted mb-2">{{ ucfirst($pet->species) }} · {{ $pet->breed }}</p>
                    <a class="text-link" href="{{ route('pets.show', $pet) }}">View profile <x-icon name="arrow-right" /></a></div>
                </article>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $pets->links() }}</div>
    @endif
</div>
@endsection
