@props(['name'])
@if($name === 'paw')
    <span {{ $attributes->class('paw-icon') }} aria-hidden="true"><span></span></span>
@else
    <i {{ $attributes->class('bi bi-'.$name) }} aria-hidden="true"></i>
@endif
