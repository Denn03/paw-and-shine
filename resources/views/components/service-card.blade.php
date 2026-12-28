@props(['service'])
@php
    [$icon, $tone] = match($service->name) {
        'Basic Bath' => ['droplet', 'mint'],
        'Full Grooming', 'Hair Trimming' => ['scissors', 'peach'],
        'Spa Treatment' => ['stars', 'peach'],
        'Ear Cleaning' => ['ear', 'mint'],
        'Teeth Cleaning' => ['emoji-smile', 'lavender'],
        default => ['paw', 'lavender'],
    };
@endphp
<article class="surface service-card">
    @if($service->image_path)
        <img class="service-image" src="{{ route('services.image', $service) }}" alt="" loading="lazy">
    @else
        <span class="icon-tile tone-{{ $tone }}"><x-icon :name="$icon" /></span>
    @endif
    <h3>{{ $service->name }}</h3>
    <p>{{ $service->description }}</p>
    <div class="service-meta">
        <span><x-icon name="clock" /> {{ $service->duration_minutes }} min</span>
        <strong>{{ \App\Support\Money::mmk($service->price) }}</strong>
    </div>
    @unless(auth()->user()?->isAdmin())
        <a class="service-link" href="{{ route('appointments.create', ['service' => $service->id]) }}">Book {{ $service->name }} <x-icon name="arrow-right" /></a>
    @endunless
</article>
