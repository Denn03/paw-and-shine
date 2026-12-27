@extends('layouts.app')
@section('title', $pet->exists ? 'Edit pet' : 'Add pet')
@push('head')<script src="{{ asset('js/pet-breeds.js') }}" defer></script>@endpush
@section('content')
<div class="site-shell workspace">
    <a class="back-link" href="{{ $pet->exists ? route('pets.show', $pet) : route('pets.index') }}"><x-icon name="arrow-left" /> {{ $pet->exists ? $pet->name : 'My pets' }}</a>
    <x-page-heading :title="$pet->exists ? 'Edit '.$pet->name : 'Add a pet'" description="Enter a date of birth or an estimated age if you don’t know the exact date." />
    <form class="surface panel form-panel form-stack" method="post" enctype="multipart/form-data" action="{{ $pet->exists ? route('pets.update', $pet) : route('pets.store') }}">
        @csrf
        @if($pet->exists) @method('PUT') @endif
        <div class="form-grid">
            <x-field name="name" label="Pet name" :value="$pet->name" maxlength="100" required />
            <div class="field">
                <label class="form-label" for="species">Species</label>
                <select class="form-select" id="species" name="species" required>
                    <option value="">Choose a species</option>
                    @foreach(['dog', 'cat', 'other'] as $species)<option value="{{ $species }}" @selected(old('species', $pet->species) === $species)>{{ ucfirst($species) }}</option>@endforeach
                </select>
            </div>
            <div class="field" data-breed-field
                data-dog-url="{{ route('pets.breeds', 'dog') }}"
                data-cat-url="{{ route('pets.breeds', 'cat') }}"
                data-fallback-breeds="{{ json_encode(config('pets.fallback_breeds'), JSON_THROW_ON_ERROR) }}">
                <div data-breed-search hidden>
                    <label class="form-label" for="breed-search">Search breeds</label>
                    <input class="form-control mb-2" type="search" id="breed-search" placeholder="e.g. Beagle or Siamese">
                </div>
                <label class="form-label" for="breed-selection" hidden>Breed</label>
                <select class="form-select" id="breed-selection" aria-describedby="breed-catalogue-status" disabled hidden required></select>
                <div data-breed-manual>
                    <x-field name="breed" label="Breed" :value="$pet->breed" maxlength="100" autocomplete="off" help="Use Mixed or Unknown if you’re unsure." required />
                </div>
                <div class="form-text" id="breed-catalogue-status" role="status" hidden></div>
                <p class="form-text mt-2 mb-0" id="breed-description" aria-live="polite" hidden></p>
            </div>
            <div class="field">
                <label class="form-label" for="gender">Gender</label>
                <select class="form-select" id="gender" name="gender" required>
                    <option value="">Choose a gender</option>
                    @foreach(['female', 'male', 'unknown'] as $gender)<option value="{{ $gender }}" @selected(old('gender', $pet->gender) === $gender)>{{ ucfirst($gender) }}</option>@endforeach
                </select>
            </div>
            <x-field name="date_of_birth" label="Date of birth" type="date" :value="$pet->date_of_birth?->toDateString()" :max="today()->toDateString()" />
            <x-field name="estimated_age_months" label="Estimated age (months)" type="number" :value="$pet->estimated_age_months" min="0" max="1200" />
            <x-field name="weight" label="Weight in kg (optional)" type="number" :value="$pet->weight" min="0.01" max="9999.99" step="0.01" />
            <x-field name="image" label="Profile image (optional)" type="file" accept="image/jpeg,image/png,image/webp" help="JPG, PNG or WebP, up to 4 MB." />
        </div>
        <div class="field"><label class="form-label" for="notes">Special notes</label><textarea class="form-control" id="notes" name="notes" maxlength="2000" rows="4">{{ old('notes', $pet->notes) }}</textarea></div>
        <button class="btn btn-primary align-self-start" type="submit">{{ $pet->exists ? 'Save changes' : 'Add pet' }}</button>
    </form>
</div>
@endsection
