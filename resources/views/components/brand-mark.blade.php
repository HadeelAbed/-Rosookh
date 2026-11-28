@props(['class' => 'w-5 h-5'])

{{-- شعار رُسوخ: قوس المحراب الذي يحتضن برعماً راسخاً --}}
<svg {{ $attributes->merge([
    'class' => $class,
    'viewBox' => '0 0 32 32',
    'fill' => 'none',
    'stroke' => 'currentColor',
    'stroke-width' => '1.9',
    'stroke-linecap' => 'round',
    'stroke-linejoin' => 'round',
    'aria-hidden' => 'true',
]) }}>
    <path d="M7.5 27V15.5a8.5 8.5 0 0 1 17 0V27" />
    <path d="M16 23.5V14.5" />
    <path d="M16 17.2c2.6 0 4.3-1.7 4.4-4.3-2.6 0-4.3 1.7-4.4 4.3z" />
    <path d="M16 19.6c-2.3 0-3.8-1.5-3.9-3.9 2.3 0 3.8 1.5 3.9 3.9z" />
    <path d="M11.6 25.4c1.4 1.1 2.8 1.6 4.4 1.6s3-.5 4.4-1.6" />
</svg>
