<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const props = defineProps<{
    email: string;
    urls: {
        home: string;
        sendOtp: string;
        login: string;
    };
}>();

const form = useForm({ email: props.email });

function submit(): void {
    form.post(props.urls.sendOtp, { preserveScroll: true });
}
</script>

<template>
    <AuthLayout
        title="Lupa Kata Sandi — Bismillah Nikah"
        eyebrow="PEMULIHAN AKUN"
        heading="Lupa kata sandi?"
        description="Masukkan email akunmu. Kami akan mengirimkan kode OTP untuk membuat kata sandi baru."
        :home-url="urls.home"
    >
        <form class="auth-form" @submit.prevent="submit">
            <div class="auth-field">
                <label for="email">Email</label>
                <input id="email" v-model="form.email" name="email" type="email" autocomplete="email" required>
                <p v-if="form.errors.email" class="auth-error" role="alert">{{ form.errors.email }}</p>
            </div>
            <button class="auth-button" type="submit" :disabled="form.processing">
                {{ form.processing ? 'Sedang mengirim...' : 'Kirim kode OTP' }}
            </button>
        </form>
        <div class="auth-footer">
            <Link :href="urls.login">Kembali ke halaman masuk</Link>
        </div>
    </AuthLayout>
</template>
