@props([
    'suffix' => '.com',
    'warnaAksen' => '#34D399',
    'warnaAksenTerang' => null,
    'ukuran' => 'md',
    'modeGelap' => true,
])

@php
    $dim = match ($ukuran) {
        'xs' => ['text' => 'text-[15px]', 'suffix' => 'text-[14px]', 'bar' => 'h-[2.5px] mt-[3px] gap-[2px]', 'minW' => 'min-w-[82px]'],
        'sm' => ['text' => 'text-lg', 'suffix' => 'text-[16px]', 'bar' => 'h-[3px] mt-1 gap-[3px]', 'minW' => 'min-w-[94px]'],
        'lg' => ['text' => 'text-2xl', 'suffix' => 'text-[22px]', 'bar' => 'h-[4px] mt-1.5 gap-[4px]', 'minW' => 'min-w-[134px]'],
        'xl' => ['text' => 'text-3xl', 'suffix' => 'text-[28px]', 'bar' => 'h-[5px] mt-1.5 gap-[5px]', 'minW' => 'min-w-[164px]'],
        default => ['text' => 'text-xl', 'suffix' => 'text-[19px]', 'bar' => 'h-[3.5px] mt-1 gap-[3px]', 'minW' => 'min-w-[112px]'],
    };

    $aksenTerang = $warnaAksenTerang ?? $warnaAksen;
    $warnaTeks = $modeGelap ? 'text-white' : 'text-slate-900 dark:text-white';

    [$segDua, $segTiga] = match (strtolower($warnaAksen)) {
        '#38bdf8' => ['#059669', '#D97706'],
        '#fbbf24' => ['#059669', '#0284C7'],
        '#fb7185' => ['#D97706', '#0284C7'],
        '#c084fc' => ['#0284C7', '#059669'],
        default => ['#0284C7', '#D97706'],
    };
@endphp

<span class="inline-flex flex-col items-stretch whitespace-nowrap select-none {{ $dim['minW'] }}"
    style="--aksen-terang: {{ $aksenTerang }}; --aksen-gelap: {{ $warnaAksen }};">
    <span class="inline-flex items-baseline leading-none">
        <span class="font-sans font-medium tracking-[-0.03em] {{ $dim['text'] }} {{ $warnaTeks }}">jebolin</span>
        @if ($modeGelap)
            <span class="font-space font-extrabold tracking-[-0.01em] {{ $dim['suffix'] }}" style="color: {{ $warnaAksen }}">{{ $suffix }}</span>
        @else
            <span class="logo-suffix-adaptive font-space font-extrabold tracking-[-0.01em] {{ $dim['suffix'] }}">{{ $suffix }}</span>
        @endif
    </span>
    {{-- Base #09C — Progress Split Ribbon (58% / 26% / 16%) --}}
    <span class="flex w-full items-center {{ $dim['bar'] }}" aria-hidden="true">
        @if ($modeGelap)
            <span class="h-full rounded-full" style="width: 58%; background-color: {{ $warnaAksen }};"></span>
        @else
            <span class="logo-seg1-adaptive h-full rounded-full" style="width: 58%;"></span>
        @endif
        <span class="h-full rounded-full" style="width: 26%; background-color: {{ $segDua }};"></span>
        <span class="h-full rounded-full" style="width: 16%; background-color: {{ $segTiga }};"></span>
    </span>
</span>
