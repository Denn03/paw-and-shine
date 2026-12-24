@props(['customer' => null, 'source' => null])

<span {{ $attributes->class('profile-avatar') }} aria-hidden="true">
    @if($customer?->image_path)
        <img src="{{ $source ?? route('profile.image') }}" alt="">
    @else
        <x-icon name="person-circle" />
    @endif
</span>
