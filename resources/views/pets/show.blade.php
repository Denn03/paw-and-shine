@extends('layouts.app')
@section('title', $pet->name)
@section('content')
@php($admin = $admin ?? false)
<div class="site-shell workspace">
    <a class="back-link" href="{{ route($admin ? 'admin.pets.index' : 'pets.index') }}"><x-icon name="arrow-left" /> {{ $admin ? 'All pets' : 'My pets' }}</a>
    <x-page-heading :title="$pet->name" :description="ucfirst($pet->species).' · '.$pet->breed">
        @unless($admin)
            <a class="btn btn-outline-primary" href="{{ route('pets.edit', $pet) }}"><x-icon name="pencil" /> Edit pet</a>
        @endunless
    </x-page-heading>
    <div class="two-columns">
        <section class="surface panel">
            <div class="pet-card mb-3">
                @if($pet->image_path && !$pet->trashed())
                    <img class="pet-avatar" src="{{ route('pets.image', $pet) }}" alt="Photo of {{ $pet->name }}">
                @else
                    <span class="icon-tile pet-avatar"><x-icon name="paw" /></span>
                @endif
                <h2 class="h4 mb-0">Pet details</h2>
            </div>
            <dl class="detail-list">
                @if($admin)
                    <div>
                        <dt>Customer</dt>
                        <dd>
                            <a class="d-inline-flex align-items-center gap-2" href="{{ route('admin.customers.show', $pet->user) }}">
                                <x-profile-avatar :customer="$pet->user" :source="route('admin.customers.image', $pet->user)" />
                                {{ $pet->user->name }}
                            </a>
                        </dd>
                    </div>
                @endif
                @if($pet->trashed())<div><dt>Profile status</dt><dd>Archived</dd></div>@endif
                <div><dt>Gender</dt><dd>{{ ucfirst($pet->gender) }}</dd></div>
                <div><dt>Age</dt><dd>{{ $pet->ageLabel() }}</dd></div>
                @if($pet->date_of_birth)<div><dt>Date of birth</dt><dd>{{ $pet->date_of_birth->format('j M Y') }}</dd></div>@endif
                @if($pet->weight)<div><dt>Weight</dt><dd>{{ $pet->weight }} kg</dd></div>@endif
            </dl>
        </section>
        <section class="surface panel">
            <h2 class="h4">Grooming notes</h2>
            <p class="preserve-text">{{ $pet->notes ?: 'No notes added.' }}</p>
            @if($breed)
                <div class="border-top pt-3">
                    <h3 class="h6 fw-bold">About the {{ $breed['name'] }}</h3>
                    <p>{{ $breed['description'] }}</p>
                    <a href="{{ $breedSource['url'] }}">Source · {{ $breedSource['name'] }}</a>
                </div>
            @endif
            @unless($admin)
                <form method="post" action="{{ route('pets.destroy', $pet) }}" data-confirm="Remove this pet from your active pets? Appointment history will be kept." class="mt-4">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger"><x-icon name="trash" /> Remove pet</button>
                </form>
            @endunless
        </section>
    </div>
    <section class="surface panel mt-4">
        <h2 class="h4 mb-3">Appointment history</h2>
        <x-appointment-table :appointments="$appointments" :admin="$admin" />
        <div class="pagination-wrap">{{ $appointments->links() }}</div>
    </section>
</div>
@endsection
