@props([
    'value' => 0,
    'total' => 3,
    'activeClass' => 'text-amber-400',
    'inactiveClass' => 'text-slate-300',
])

<span
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-0.5']) }}
    role="img"
    aria-label="{{ $value }} dari {{ $total }} bintang"
    data-rating-stars
    data-total="{{ $total }}"
    data-active-class="{{ $activeClass }}"
    data-inactive-class="{{ $inactiveClass }}"
>
    @for ($star = 0; $star < $total; $star++)
        <x-icon
            :name="$star < $value ? 'star-filled' : 'star-outline'"
            class="h-4 w-4 {{ $star < $value ? $activeClass : $inactiveClass }}"
        />
    @endfor
</span>
