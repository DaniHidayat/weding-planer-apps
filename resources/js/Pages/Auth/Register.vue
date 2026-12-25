<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import GoogleSignIn from '../../Components/Auth/GoogleSignIn.vue';
import PasswordInput from '../../Components/Auth/PasswordInput.vue';

const props = defineProps<{
    name: string;
    email: string;
    urls: {
        home: string;
        registerStore: string;
        google: string;
        login: string;
        terms: string;
        privacy: string;
    };
}>();

const form = useForm({
    name: props.name,
    email: props.email,
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post(props.urls.registerStore, {
        preserveScroll: true,
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <AuthLayout
        title="Daftar — Bismillah Nikah"
        eyebrow="MULAI DENGAN BISMILLAH"
        heading="Buat akunmu"
        description="Rencana pernikahan kalian tersimpan aman dalam satu tempat."
        :home-url="urls.home"
    >
        <GoogleSignIn :href="urls.google" label="Daftar dengan Google" />

        <div class="auth-divider" role="separator"><span>atau</span></div>

        <form class="auth-form" @submit.prevent="submit">
            <div class="auth-field">
                <label for="name">Nama</label>
                <input id="name" v-model="form.name" name="name" autocomplete="name" required>
                <p v-if="form.errors.name" class="auth-error" role="alert">{{ form.errors.name }}</p>
            </div>
            <div class="auth-field">
                <label for="email">Email</label>
                <input id="email" v-model="form.email" name="email" type="email" autocomplete="email" required>
                <p v-if="form.errors.email" class="auth-error" role="alert">{{ form.errors.email }}</p>
            </div>
            <div class="auth-field">
                <label for="password">Kata sandi (minimal 8 karakter)</label>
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
                <label for="password_confirmation">Ulangi kata sandi</label>
                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    :minlength="8"
                />
            </div>
            <button class="auth-button" type="submit" :disabled="form.processing">
                {{ form.processing ? 'Membuat akun...' : 'Buat akun' }}
            </button>
        </form>

        <p class="auth-legal-notice">
            Dengan mendaftar, saya menyetujui
            <a :href="urls.terms">Syarat dan Ketentuan</a>
            serta
            <a :href="urls.privacy">Kebijakan Privasi</a> Bismillah Wedding Planner.
        </p>

        <div class="auth-footer">
            Sudah punya akun? <Link :href="urls.login">Masuk</Link>
        </div>
    </AuthLayout>
</template>
