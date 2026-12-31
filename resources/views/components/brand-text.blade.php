@props([
    'suffix' => 'ASN',
    'warnaSuffix' => null,
])

<span {{ $attributes->merge(['class' => 'inline-flex items-baseline leading-none whitespace-nowrap']) }}>
    <span class="font-sans font-medium tracking-[-0.02em]">jebolin</span><span class="font-space font-extrabold tracking-[-0.01em]" @if($warnaSuffix) style="color: {{ $warnaSuffix }}" @endif>{{ $suffix }}</span>
</span>
