@props([
    'icon' => 'eco',
    'title',
    'description' => null,
    'actionHref' => null,
    'actionLabel' => null,
    'dark' => false,
    'compact' => false,
])

<div {{ $attributes->merge([
    'class' => $dark
        ? 'rounded-xl border border-white/15 bg-white/10 px-4 py-6 text-center text-white'
        : ($compact
            ? 'flex min-h-40 flex-col items-center justify-center rounded-xl border border-dashed border-panemu-line bg-panemu-surface px-4 py-6 text-center'
            : 'rounded-2xl border border-dashed border-panemu-line bg-white px-6 py-12 text-center sm:px-10'),
]) }}>
    @if (!$dark)
        <span class="mx-auto flex {{ $compact ? 'h-11 w-11 rounded-xl' : 'h-14 w-14 rounded-2xl' }} items-center justify-center bg-panemu-green-soft text-panemu-green" aria-hidden="true">
            <span class="material-symbols-outlined {{ $compact ? 'text-2xl' : 'text-3xl' }}">{{ $icon }}</span>
        </span>
    @endif

    <h3 @class([
        'font-display text-panemu-ink' => !$dark,
        'text-sm font-semibold' => $dark || $compact,
        'mt-2' => !$dark && $compact,
        'mt-5 text-xl' => !$dark && !$compact,
    ])>
        {{ $title }}
    </h3>

    @if ($description)
        <p @class([
            'mx-auto max-w-lg leading-6',
            'mt-1 text-xs text-slate-300' => $dark,
            'mt-1 max-w-xs text-xs leading-5 text-panemu-muted' => !$dark && $compact,
            'mt-2 text-sm text-panemu-muted' => !$dark && !$compact,
        ])>
            {{ $description }}
        </p>
    @endif

    @if ($actionHref && $actionLabel)
        <a href="{{ $actionHref }}" class="mt-5 inline-flex items-center gap-1.5 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
            {{ $actionLabel }}
        </a>
    @endif
</div>
