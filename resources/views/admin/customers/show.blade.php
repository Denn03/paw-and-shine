@extends('layouts.app')
@section('title', 'Customer details')
@section('content')
<div class="site-shell workspace">
    <a class="back-link" href="{{ route('admin.customers.index') }}"><x-icon name="arrow-left" /> Manage customers</a>
    <x-page-heading :title="$customer->name" :description="$customer->pets_count.' active pets · '.$customer->appointments_count.' appointments'">
        @if($customer->trashed())<x-status value="archived" />@endif
    </x-page-heading>
    <section class="surface panel form-panel">
        <div class="d-flex align-items-center gap-3 mb-3">
            <x-profile-avatar :customer="$customer" :source="route('admin.customers.image', $customer)" class="profile-avatar-large" />
            <h2 class="h4 mb-0">Contact details</h2>
        </div>
        <dl class="detail-list mb-0">
            <div><dt>Email address</dt><dd>{{ $customer->email }}</dd></div>
            <div><dt>Phone number</dt><dd>{{ $customer->phone ?: '—' }}</dd></div>
            <div><dt>Region or state</dt><dd>{{ $customer->region ?: '—' }}</dd></div>
            <div><dt>Township</dt><dd>{{ $customer->township ?: '—' }}</dd></div>
            <div><dt>Address</dt><dd class="preserve-text text-break">{{ $customer->address ?: '—' }}</dd></div>
        </dl>
    </section>
    <section class="surface panel mt-4">
        <h2 class="h4 mb-3">Appointment history</h2>
        <x-appointment-table :appointments="$appointments" admin />
        <div class="pagination-wrap">{{ $appointments->links() }}</div>
    </section>
</div>
@endsection
