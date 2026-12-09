@props(['name'])

<svg {{ $attributes }} aria-hidden="true" focusable="false">
    <use href="#icon-{{ $name }}"></use>
</svg>
