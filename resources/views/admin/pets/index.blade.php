@extends('layouts.app')
@section('title', 'Manage pets')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Manage pets" description="Find active or archived pets and review their grooming history." />
    <section class="surface panel" data-ajax-filter>
        <form class="filters" method="get" action="{{ route('admin.pets.index') }}">
            <x-field name="q" label="Pet, breed or customer" :value="$filters['q'] ?? null" type="search" maxlength="100" />
            <div class="field"><label for="species" class="form-label">Species</label>
                <select id="species" name="species" class="form-select"><option value="">All species</option>
                    @foreach(['dog', 'cat', 'other'] as $value)<option value="{{ $value }}" @selected(($filters['species'] ?? '') === $value)>{{ ucfirst($value) }}</option>@endforeach
                </select>
            </div>
            <button class="btn btn-outline-primary" type="submit">Filter</button>
            <a class="btn btn-link" href="{{ route('admin.pets.index') }}" data-ajax-clear @unless(array_filter($filters, 'filled')) hidden @endunless>Clear</a>
        </form>
        <p class="form-text ajax-feedback" role="status" data-filter-message></p>
        @fragment('filter-results')
            <div data-ajax-results data-total="{{ $pets->total() }}">
                @if($pets->isEmpty())
                    <x-empty title="No pets match this view" />
                @else
                    <div class="table-responsive"><table class="table data-table align-middle mb-0">
                        <thead><tr><th scope="col">Pet</th><th scope="col">Customer</th><th scope="col">Species</th><th scope="col">Profile status</th><th scope="col">Appointments</th></tr></thead>
                        <tbody>@foreach($pets as $pet)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="profile-avatar" aria-hidden="true">
                                            @if($pet->image_path && !$pet->trashed())
                                                <img src="{{ route('pets.image', $pet) }}" alt="" loading="lazy">
                                            @else
                                                <x-icon name="paw" />
                                            @endif
                                        </span>
                                        <div>
                                            <a class="fw-bold" href="{{ route('admin.pets.show', $pet) }}">{{ $pet->name }}</a>
                                            <small>{{ $pet->breed }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $pet->user->name }}</td>
                                <td>{{ ucfirst($pet->species) }}</td>
                                <td><x-status :value="$pet->trashed() ? 'archived' : 'active'" /></td>
                                <td>{{ $pet->appointments_count }}</td>
                            </tr>
                        @endforeach</tbody>
                    </table></div>
                    <div class="pagination-wrap">{{ $pets->links() }}</div>
                @endif
            </div>
        @endfragment
    </section>
</div>
@endsection
