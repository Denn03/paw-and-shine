@extends('layouts.app')
@section('title', 'Appointment details')
@section('content')
<div class="site-shell workspace">
    <a class="back-link" href="{{ route('appointments.index') }}"><x-icon name="arrow-left" /> Appointments</a>
    <x-page-heading :title="'Appointment '.$appointment->reference" :description="$appointment->appointment_date->format('l, j F Y').' · '.substr($appointment->start_time, 0, 5).'–'.substr($appointment->end_time, 0, 5).' Myanmar time'">
        <x-status :value="$appointment->status" data-appointment-status />
    </x-page-heading>
    <div class="two-columns">
        <section class="surface panel">
            <h2 class="h4 mb-3">Visit details</h2>
            <dl class="detail-list">
                <div><dt>Pet</dt><dd>{{ $appointment->pet->name }} ({{ ucfirst($appointment->pet->species) }})</dd></div>
                <div><dt>Service time</dt><dd>{{ $appointment->service_minutes }} min</dd></div>
                <div><dt>Buffer</dt><dd>{{ $appointment->buffer_minutes }} min</dd></div>
                <div><dt>Total reserved time</dt><dd>{{ $appointment->reserved_minutes }} min</dd></div>
                <div><dt>Payment method</dt><dd data-appointment-payment-method>{{ \App\Models\Appointment::paymentMethodLabel($appointment->payment_method) }}</dd></div>
                <div><dt>Payment status</dt><dd><x-status :value="$appointment->payment_status" data-appointment-payment-status /></dd></div>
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
</div>
@endsection
