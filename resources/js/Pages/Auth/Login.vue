<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import GoogleSignIn from '../../Components/Auth/GoogleSignIn.vue';
import PasswordInput from '../../Components/Auth/PasswordInput.vue';

const props = defineProps<{
    email: string;
    urls: {
        home: string;
        loginStore: string;
        google: string;
        forgotPassword: string;
        register: string;
        terms: string;
        privacy: string;
    };
}>();

const form = useForm({
    email: props.email,
    password: '',
    remember: false,
});

function submit(): void {
    form.post(props.urls.loginStore, {
        preserveScroll: true,
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <AuthLayout
        title="Masuk — Bismillah Nikah"
        eyebrow="SELAMAT DATANG KEMBALI"
        heading="Masuk ke rencanamu"
        description="Lanjutkan menyusun hari istimewa bersama pasangan."
        :home-url="urls.home"
    >
        <GoogleSignIn :href="urls.google" label="Lanjutkan dengan Google" />

        <div class="auth-divider" role="separator"><span>atau</span></div>

        <form class="auth-form" @submit.prevent="submit">
            <div class="auth-field">
                <label for="email">Email</label>
                <input id="email" v-model="form.email" name="email" type="email" autocomplete="email" required>
                <p v-if="form.errors.email" class="auth-error" role="alert">{{ form.errors.email }}</p>
            </div>
            <div class="auth-field">
                <label for="password">Kata sandi</label>
                <PasswordInput
                    id="password"
                    v-model="form.password"
                    name="password"
                    autocomplete="current-password"
                />
                <p v-if="form.errors.password" class="auth-error" role="alert">{{ form.errors.password }}</p>
            </div>
            <label class="auth-checkbox">
                <input v-model="form.remember" type="checkbox" name="remember">
                Ingat perangkat ini
            </label>
            <button class="auth-button" type="submit" :disabled="form.processing">
                {{ form.processing ? 'Sedang masuk...' : 'Masuk dengan email' }}
            </button>
        </form>

        <p class="auth-legal-notice">
            Dengan masuk, saya menyetujui
            <a :href="urls.terms">Syarat dan Ketentuan</a>
            serta
            <a :href="urls.privacy">Kebijakan Privasi</a> Bismillah Wedding Planner.
        </p>

        <div class="auth-footer">
            <Link :href="urls.forgotPassword">Lupa kata sandi?</Link>
        </div>
        <div class="auth-footer">
            Belum punya akun? <Link :href="urls.register">Daftar sekarang</Link>
        </div>
    </AuthLayout>
</template>
