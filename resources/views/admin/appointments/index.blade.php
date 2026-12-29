@extends('layouts.app')
@section('title', 'Manage appointments')
@push('head')<script src="{{ asset('js/appointment-quick-edit.js') }}" defer></script>@endpush
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Manage appointments" description="Find appointments, update each booking in the list, or open its reference for details." />
    <section class="surface panel" data-ajax-filter>
        <div class="appointment-filter-layout">
        <div>
        <form class="filters" method="get" action="{{ route('admin.appointments.index') }}">
            <x-field name="q" label="Reference, customer or pet" :value="$filters['q'] ?? null" type="search" maxlength="100" />
            <div class="field"><label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select"><option value="">All statuses</option>
                    @foreach(\App\Models\Appointment::STATUSES as $value)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ ucfirst($value) }}</option>@endforeach
                </select>
            </div>
            <div class="field"><label for="payment_status" class="form-label">Payment status</label>
                <select id="payment_status" name="payment_status" class="form-select"><option value="">All payment statuses</option>
                    @foreach(\App\Models\Appointment::PAYMENTS as $value)<option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ ucfirst($value) }}</option>@endforeach
                </select>
            </div>
            <div class="field"><label for="payment_method" class="form-label">Payment method</label>
                <select id="payment_method" name="payment_method" class="form-select"><option value="">All methods</option>
                    @foreach($paymentMethods as $value => $label)<option value="{{ $value }}" @selected(($filters['payment_method'] ?? '') === $value)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <x-date-filters :date="$filters['date'] ?? null" :from="$filters['from'] ?? null" :to="$filters['to'] ?? null" />
            <button class="btn btn-outline-primary" type="submit">Filter</button>
            <a class="btn btn-link" href="{{ route('admin.appointments.index') }}" data-ajax-clear @unless(array_filter($filters, 'filled')) hidden @endunless>Clear</a>
        </form>
        <p class="form-text mb-2">Use <strong>Date</strong> for one day or <strong>From</strong> and <strong>To</strong> for an inclusive range.</p>
        </div>
        <aside class="appointment-received">
            <span>Total received</span>
            <strong data-received-total aria-live="polite">{{ $received }}</strong>
        </aside>
        </div>
        <p class="form-text ajax-feedback" role="status" data-filter-message></p>
        @fragment('filter-results')
            @php($total = $appointments->total())
            <div data-ajax-results data-total="{{ $total }}" data-feedback="Appointment list updated." data-received-total="{{ $received }}">
                <p class="mb-2 fw-semibold text-body">{{ number_format($total) }} {{ \Illuminate\Support\Str::plural('appointment', $total) }} found</p>
                <x-appointment-table :appointments="$appointments" admin quick-edit />
                <div class="pagination-wrap">{{ $appointments->links() }}</div>
            </div>
        @endfragment
    </section>
</div>
@endsection
