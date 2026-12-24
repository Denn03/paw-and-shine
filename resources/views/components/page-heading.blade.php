@props(['title', 'description' => null, 'eyebrow' => null])
<header class="page-heading">
    <div>
        @if($eyebrow)<p class="section-label">{{ $eyebrow }}</p>@endif
        <h1>{{ $title }}</h1>
        @if($description)<p class="page-description">{{ $description }}</p>@endif
    </div>
    @if($slot->isNotEmpty())<div class="heading-actions">{{ $slot }}</div>@endif
</header>
