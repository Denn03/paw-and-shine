@props(['value'])
<span {{ $attributes->class(['status-pill', 'status-'.$value]) }}>{{ ucfirst(str_replace('_', ' ', $value)) }}</span>
