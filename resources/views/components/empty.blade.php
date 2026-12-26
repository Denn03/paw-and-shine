@props(['title', 'icon' => 'paw'])
<div {{ $attributes->class('empty-state') }}>
    <span class="icon-tile"><x-icon :name="$icon" /></span>
    <h3>{{ $title }}</h3>
    @if($slot->isNotEmpty())<div>{{ $slot }}</div>@endif
</div>
