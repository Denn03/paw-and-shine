@extends('layouts.app')
@section('title', 'Book an appointment')
@push('head')<script src="{{ asset('js/booking.js') }}" defer></script>@endpush
@section('content')
@php
    use App\Services\AppointmentScheduler;
    use App\Support\Money;
    $chosen = array_map('intval', array_filter((array) old('service_ids', $selected ? [$selected] : []), 'is_scalar'));
@endphp
<div class="site-shell workspace">
    <x-page-heading title="Book an appointment" description="Choose your pet, grooming services and a time between 09:00 and 18:00 Myanmar time." />
    @if($pets->isEmpty())
        <x-empty title="Add a pet to get started"><a class="btn btn-primary mt-2" href="{{ route('pets.create') }}">Add a pet</a></x-empty>
    @elseif($services->isEmpty())
        <x-empty title="No grooming services are available to book" icon="scissors" />
    @else
        <noscript><p class="alert alert-warning">Enable JavaScript to check availability and book online.</p></noscript>
        <form id="booking-form" method="post" action="{{ route('appointments.store') }}" class="booking-grid"
            data-availability-url="{{ route('appointments.availability') }}" data-intervals-url="{{ route('appointments.intervals') }}" data-buffer="{{ AppointmentScheduler::BUFFER }}">
            @csrf
            <div class="form-stack">
                <section class="surface panel form-stack">
                    <h2 class="h4 mb-0">Pet and services</h2>
                    @if($pets->count() > 1)
                        <div class="field" data-pet-search hidden>
                            <label class="form-label" for="booking-pet-search">Search pets</label>
                            <input class="form-control" id="booking-pet-search" type="search" placeholder="Pet name or species">
                            <p class="form-text mb-0" data-pet-search-status role="status"></p>
                        </div>
                    @endif
                    <div class="field"><label class="form-label" for="pet_id">Pet</label>
                        <select id="pet_id" name="pet_id" class="form-select" required>
                            <option value="">Choose your pet</option>
                            @foreach($pets as $pet)<option value="{{ $pet->id }}" @selected((string) old('pet_id', $pets->count() === 1 ? $pet->id : '') === (string) $pet->id)>{{ $pet->name }} · {{ ucfirst($pet->species) }}</option>@endforeach
                        </select>
                    </div>
                    <fieldset>
                        <legend class="form-label">Grooming services</legend>
                        <div class="field mb-3" data-service-search hidden>
                            <label class="form-label" for="booking-service-search">Search grooming services</label>
                            <input class="form-control" id="booking-service-search" type="search" placeholder="e.g. Nail trimming">
                            <p class="form-text mb-0" data-service-search-status role="status"></p>
                        </div>
                        <div class="service-options">
                            @foreach($services as $service)
                                <label class="service-option">
                                    <input class="form-check-input" name="service_ids[]" type="checkbox" value="{{ $service->id }}"
                                        data-minutes="{{ $service->duration_minutes }}" data-minor="{{ Money::minorUnits($service->price) }}" @checked(in_array($service->id, $chosen, true))>
                                    <span><strong>{{ $service->name }}</strong><small>{{ $service->duration_minutes }} min · {{ Money::mmk($service->price) }}</small></span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                </section>
                <section class="surface panel form-stack">
                    <h2 class="h4 mb-0">Date and time</h2>
                    <div class="form-grid">
                        <x-field name="appointment_date" label="Appointment date" type="date" :min="today()->toDateString()" required />
                        <x-field name="start_time" label="Preferred start time" type="time" step="900" :min="AppointmentScheduler::OPENS" :max="AppointmentScheduler::CLOSES" help="Use 15-minute increments, such as 10:00 or 10:15." required />
                    </div>
                    <div id="availability-feedback" class="booking-feedback" role="status" aria-live="polite">Select a date and time to check availability.</div>
                    <div class="interval-panel">
                        <h3 class="h6 fw-bold">Booked intervals</h3>
                        <div id="interval-feedback" role="status" aria-live="polite">Select a date to see booked times.</div>
                        <ul class="interval-list" id="interval-list" hidden></ul>
                    </div>
                </section>
                <section class="surface panel form-stack">
                    <h2 class="h4 mb-0">Payment and notes</h2>
                    <div class="field">
                        <label class="form-label" for="payment_method">Payment method at the studio</label>
                        <select name="payment_method" id="payment_method" class="form-select" required>
                            @foreach(\App\Models\Appointment::METHODS as $value => $label)<option value="{{ $value }}" @selected(old('payment_method', 'cash') === $value)>{{ $label }}</option>@endforeach
                        </select>
                        <p class="form-text mb-0">Pay when you visit. For mobile wallets, show your payment confirmation at the studio.</p>
                    </div>
                    <div class="field"><label class="form-label" for="instructions">Special instructions (optional)</label><textarea class="form-control" id="instructions" name="instructions" rows="3" maxlength="2000">{{ old('instructions') }}</textarea></div>
                </section>
            </div>
            <aside class="surface panel booking-summary">
                <span class="icon-tile"><x-icon name="calendar-check" /></span>
                <h2 class="h4 mt-3">Visit summary</h2>
                <dl class="detail-list">
                    <div><dt>Service time</dt><dd id="service-minutes">—</dd></div>
                    <div><dt>Buffer after services</dt><dd>{{ AppointmentScheduler::BUFFER }} min</dd></div>
                    <div><dt>Total reserved time</dt><dd id="reserved-minutes">—</dd></div>
                    <div><dt>Appointment time</dt><dd id="appointment-time">—</dd></div>
                    <div class="summary-total"><dt>Total price</dt><dd id="total-price">—</dd></div>
                </dl>
                <button class="btn btn-primary w-100" id="book-submit" type="submit" disabled><x-icon name="calendar-check" /> Confirm booking</button>
                <p class="form-text mb-0">Payment is arranged directly with the studio.</p>
            </aside>
        </form>
    @endif
</div>
@endsection
