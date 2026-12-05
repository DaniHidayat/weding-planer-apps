@props(['label', 'value', 'hint', 'percent', 'tone' => '', 'icon' => '◈'])
<article class="card stat-card">
    <div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon {{ $tone ?? '' }}">{{ $icon ?? '◈' }}</span></div>
    <div class="stat-value">{{ $value }}</div>
    <div class="stat-foot"><span>{{ $hint }}</span><span>{{ $percent }}%</span></div>
    <div class="progress-track"><div class="progress-fill {{ $tone ?? '' }}" style="width: {{ min(100, max(0, $percent)) }}%"></div></div>
</article>
