<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Layouts/AuthLayout.vue';

const props = defineProps<{
    urls: {
        home: string;
        logout: string;
        verificationSend: string;
    };
}>();

const resendForm = useForm({});
const logoutForm = useForm({});
</script>

<template>
    <AuthLayout
        title="Verifikasi email — Bismillah Nikah"
        eyebrow="SATU LANGKAH LAGI"
        heading="Verifikasi emailmu"
        description="Kami sudah mengirim tautan verifikasi ke alamat email yang kamu daftarkan. Buka tautan tersebut untuk melanjutkan."
        :home-url="urls.home"
    >
        <form class="auth-form" @submit.prevent="resendForm.post(props.urls.verificationSend)">
            <button class="auth-button" type="submit" :disabled="resendForm.processing">
                {{ resendForm.processing ? 'Sedang mengirim...' : 'Kirim ulang tautan' }}
            </button>
        </form>
        <form class="auth-form" @submit.prevent="logoutForm.post(props.urls.logout)">
            <button class="auth-button secondary" type="submit" :disabled="logoutForm.processing">
                {{ logoutForm.processing ? 'Sedang keluar...' : 'Keluar' }}
            </button>
        </form>
    </AuthLayout>
</template>
