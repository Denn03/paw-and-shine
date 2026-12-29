@extends('layouts.app')
@section('title', 'Appointment details')
@section('content')
@php($admin = $admin ?? false)
@if($admin)
    @push('head')<script src="{{ asset('js/appointment-status.js') }}" defer></script>@endpush
@endif
<div class="site-shell workspace">
    <a class="back-link" href="{{ route($admin ? 'admin.appointments.index' : 'appointments.index') }}"><x-icon name="arrow-left" /> Appointments</a>
    <x-page-heading :title="'Appointment '.$appointment->reference" :description="$appointment->appointment_date->format('l, j F Y').' · '.substr($appointment->start_time, 0, 5).'–'.substr($appointment->end_time, 0, 5).' Myanmar time'">
        <x-status :value="$appointment->status" data-appointment-status />
    </x-page-heading>
    <div class="two-columns">
        <section class="surface panel">
            <h2 class="h4 mb-3">Visit details</h2>
            <dl class="detail-list">
                @if($admin)
                    <div><dt>Customer</dt><dd><a href="{{ route('admin.customers.show', $appointment->user) }}">{{ $appointment->user->name }}</a></dd></div>
                    @if($appointment->user->phone)<div><dt>Phone</dt><dd>{{ $appointment->user->phone }}</dd></div>@endif
                @endif
                <div><dt>Pet</dt><dd>{{ $appointment->pet->name }} ({{ ucfirst($appointment->pet->species) }})</dd></div>
                <div><dt>Service time</dt><dd>{{ $appointment->service_minutes }} min</dd></div>
                <div><dt>Buffer</dt><dd>{{ $appointment->buffer_minutes }} min</dd></div>
                <div><dt>Total reserved time</dt><dd>{{ $appointment->reserved_minutes }} min</dd></div>
                <div><dt>Payment method</dt><dd data-appointment-payment-method>{{ \App\Models\Appointment::paymentMethodLabel($appointment->payment_method) }}</dd></div>
                <div><dt>Payment status</dt><dd><x-status :value="$appointment->payment_status" data-appointment-payment-status /></dd></div>
                @if($admin)
                    <div><dt>Payment received on</dt><dd data-appointment-payment-date>{{ $appointment->payment_received_on?->format('j M Y') ?? '—' }}</dd></div>
                @endif
            </dl>
            <h3 class="h6 fw-bold">Special instructions</h3>
            <p class="preserve-text mb-0">{{ $appointment->instructions ?: 'No special instructions.' }}</p>
        </section>
        <section class="surface panel">
            <h2 class="h4 mb-3">Grooming services</h2>
            <dl class="detail-list">
                @foreach($appointment->serviceLines() as $line)
                    <div><dt>{{ $line['name'] }} <small>{{ $line['minutes'] }} min</small></dt><dd>{{ \App\Support\Money::mmk($line['price']) }}</dd></div>
                @endforeach
                <div class="summary-total"><dt>Total price</dt><dd>{{ \App\Support\Money::mmk($appointment->total_price) }}</dd></div>
            </dl>
        </section>
    </div>
    @if($admin)
        <section class="surface panel form-panel mt-4">
            <h2 class="h4 mb-4">Update appointment</h2>
            <form class="form-stack" method="post" action="{{ route('admin.appointments.update', $appointment) }}" data-appointment-update>
                @csrf @method('PATCH')
                <div class="form-grid">
                    <div class="field"><label for="status" class="form-label">Appointment status</label><select class="form-select" id="status" name="status">
                        @foreach(\App\Models\Appointment::STATUSES as $value)<option value="{{ $value }}" @selected(old('status', $appointment->status) === $value)>{{ ucfirst($value) }}</option>@endforeach
                    </select></div>
                    <div class="field"><label for="payment_status" class="form-label">Payment status</label><select class="form-select" id="payment_status" name="payment_status">
                        @foreach(\App\Models\Appointment::PAYMENTS as $value)<option value="{{ $value }}" @selected(old('payment_status', $appointment->payment_status) === $value)>{{ ucfirst($value) }}</option>@endforeach
                    </select></div>
                    <div class="field"><label for="payment_method" class="form-label">Payment method</label><select class="form-select" id="payment_method" name="payment_method">
                        @foreach($appointment->paymentMethodChoices() as $value => $label)<option value="{{ $value }}" @selected(old('payment_method', $appointment->payment_method) === $value)>{{ $label }}</option>@endforeach
                    </select></div>
                    <x-field name="payment_received_on" label="Payment received on" type="date"
                        :value="$appointment->payment_received_on?->toDateString()" :max="today()->toDateString()"
                        help="Applies when payment is marked Paid. Leave blank to use today for a newly recorded payment." />
                </div>
                <div class="field"><label class="form-label" for="admin_notes">Internal notes</label><textarea class="form-control" id="admin_notes" name="admin_notes" rows="3" maxlength="2000">{{ old('admin_notes', $appointment->admin_notes) }}</textarea></div>
                <button class="btn btn-primary align-self-start" type="submit">Save appointment</button>
                <p class="form-text ajax-feedback" role="status" data-appointment-message></p>
            </form>
        </section>
    @endif
</div>
@endsection
