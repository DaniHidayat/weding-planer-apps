<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';

type SharedProps = {
    flash: {
        status: string | null;
    };
};

defineProps<{
    title: string;
    eyebrow: string;
    heading: string;
    description: string;
    homeUrl: string;
}>();

const page = usePage<SharedProps>();
</script>

<template>
    <Head :title="title" />

    <div class="auth-page">
        <div class="auth-shell">
            <aside class="auth-visual">
                <img
                    class="auth-visual-image"
                    :src="'/images/landing/login-planning.jpg'"
                    alt="Kalender pernikahan di ponsel dengan cincin dan bunga"
                    loading="eager"
                    decoding="async"
                >
                <div class="auth-visual-overlay" aria-hidden="true"></div>
                <div class="auth-visual-content">
                    <p class="auth-visual-eyebrow">BISMILLAH WEDDING PLANNER</p>
                    <h2 class="auth-visual-heading">Rencanakan hari istimewa dengan lebih tenang.</h2>
                    <ul class="auth-visual-benefits">
                        <li>Timeline dan checklist tersusun rapi</li>
                        <li>Anggaran terpantau tanpa bocor</li>
                        <li>Vendor lokal dalam satu tempat</li>
                    </ul>
                </div>
            </aside>

            <main class="auth-panel">
                <Link class="auth-brand" :href="homeUrl" aria-label="Bismillah Nikah, beranda">
                    <strong>Bismillah Nikah</strong>
                    <span>WEDDING PLANNER</span>
                </Link>
                <div class="auth-eyebrow">{{ eyebrow }}</div>
                <h1 class="auth-heading">{{ heading }}</h1>
                <p class="auth-description">{{ description }}</p>
                <div v-if="page.props.flash.status" class="auth-status" role="status">
                    {{ page.props.flash.status }}
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>

<style>
.auth-page {
    display: grid;
    min-height: 100vh;
    place-items: center;
    padding: 16px;
    background: var(--theme-bg);
    color: var(--ink);
    font-family: "Nunito Sans", Arial, sans-serif;
}

.auth-shell {
    display: grid;
    width: min(1120px, 100%);
    height: min(760px, calc(100vh - 32px));
    grid-template-columns: minmax(0, 1.02fr) minmax(0, .98fr);
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 24px 70px var(--ink)12;
}

.auth-visual {
    position: relative;
    min-height: 0;
    overflow: hidden;
    background: var(--ink);
}

.auth-visual-image {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.auth-visual-overlay {
    position: absolute;
    inset: 0;
    background:
        linear-gradient(180deg, color-mix(in srgb, var(--sage-dark) 8%, transparent) 34%, color-mix(in srgb, var(--sage-dark) 84%, transparent) 100%),
        linear-gradient(90deg, color-mix(in srgb, var(--sage-dark) 32%, transparent), transparent 62%);
}

.auth-visual-content {
    position: relative;
    z-index: 1;
    display: flex;
    height: 100%;
    flex-direction: column;
    justify-content: flex-end;
    padding: 34px 36px 32px;
    color: #fff;
}

.auth-visual-eyebrow {
    margin: 0 0 12px;
    color: var(--sage-light);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 2px;
}

.auth-visual-heading {
    max-width: 400px;
    margin: 0;
    font: 600 30px/1.22 Georgia, serif;
    letter-spacing: -.4px;
}

.auth-visual-benefits {
    display: grid;
    gap: 9px;
    margin: 18px 0 0;
    padding: 0;
    list-style: none;
}

.auth-visual-benefits li {
    display: flex;
    align-items: center;
    gap: 11px;
    color: var(--sage-light);
    font-size: 13px;
    line-height: 1.4;
}

.auth-visual-benefits li::before {
    content: "âœ“";
    display: grid;
    width: 21px;
    height: 21px;
    flex: 0 0 21px;
    place-items: center;
    border: 1px solid rgba(255, 255, 255, .38);
    border-radius: 50%;
    background: rgba(255, 255, 255, .14);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
}

.auth-panel {
    display: flex;
    width: 100%;
    min-height: 0;
    flex-direction: column;
    justify-content: center;
    overflow-y: auto;
    padding: 34px 46px;
    background: #fff;
}

.auth-brand {
    display: block;
    margin-bottom: 18px;
    color: var(--sage-dark);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.4px;
    text-decoration: none;
}

.auth-brand strong {
    display: block;
    margin-bottom: 5px;
    font: 600 25px Georgia, serif;
    letter-spacing: 0;
}

.auth-eyebrow {
    margin-bottom: 8px;
    color: var(--sage);
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;
}

.auth-heading {
    margin: 0 0 8px;
    color: var(--ink);
    font: 600 26px Georgia, serif;
}

.auth-description {
    margin: 0 0 16px;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.6;
}

.auth-form {
    display: grid;
    gap: 12px;
    margin-top: 14px;
}

.auth-field {
    display: grid;
    gap: 6px;
}

.auth-field label {
    font-size: 12px;
    font-weight: 600;
}

.auth-field input {
    width: 100%;
    height: 42px;
    padding: 0 11px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: #fff;
    color: var(--ink);
    font: inherit;
}

.auth-field input:focus {
    border-color: var(--sage);
    outline: 3px solid rgba(113, 139, 120, .15);
}

.auth-button {
    display: flex;
    width: 100%;
    min-height: 42px;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-top: 2px;
    padding: 8px 14px;
    border: 0;
    border-radius: 8px;
    background: var(--sage-dark);
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}

.auth-button:hover:not(:disabled) {
    background: var(--sage-dark);
}

.auth-button:disabled {
    cursor: wait;
    opacity: .7;
}

.auth-button.secondary {
    border: 1px solid var(--line);
    background: #fff;
    color: var(--sage-dark);
}

.auth-button.secondary:hover:not(:disabled) {
    background: var(--theme-bg);
}

.auth-divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 14px 0 0;
    color: var(--muted);
    font-size: 11px;
}

