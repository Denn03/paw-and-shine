@extends('layouts.app')
@section('title', 'Manage services')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Manage services" description="Maintain the studio’s service catalogue, prices and availability.">
        <a class="btn btn-primary" href="{{ route('admin.services.create') }}" data-open-editor><x-icon name="plus-lg" /> Add service</a>
    </x-page-heading>
    <section class="surface panel" data-ajax-filter>
        <form class="filters" method="get" action="{{ route('admin.services.index') }}">
            <x-field name="q" label="Service name" :value="$filters['q'] ?? null" type="search" maxlength="100" />
            <div class="field"><label for="status" class="form-label">Availability</label>
                <select id="status" name="status" class="form-select"><option value="">All services</option>
                    @foreach(['active', 'inactive'] as $value)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ ucfirst($value) }}</option>@endforeach
                </select>
            </div>
            <button class="btn btn-outline-primary" type="submit">Filter</button>
            <a class="btn btn-link" href="{{ route('admin.services.index') }}" data-ajax-clear @unless(array_filter($filters, 'filled')) hidden @endunless>Clear</a>
        </form>
        <p class="form-text ajax-feedback" role="status" data-filter-message></p>
        @fragment('filter-results')
            <div data-ajax-results data-total="{{ $services->total() }}">
                @if($services->isEmpty())
                    <x-empty title="No services match this view" icon="scissors" />
                @else
                    <div class="table-responsive"><table class="table data-table align-middle mb-0">
                        <thead><tr><th scope="col">Service</th><th scope="col">Duration</th><th scope="col">Price</th><th scope="col">Availability</th><th scope="col" class="service-actions-heading">Actions</th></tr></thead>
                        <tbody>@foreach($services as $service)
                            <tr><td><strong>{{ $service->name }}</strong><small>{{ Str::limit($service->description, 85) }}</small></td><td>{{ $service->duration_minutes }} min</td>
                                <td>{{ \App\Support\Money::mmk($service->price) }}</td><td><x-status :value="$service->active ? 'active' : 'inactive'" /></td>
                                <td>
                                    <div class="service-actions">
                                        <a href="{{ route('admin.services.edit', $service) }}" class="btn btn-sm btn-outline-primary" aria-label="Edit {{ $service->name }}" data-open-editor>Edit</a>
                                        <form method="post" action="{{ route('admin.services.destroy', $service) }}" data-list-action="Deleting service…"
                                            data-confirm="Delete {{ $service->name }}? Services with appointment history can only be deactivated.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $service->name }}">Delete</button>
                                        </form>
                                    </div>
                                </td></tr>
                        @endforeach</tbody>
                    </table></div>
                @endif
                <div class="pagination-wrap">{{ $services->links() }}</div>
            </div>
        @endfragment
    </section>
    <x-admin-editor />
</div>
@endsection
