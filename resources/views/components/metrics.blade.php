@props(['metrics'])
<div class="metric-grid">
    @foreach($metrics as [$label, $value, $icon])
        <article class="surface metric">
            <span class="icon-tile"><x-icon :name="$icon" /></span>
            <div><p>{{ $label }}</p><strong>{{ number_format($value) }}</strong></div>
        </article>
    @endforeach
</div>
