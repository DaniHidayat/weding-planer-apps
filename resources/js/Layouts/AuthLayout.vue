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
</template>

<style>
.auth-page {
    display: grid;
    min-height: 100vh;
    place-items: center;
    padding: 20px;
    background: #f7f8f4;
    color: #25352e;
    font-family: "Nunito Sans", Arial, sans-serif;
}

.auth-panel {
    width: min(440px, 100%);
    padding: 30px;
    border: 1px solid #e8ece5;
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 12px 40px #25352e0b;
}

.auth-brand {
    display: block;
    margin-bottom: 24px;
    color: #4b6654;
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
    color: #718b78;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.2px;
    text-transform: uppercase;
}

.auth-heading {
    margin: 0 0 8px;
    color: #25352e;
    font: 600 26px Georgia, serif;
}

.auth-description {
    margin: 0 0 20px;
    color: #829087;
    font-size: 13px;
    line-height: 1.6;
}

.auth-form {
    display: grid;
    gap: 14px;
    margin-top: 16px;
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
    border: 1px solid #e4e9e2;
    border-radius: 8px;
    background: #fff;
    color: #25352e;
    font: inherit;
}

.auth-field input:focus {
    border-color: #718b78;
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
    background: #4b6654;
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}

.auth-button:hover:not(:disabled) {
    background: #405947;
}

.auth-button:disabled {
    cursor: wait;
    opacity: .7;
}

.auth-button.secondary {
    border: 1px solid #e5e9e3;
    background: #fff;
    color: #4b6654;
}

.auth-button.secondary:hover:not(:disabled) {
    background: #f7f8f4;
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
    color: #718b78;
    cursor: pointer;
}

.auth-password-toggle:hover {
    background: #f4f6f1;
    color: #4b6654;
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
    accent-color: #4b6654;
}

.auth-error {
    margin: 0;
    color: #a75f59;
    font-size: 12px;
}

.auth-status {
    margin: 16px 0;
    padding: 10px;
    border-radius: 8px;
    background: #edf3ed;
    color: #4b6654;
    font-size: 12px;
    line-height: 1.5;
}

.auth-footer {
    margin-top: 18px;
    color: #879289;
    font-size: 12px;
    text-align: center;
}

.auth-footer a {
    color: #4b6654;
    font-weight: 700;
}

.auth-legal-notice {
    margin: 16px 0 0;
    color: #879289;
    font-size: 11px;
    line-height: 1.65;
    text-align: center;
}

.auth-legal-notice a {
    color: #4b6654;
    font-weight: 700;
    text-decoration: underline;
    text-underline-offset: 2px;
}

.auth-legal-notice a:hover {
    color: #405947;
}

.auth-otp-countdown {
    display: block;
    color: #829087;
    font-size: 11px;
    text-align: center;
}

@media (max-width: 480px) {
    .auth-panel {
        padding: 24px;
    }
}
</style>
