@props([
    'checked' => false,
])

<label class="inline-flex cursor-pointer select-none items-center gap-2.5">
    <input type="checkbox" class="peer sr-only" @checked($checked) {{ $attributes }}>
    <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full bg-slate-200 transition peer-checked:bg-teal-600 peer-focus-visible:ring-2 peer-focus-visible:ring-teal-400 peer-focus-visible:ring-offset-2 after:absolute after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow-sm after:transition peer-checked:after:translate-x-4"></span>
    @if ($slot->isNotEmpty())
        <span class="text-xs font-medium text-slate-600">{{ $slot }}</span>
    @endif
</label>
