@props([
    'size' => 'md',
    'showWordmark' => true,
    'showTagline' => false,
    'theme' => 'light',
])

@php
    $iconClass = match ($size) {
        'sm' => 'h-7 w-7',
        'lg' => 'h-10 w-10',
        default => 'h-9 w-9',
    };

    $textClass = match ($size) {
        'sm' => 'text-base',
        'lg' => 'text-2xl',
        default => 'text-xl',
    };

    $rentColor = $theme === 'dark' ? 'text-white' : 'text-slate-900';
    $rideColor = $theme === 'dark' ? 'text-indigo-300' : 'text-indigo-600';
    $taglineColor = $theme === 'dark' ? 'text-slate-300' : 'text-slate-500';
    $gradId = 'rr-grad-'.\Illuminate\Support\Str::random(6);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <svg
        class="{{ $iconClass }} shrink-0 drop-shadow-[0_2px_6px_rgba(79,70,229,0.22)]"
        viewBox="0 0 40 40"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
    >
        <defs>
            <linearGradient id="{{ $gradId }}" x1="3" y1="2" x2="37" y2="38" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#6366F1"/>
                <stop offset="52%" stop-color="#4F46E5"/>
                <stop offset="100%" stop-color="#312E81"/>
            </linearGradient>
        </defs>
        <rect x="1" y="1" width="38" height="38" rx="11" fill="url(#{{ $gradId }})"/>
        <rect x="1.5" y="1.5" width="37" height="37" rx="10.5" stroke="#FFFFFF" stroke-opacity="0.16" stroke-width="1"/>
        <path d="M12.25 28.5V12.5H21.25C24.95 12.5 27.6 14.8 27.6 17.8C27.6 20.8 24.95 23.1 21.25 23.1H16.75" stroke="#FFFFFF" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M21.6 23.1L28 28.5" stroke="#FFFFFF" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round"/>
        <path d="M16.75 17.8H21.1" stroke="#A5B4FC" stroke-width="3.3" stroke-linecap="round"/>
    </svg>

    @if ($showWordmark)
        <span class="flex flex-col leading-none">
            <span class="font-display font-extrabold {{ $textClass }} tracking-[-0.03em]">
                <span class="{{ $rentColor }}">Rent</span><span class="{{ $rideColor }}">Ride</span>
            </span>
            @if ($showTagline)
                <span class="mt-0.5 text-[10px] font-semibold tracking-wide {{ $taglineColor }}">
                    Mobil &amp; Motor
                </span>
            @endif
        </span>
    @endif
</span>
