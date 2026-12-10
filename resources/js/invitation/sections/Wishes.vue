<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { getJson, postJson } from '../core/api';
import type { InvitationContent, InvitationWishItem, PublicEndpoints, PublicGuest } from '../types';

const props = defineProps<{
    content: InvitationContent;
    previewMode?: boolean;
    guest?: PublicGuest | null;
    endpoints?: PublicEndpoints | null;
}>();

type WishResponse = {
    data: InvitationWishItem[];
    meta: { current_page: number; last_page: number; total: number; per_page: number };
};

const wishes = ref<InvitationWishItem[]>([]);
const form = reactive({ name: props.guest?.name ?? '', message: '' });
const honeypot = ref('');
const submitted = ref(false);
const notice = ref('');
const error = ref('');
const pending = ref(false);
const loading = ref(false);
const loadingMore = ref(false);
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);

const linkPattern = /(https?:\/\/|www\.|\[url|\.com\b|\.id\b)/i;

async function load(target = 1): Promise<void> {
    if (!props.endpoints || props.previewMode) {
        return;
    }

    const initial = target === 1;
    if (initial) {
        loading.value = true;
    } else {
        loadingMore.value = true;
    }

    error.value = '';

    try {
        const response = await getJson<WishResponse>(`${props.endpoints.wishes}?page=${target}`);
        wishes.value = initial ? response.data : [...wishes.value, ...response.data];
        page.value = response.meta.current_page;
        lastPage.value = response.meta.last_page;
        total.value = response.meta.total;
    } catch (exception) {
        error.value = exception instanceof Error ? exception.message : 'Ucapan gagal dimuat.';
    } finally {
        loading.value = false;
        loadingMore.value = false;
    }
}

async function submit(): Promise<void> {
    error.value = '';
    notice.value = '';

    if (honeypot.value !== '') {
        return;
    }

    if (linkPattern.test(form.message)) {
        error.value = 'Mohon kirim ucapan tanpa tautan.';
        return;
    }

    if (props.previewMode) {
        wishes.value.unshift({
            id: `preview-${Date.now()}`,
            name: form.name || 'Tamu Undangan',
            message: form.message,
            created_at: new Date().toISOString(),
        });
        form.name = props.guest?.name ?? '';
        form.message = '';
        submitted.value = true;
        notice.value = 'Terima kasih atas doa dan ucapannya.';
        window.setTimeout(() => {
            submitted.value = false;
        }, 2500);
        return;
    }

    if (!props.endpoints) {
        return;
    }

    pending.value = true;

    try {
        const response = await postJson<{ message: string; pending: boolean; wish: InvitationWishItem | null }>(
            props.endpoints.wishes,
            {
                invite_token: props.guest?.invite_token ?? null,
                name: form.name,
                message: form.message,
                website: honeypot.value,
            },
        );

        notice.value = response.message;
        submitted.value = true;

        if (response.wish) {
            wishes.value.unshift(response.wish);
            total.value += 1;
        }

        form.name = props.guest?.name ?? '';
        form.message = '';
        window.setTimeout(() => {
            submitted.value = false;
        }, 3000);
    } catch (exception) {
        error.value = exception instanceof Error ? exception.message : 'Ucapan gagal dikirim.';
    } finally {
        pending.value = false;
    }
}

onMounted(() => {
    void load(1);
});
</script>

<template>
    <section v-if="content.wishes.enabled" id="wishes" class="inv-section inv-reveal">
        <p class="inv-eyebrow">UCAPAN &amp; DOA</p>
        <h2 class="inv-section-title">Kirim ucapan</h2>

        <form class="inv-form" @submit.prevent="submit">
            <label>
                <span>Nama</span>
                <input
                    v-model="form.name"
                    maxlength="60"
                    required
                    placeholder="Nama Anda"
                    :readonly="guest?.personal"
                >
            </label>
            <label>
                <span>Ucapan</span>
                <textarea v-model="form.message" maxlength="300" rows="3" required placeholder="Tulis doa dan ucapan terbaik"></textarea>
            </label>
            <label class="inv-honeypot" aria-hidden="true">
                <span>Website</span>
                <input v-model="honeypot" type="text" tabindex="-1" autocomplete="off">
            </label>
            <p class="inv-hint">Nama dan ucapan Anda akan terlihat oleh tamu lain. Mohon tidak mencantumkan tautan.</p>
            <p v-if="error" class="inv-form-error" role="alert">{{ error }}</p>
            <button class="inv-button" type="submit" :disabled="pending">
                {{ pending ? 'Mengirim…' : 'Kirim ucapan' }}
            </button>
            <p v-if="submitted && notice" class="inv-hint" role="status">{{ notice }}</p>
        </form>

        <div class="inv-wishes-heading">
            <h3>Ucapan tamu</h3>
            <span v-if="total">{{ total }} ucapan</span>
        </div>

        <p v-if="loading" class="inv-hint">Memuat ucapan…</p>

        <div v-if="wishes.length" class="inv-wishes">
            <article v-for="wish in wishes" :key="wish.id" class="inv-wish">
                <strong>{{ wish.name }}</strong>
                <p>{{ wish.message }}</p>
            </article>
        </div>
        <p v-else-if="!loading" class="inv-hint">Jadilah yang pertama mengirim ucapan.</p>

        <button
            v-if="page < lastPage"
            class="inv-button inv-button-outline inv-wishes-more"
            type="button"
            :disabled="loadingMore"
            @click="load(page + 1)"
        >
            {{ loadingMore ? 'Memuat…' : 'Muat lebih banyak' }}
        </button>
    </section>
</template>
