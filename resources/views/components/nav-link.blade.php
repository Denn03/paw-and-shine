@props(['route', 'match' => null])
@php($active = request()->routeIs(...explode(',', $match ?? $route)))
<a href="{{ route($route) }}" @class(['nav-link', 'is-active' => $active]) @if($active) aria-current="page" @endif>{{ $slot }}</a>
