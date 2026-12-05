@props(['value' => 0])
<span {{ $attributes->merge(['class' => 'amount']) }}>Rp{{ number_format((int) $value, 0, ',', '.') }}</span>
