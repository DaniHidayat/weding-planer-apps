<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import PasswordInput from '../../Components/Auth/PasswordInput.vue';

const props = defineProps<{
    email: string;
    resendAvailableAt: number;
    urls: {
        home: string;
        updatePassword: string;
        sendOtp: string;
        forgotPassword: string;
        login: string;
    };
}>();

const form = useForm({
    code: '',
    password: '',
    password_confirmation: '',
});
const resendForm = useForm({ email: props.email });
const currentTime = ref(Math.floor(Date.now() / 1000));
const secondsRemaining = computed(() => Math.max(0, props.resendAvailableAt - currentTime.value));
const countdownLabel = computed(() => {
    if (secondsRemaining.value === 0) {
        return 'Kamu bisa meminta kode OTP baru sekarang.';
    }

    const minutes = Math.floor(secondsRemaining.value / 60);
    const seconds = secondsRemaining.value % 60;

    return `Kirim ulang tersedia dalam ${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
});
let timer: number | undefined;

onMounted(() => {
    timer = window.setInterval(() => {
        currentTime.value = Math.floor(Date.now() / 1000);
    }, 1000);
});

onUnmounted(() => {
    if (timer !== undefined) {
        window.clearInterval(timer);
    }
});

function submit(): void {
    form.post(props.urls.updatePassword, {
        preserveScroll: true,
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}

function resend(): void {
    resendForm.post(props.urls.sendOtp, { preserveScroll: true });
}
</script>

<template>
    <AuthLayout
        title="Reset Kata Sandi — Bismillah Nikah"
        eyebrow="VERIFIKASI EMAIL"
        heading="Buat kata sandi baru"
        description="Masukkan kode OTP yang dikirim jika email terdaftar, lalu buat kata sandi baru."
        :home-url="urls.home"
    >
        <div class="auth-status">Email tujuan: <strong>{{ email }}</strong></div>

        <form class="auth-form" @submit.prevent="submit">
            <div class="auth-field">
                <label for="code">Kode OTP</label>
                <input
                    id="code"
                    v-model="form.code"
                    name="code"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    required
                >
                <p v-if="form.errors.code" class="auth-error" role="alert">{{ form.errors.code }}</p>
            </div>
            <div class="auth-field">
                <label for="password">Kata sandi baru (minimal 8 karakter)</label>
                <PasswordInput
                    id="password"
                    v-model="form.password"
                    name="password"
                    autocomplete="new-password"
                    :minlength="8"
                />
                <p v-if="form.errors.password" class="auth-error" role="alert">{{ form.errors.password }}</p>
            </div>
            <div class="auth-field">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    :minlength="8"
                />
            </div>
            <button class="auth-button" type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Ubah kata sandi' }}
            </button>
        </form>

        <form class="auth-form" @submit.prevent="resend">
            <button
                class="auth-button secondary"
                type="submit"
                :disabled="resendForm.processing || secondsRemaining > 0"
            >
                {{ resendForm.processing ? 'Sedang mengirim...' : 'Kirim ulang kode OTP' }}
            </button>
            <small class="auth-otp-countdown" role="timer" aria-live="polite">{{ countdownLabel }}</small>
        </form>

        <div class="auth-footer">
            <Link :href="urls.forgotPassword">Ganti email</Link>
            ·
            <Link :href="urls.login">Kembali masuk</Link>
        </div>
    </AuthLayout>
</template>
