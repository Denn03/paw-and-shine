@extends('layouts.app')
@section('title', 'Manage customers')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Manage customers" description="View customer details, archive accounts or restore access." />
    <section class="surface panel" data-ajax-filter>
        <form class="filters" method="get" action="{{ route('admin.customers.index') }}">
            <x-field name="q" label="Name, email or phone" :value="$search" type="search" maxlength="100" />
            <div class="field">
                <label class="form-label" for="status">Account status</label>
                <select class="form-select" id="status" name="status" data-customer-status>
                    <option value="" @selected(! $archived)>Active</option>
                    <option value="archived" @selected($archived)>Archived</option>
                </select>
            </div>
            <button class="btn btn-outline-primary" type="submit">Filter</button>
            <a class="btn btn-link" href="{{ route('admin.customers.index') }}" data-ajax-clear @unless($archived || filled($search)) hidden @endunless>Clear</a>
        </form>
        <p class="form-text ajax-feedback" role="status" data-filter-message></p>
        @fragment('filter-results')
            <div data-ajax-results data-total="{{ $customers->total() }}">
                @if($customers->isEmpty())
                    <x-empty :title="$archived ? 'No archived customers match this view' : 'No active customers match this view'" icon="people" />
                @else
                    <div class="table-responsive"><table class="table data-table align-middle mb-0">
                        <thead><tr><th scope="col">Customer</th><th scope="col">Phone</th><th scope="col">Township</th><th scope="col">Pets</th><th scope="col">Appointments</th>@if($archived)<th scope="col">Archived on</th>@endif<th scope="col">Actions</th></tr></thead>
                        <tbody>@foreach($customers as $customer)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <x-profile-avatar :customer="$customer" :source="route('admin.customers.image', $customer)" />
                                        <div>
                                            <a class="fw-bold" href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a>
                                            <small>{{ $customer->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $customer->phone ?: '—' }}</td><td>{{ $customer->township ?: '—' }}</td><td>{{ $customer->pets_count }}</td><td>{{ $customer->appointments_count }}</td>
                                @if($archived)
                                    <td class="text-nowrap">{{ $customer->deleted_at->format('j M Y') }}</td>
                                @endif
                                <td>
                                    @if($archived)
                                        <form method="post" action="{{ route('admin.customers.restore', $customer) }}" data-list-action="Restoring customer…"
                                            data-confirm="Restore {{ $customer->name }}? They will be able to sign in again.">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-primary" type="submit" aria-label="Restore {{ $customer->name }}">Restore</button>
                                        </form>
                                    @else
                                        <form method="post" action="{{ route('admin.customers.destroy', $customer) }}" data-list-action="Removing customer…"
                                            data-confirm="Remove {{ $customer->name }}? They will lose access to their account. Their pets and appointments will remain on record.">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove {{ $customer->name }}">Remove</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach</tbody>
                    </table></div>
                @endif
                <div class="pagination-wrap">{{ $customers->links() }}</div>
            </div>
        @endfragment
    </section>
</div>
@endsection
