<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { postJson } from '../core/api';
import type { InvitationContent, PublicEndpoints, PublicGuest } from '../types';

const props = defineProps<{
    content: InvitationContent;
    previewMode?: boolean;
    guest?: PublicGuest | null;
    endpoints?: PublicEndpoints | null;
}>();

const form = reactive({
    name: props.guest?.name ?? '',
    status: props.guest?.rsvp?.status ?? 'attending',
    pax: props.guest?.rsvp?.pax ?? 1,
    message: props.guest?.rsvp?.message ?? '',
});
const submitted = ref(false);
const pending = ref(false);
const error = ref('');
const successMessage = ref('');

const paxLimit = computed(() => Math.max(1, props.guest?.pax_limit ?? props.content.rsvp.max_pax_public ?? 5));
const deadlinePassed = computed(() => {
    const deadline = props.content.rsvp.deadline;
    if (!deadline) {
        return false;
    }

    return Date.now() > new Date(`${deadline}T23:59:59`).getTime();
});
const canSubmit = computed(() => props.previewMode || Boolean(props.endpoints));
const showPax = computed(() => form.status !== 'not_attending');

async function submit(): Promise<void> {
    error.value = '';

    if (props.previewMode) {
        submitted.value = true;
        successMessage.value = 'Terima kasih, konfirmasi kehadiran Anda sudah kami terima.';
        return;
    }

    if (!props.endpoints) {
        return;
    }

    pending.value = true;

    try {
        const response = await postJson<{ message: string }>(props.endpoints.rsvp, {
            invite_token: props.guest?.invite_token ?? null,
            name: form.name,
            status: form.status,
            pax: showPax.value ? form.pax : 0,
            message: form.message,
        });

        successMessage.value = response.message;
        submitted.value = true;
    } catch (exception) {
        error.value = exception instanceof Error ? exception.message : 'Konfirmasi gagal dikirim.';
    } finally {
        pending.value = false;
    }
}

function reset(): void {
    submitted.value = false;
    error.value = '';
    successMessage.value = '';
    form.name = props.guest?.name ?? '';
    form.status = props.guest?.rsvp?.status ?? 'attending';
    form.pax = props.guest?.rsvp?.pax ?? 1;
    form.message = props.guest?.rsvp?.message ?? '';
}
</script>

<template>
    <section v-if="content.rsvp.enabled" id="rsvp" class="inv-section inv-reveal">
        <p class="inv-eyebrow">KONFIRMASI KEHADIRAN</p>
        <h2 class="inv-section-title">RSVP</h2>

        <div v-if="submitted" class="inv-rsvp-done">
            <p>{{ successMessage || `Terima kasih, ${form.name || 'Tamu Undangan'}.` }}</p>
            <p v-if="previewMode" class="inv-hint">Pratinjau: RSVP akan dikirim setelah undangan diterbitkan.</p>
            <button class="inv-button inv-button-outline" type="button" @click="reset">Ubah konfirmasi</button>
        </div>

        <div v-else-if="deadlinePassed" class="inv-rsvp-done">
            <p>Batas waktu konfirmasi kehadiran sudah lewat.</p>
            <p class="inv-hint">Silakan hubungi mempelai bila perlu memperbarui konfirmasi.</p>
        </div>

        <form v-else-if="canSubmit" class="inv-form" @submit.prevent="submit">
            <label>
                <span>Nama</span>
                <input
                    v-model="form.name"
                    maxlength="80"
                    required
                    placeholder="Nama Anda"
                    :readonly="guest?.personal"
                >
            </label>
            <label>
                <span>Kehadiran</span>
                <select v-model="form.status">
                    <option value="attending">Hadir</option>
                    <option value="not_attending">Tidak hadir</option>
                    <option value="maybe">Ragu</option>
                </select>
            </label>
            <label v-if="showPax">
                <span>Jumlah orang (maks. {{ paxLimit }})</span>
                <input v-model.number="form.pax" type="number" min="1" :max="paxLimit">
            </label>
            <label v-if="content.rsvp.ask_message">
                <span>Pesan (opsional)</span>
                <textarea v-model="form.message" maxlength="300" rows="2"></textarea>
            </label>
            <p v-if="error" class="inv-form-error" role="alert">{{ error }}</p>
            <button class="inv-button" type="submit" :disabled="pending">
                {{ pending ? 'Mengirim…' : 'Kirim konfirmasi' }}
            </button>
        </form>
    </section>
</template>
