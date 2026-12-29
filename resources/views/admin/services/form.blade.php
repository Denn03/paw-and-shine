@extends('layouts.app')
@section('title', $service->exists ? 'Edit service' : 'Add service')
@section('content')
<div class="site-shell workspace">
    <a class="back-link" href="{{ route('admin.services.index') }}"><x-icon name="arrow-left" /> Manage services</a>
    <x-page-heading :title="$service->exists ? 'Edit '.$service->name : 'Add a service'" description="Set the booking price, estimated grooming time and availability." />
    <section class="surface panel form-panel">
        @fragment('admin-editor')
        <form class="form-stack" enctype="multipart/form-data" method="post" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}"
            data-admin-editor="{{ $service->exists ? 'Edit '.$service->name : 'Add a service' }}">
            @csrf
            @if($service->exists) @method('PUT') @endif
            <x-field name="name" label="Service name" :value="$service->name" maxlength="120" required />
            <div class="field"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4" maxlength="2000" required>{{ old('description', $service->description) }}</textarea></div>
            <div class="form-grid">
                <x-field name="price" label="Price (MMK)" :value="$service->price" type="number" min="0" max="99999999.99" step="0.01" required />
                <x-field name="duration_minutes" label="Duration (minutes)" :value="$service->duration_minutes" type="number" min="1" max="525" required />
            </div>
            @if($service->image_path)<img class="service-preview" src="{{ route('services.image', $service) }}" alt="Current service image">@endif
            <x-field name="image" label="Service image (optional)" type="file" accept="image/jpeg,image/png,image/webp" help="JPG, PNG or WebP, up to 4 MB." />
            <label class="form-check">
                <input type="hidden" name="active" value="0">
                <input class="form-check-input" type="checkbox" name="active" value="1" @checked((bool) old('active', $service->active))>
                <span class="form-check-label">Active and bookable</span>
            </label>
            <button class="btn btn-primary align-self-start" type="submit">{{ $service->exists ? 'Save changes' : 'Create service' }}</button>
        </form>
        @endfragment
        @if($service->exists)
            <form class="border-top pt-4 mt-4" method="post" action="{{ route('admin.services.destroy', $service) }}" data-confirm="Delete this service permanently? Services with appointment history can only be deactivated.">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" type="submit"><x-icon name="trash" /> Delete service</button>
            </form>
        @endif
    </section>
</div>
@endsection
