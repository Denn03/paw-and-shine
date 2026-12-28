@extends('layouts.app')
@section('title', 'My appointments')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="My appointments" description="See your upcoming visits, past appointments and payment status.">
        <a class="btn btn-primary" href="{{ route('appointments.create') }}"><x-icon name="calendar3" /> Book a visit</a>
    </x-page-heading>
    <section class="surface panel" data-ajax-filter>
        <form method="get" action="{{ route('appointments.index') }}" class="filters mb-3">
            <div class="field"><label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select"><option value="">All statuses</option>
                    @foreach(\App\Models\Appointment::STATUSES as $choice)<option value="{{ $choice }}" @selected($status === $choice)>{{ ucfirst($choice) }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="sort" class="form-label">Sort by</label>
                <select id="sort" name="sort" class="form-select">
                    <option value="" @selected(! $scheduled)>Recently booked</option>
                    <option value="scheduled" @selected($scheduled)>Scheduled date</option>
                </select>
            </div>
            <button class="btn btn-outline-primary" type="submit">Filter</button>
            <a class="btn btn-link" href="{{ route('appointments.index') }}" data-ajax-clear @unless($status || $scheduled) hidden @endunless>Clear</a>
        </form>
        <p class="form-text ajax-feedback" role="status" data-filter-message></p>
        @fragment('filter-results')
            <div data-ajax-results data-total="{{ $appointments->total() }}">
                <x-appointment-table :appointments="$appointments" />
                <div class="pagination-wrap">{{ $appointments->links() }}</div>
            </div>
        @endfragment
    </section>
</div>
@endsection
