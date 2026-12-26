@extends('layouts.app')
@section('title', 'Services')
@section('content')
<div class="site-shell workspace">
    <x-page-heading title="Grooming services" description="Choose individual treatments or put together a custom visit." />
    <section data-ajax-filter aria-label="Service search">
        <form class="filters" method="get" action="{{ route('services.index') }}">
            <x-field name="q" label="Search services" :value="$search" type="search" maxlength="100" placeholder="e.g. Bath" />
            <button class="btn btn-outline-primary" type="submit">Search</button>
            <a class="btn btn-link" href="{{ route('services.index') }}" data-ajax-clear @unless(filled($search)) hidden @endunless>Clear</a>
        </form>
        <p class="form-text ajax-feedback" role="status" data-filter-message></p>
        @fragment('filter-results')
            <div data-ajax-results data-total="{{ $services->total() }}">
                @if($services->isEmpty())
                    <x-empty :title="filled($search) ? 'No services match your search' : 'No services are available yet'" icon="scissors" />
                @else
                    <div class="card-grid">@foreach($services as $service)<x-service-card :service="$service" />@endforeach</div>
                @endif
                <div class="pagination-wrap">{{ $services->links() }}</div>
            </div>
        @endfragment
    </section>
</div>
@endsection
