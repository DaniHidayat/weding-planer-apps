@props(['title', 'subtitle'])
<div class="page-heading">
    <div>
        <div class="eyebrow">BISMILLAH NIKAH</div>
        <h1>{{ $title }}</h1>
        <p class="page-subtitle">{{ $subtitle }}</p>
    </div>
    @isset($action)
        <div class="heading-actions">{{ $action }}</div>
    @endisset
</div>
