@props(['class' => 'w-full h-full'])

{{-- شعار رُسوخ: برعمٌ ينبت من كتاب مفتوح — رُسوخٌ في الحفظ ونماءٌ بالوحي --}}
<svg {{ $attributes->merge([
    'class' => $class,
    'viewBox' => '0 0 32 32',
    'fill' => 'none',
    'aria-hidden' => 'true',
]) }}>
    <rect x="0.5" y="0.5" width="31" height="31" rx="9.5" fill="#2F7D6B" />
    <path d="M16 26.1c-2.2-1.2-4.6-1.8-7-1.8v-3.5c2.4 0 4.8.6 7 1.8 2.2-1.2 4.6-1.8 7-1.8v3.5c-2.4 0-4.8.6-7 1.8z" fill="#FBF4E6" />
    <path d="M16 20.9V10.6" stroke="#FBF4E6" stroke-width="2.4" stroke-linecap="round" />
    <path d="M16 14.6c3.4 0 5.9-2.4 6-5.9-3.4 0-5.9 2.4-6 5.9z" fill="#B7E0D0" />
    <path d="M16 17.4c-2.9 0-5-2-5.1-5.1 2.9 0 5 2 5.1 5.1z" fill="#8FC9B6" />
</svg>
