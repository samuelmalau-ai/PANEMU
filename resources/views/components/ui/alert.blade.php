@props([
    'type' => 'info',
    'title' => null,
    'messages' => [],
])

@php
    $styles = match ($type) {
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'success' => 'border-emerald-200 bg-panemu-green-soft text-panemu-green-ink',
        'warning' => 'border-amber-200 bg-panemu-accent-soft text-panemu-accent',
        default => 'border-panemu-line bg-panemu-surface text-panemu-ink',
    };

    $icon = match ($type) {
        'error' => 'error',
        'success' => 'check_circle',
        'warning' => 'warning',
        default => 'info',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-xl border px-4 py-3 text-sm {$styles}"]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <div class="flex items-start gap-2.5">
        <x-ui.icon :name="$icon" class="mt-0.5 h-[18px] w-[18px] shrink-0" />
        <div class="min-w-0 flex-1">
            @if ($title)
                <p class="font-semibold">{{ $title }}</p>
            @endif

            @if (!empty($messages))
                <ul class="mt-1 list-disc space-y-1 pl-5">
                    @foreach ($messages as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @elseif ($slot->isNotEmpty())
                <div class="{{ $title ? 'mt-1' : '' }}">{{ $slot }}</div>
            @endif
        </div>
    </div>
</div>