.auth-divider::before,
.auth-divider::after {
    height: 1px;
    flex: 1;
    background: var(--line);
    content: "";
}

.auth-google-mark {
    width: 18px;
    height: 18px;
    flex: 0 0 18px;
}

.auth-password {
    position: relative;
}

.auth-password input {
    padding-right: 44px;
}

.auth-password-toggle {
    position: absolute;
    top: 50%;
    right: 7px;
    display: grid;
    width: 30px;
    height: 30px;
    place-items: center;
    transform: translateY(-50%);
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: var(--sage);
    cursor: pointer;
}

.auth-password-toggle:hover {
    background: var(--sage-light);
    color: var(--sage-dark);
}

.auth-password-toggle:focus-visible {
    outline: 3px solid rgba(113, 139, 120, .35);
    outline-offset: 1px;
}

.auth-password-toggle svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.75;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.auth-checkbox {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
}

.auth-checkbox input {
    width: 16px;
    height: 16px;
    accent-color: var(--sage-dark);
}

.auth-error {
    margin: 0;
    color: var(--theme-error);
    font-size: 12px;
}

.auth-status {
    margin: 16px 0;
    padding: 10px;
    border-radius: 8px;
    background: var(--sage-light);
    color: var(--sage-dark);
    font-size: 12px;
    line-height: 1.5;
}

.auth-footer {
    margin-top: 12px;
    color: var(--muted);
    font-size: 12px;
    text-align: center;
}

.auth-footer a {
    color: var(--sage-dark);
    font-weight: 700;
}

.auth-legal-notice {
    margin: 12px 0 0;
    color: var(--muted);
    font-size: 11px;
    line-height: 1.6;
    text-align: center;
}

.auth-legal-notice a {
    color: var(--sage-dark);
    font-weight: 700;
    text-decoration: underline;
    text-underline-offset: 2px;
}

.auth-legal-notice a:hover {
    color: var(--sage-dark);
}

.auth-otp-countdown {
    display: block;
    color: var(--muted);
    font-size: 11px;
    text-align: center;
}

@media (max-width: 900px) {
    .auth-shell {
        height: auto;
        grid-template-columns: 1fr;
    }

    .auth-visual {
        min-height: 300px;
    }

    .auth-visual-content {
        padding: 30px;
    }

    .auth-visual-heading {
        max-width: 420px;
        font-size: 27px;
    }

    .auth-visual-benefits {
        gap: 8px;
        margin-top: 16px;
    }

    .auth-visual-benefits li {
        font-size: 12px;
    }

    .auth-panel {
        padding: 38px 34px 40px;
    }
}

@media (max-height: 820px) and (min-width: 901px) {
    .auth-page {
        padding: 12px;
    }

    .auth-shell {
        height: calc(100vh - 24px);
    }

    .auth-visual-content {
        padding: 26px 30px;
    }

    .auth-visual-heading {
        font-size: 27px;
    }

    .auth-visual-benefits {
        gap: 7px;
        margin-top: 14px;
    }

    .auth-panel {
        padding: 24px 38px;
    }

    .auth-brand {
        margin-bottom: 14px;
    }

    .auth-heading {
        font-size: 24px;
    }

    .auth-description {
        margin-bottom: 12px;
        font-size: 12px;
    }

    .auth-form {
        gap: 10px;
        margin-top: 12px;
    }

    .auth-divider {
        margin-top: 12px;
    }

    .auth-field input {
        height: 40px;
    }

    .auth-legal-notice {
        margin-top: 10px;
        font-size: 10px;
    }
}

@media (max-height: 720px) and (min-width: 901px) {
    .auth-visual-benefits {
        display: none;
    }

    .auth-brand {
        margin-bottom: 10px;
    }

    .auth-eyebrow {
        margin-bottom: 5px;
    }

    .auth-description {
        margin-bottom: 8px;
    }

    .auth-footer {
        margin-top: 8px;
    }
}

@media (max-width: 480px) {
    .auth-page {
        padding: 0;
    }

    .auth-shell {
        border: 0;
        border-radius: 0;
    }

    .auth-visual {
        min-height: 215px;
    }

    .auth-visual-content {
        padding: 22px 20px;
    }

    .auth-visual-eyebrow {
        margin-bottom: 9px;
        font-size: 9px;
    }

    .auth-visual-heading {
        max-width: 300px;
        font-size: 22px;
    }

    .auth-visual-benefits {
        display: none;
    }

    .auth-panel {
        padding: 26px 20px 34px;
    }
}
</style>
