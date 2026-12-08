@props(['dark' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg viewBox="0 0 40 40" class="size-9 shrink-0" aria-hidden="true">
        <defs>
            <linearGradient id="logo-g" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#3768f5" />
                <stop offset="1" stop-color="#1c2fae" />
            </linearGradient>
        </defs>
        <rect width="40" height="40" rx="11" fill="url(#logo-g)" />
        <path d="M13 10.5h8.2c4.1 0 6.5 2 6.5 5.1 0 2-1.1 3.4-2.9 4 2.3.5 3.7 2.1 3.7 4.4 0 3.4-2.6 5.5-6.9 5.5H13V10.5Z" fill="#fff" />
        <path d="M17.2 14.1v4.4h3.5c1.6 0 2.5-.8 2.5-2.2s-.9-2.2-2.5-2.2h-3.5Zm0 7.8v4.6h3.9c1.7 0 2.7-.8 2.7-2.3s-1-2.3-2.7-2.3h-3.9Z" fill="url(#logo-g)" />
    </svg>
    <span class="leading-none">
        <span @class(['block text-lg font-extrabold tracking-tight', 'text-white' => $dark, 'text-ink-950' => ! $dark])>Bittech</span>
        <span @class(['block text-[10px] font-semibold tracking-[0.18em] uppercase', 'text-ink-300' => $dark, 'text-ink-500' => ! $dark])>General Trading</span>
    </span>
</span>
