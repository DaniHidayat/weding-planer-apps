@php
    $appTheme = \App\Support\AppTheme::current();
    $appThemeVariables = \App\Support\AppTheme::cssVariables($appTheme['key']);
@endphp
<meta name="theme-color" content="{{ $appTheme['meta_color'] }}">
<style id="app-theme-vars">
:root {
@foreach ($appThemeVariables as $themeVariable => $themeValue)
    {{ $themeVariable }}: {{ $themeValue }};
@endforeach
    --bg: var(--theme-bg);
    --card: var(--theme-surface);
}
@if ($appTheme['key'] === 'second')
html[data-app-theme="second"] body {
    background-color: var(--theme-bg);
    color: var(--theme-text-primary);
}
html[data-app-theme="second"] .brand,
html[data-app-theme="second"] .button,
html[data-app-theme="second"] .eyebrow {
    color: var(--theme-primary-600);
}
html[data-app-theme="second"] .button {
    background: var(--theme-primary-600);
    color: #fff;
}
html[data-app-theme="second"] .button.secondary {
    background: var(--theme-surface);
    color: var(--theme-primary-700);
    border-color: var(--theme-border);
}
html[data-app-theme="second"] .panel {
    border-color: var(--theme-border);
    background: var(--theme-surface);
    box-shadow: 0 12px 40px rgba(15, 23, 42, 0.06);
}
html[data-app-theme="second"] .status {
    background: var(--theme-primary-50);
    color: var(--theme-primary-700);
}
html[data-app-theme="second"] .footer,
html[data-app-theme="second"] p {
    color: var(--theme-text-secondary);
}
html[data-app-theme="second"] .footer a,
html[data-app-theme="second"] .footer a:hover {
    color: var(--theme-primary-600);
}
@endif
</style>
