<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    active: 'guests' | 'invitation';
    invitationStatus?: string | null;
}>();

const badge = computed(() => {
    switch (props.invitationStatus) {
        case 'draft':
            return 'Draf';
        case 'published':
            return 'Terbit';
        case 'unpublished':
            return 'Nonaktif';
        case 'suspended':
            return 'Ditahan';
        default:
            return null;
    }
});
</script>

<template>
    <nav class="guests-tabs" aria-label="Navigasi daftar tamu dan undangan digital">
        <Link
            href="/guests"
            class="guests-tab"
            :class="{ 'is-active': active === 'guests' }"
            :aria-current="active === 'guests' ? 'page' : undefined"
        >
            <span class="guests-tab-icon" aria-hidden="true">♙</span>
            <span>Daftar Tamu</span>
        </Link>
        <Link
            href="/guests/invitation"
            class="guests-tab"
            :class="{ 'is-active': active === 'invitation' }"
            :aria-current="active === 'invitation' ? 'page' : undefined"
        >
            <span class="guests-tab-icon" aria-hidden="true">✉</span>
            <span>Undangan Digital</span>
            <span
                v-if="badge"
                class="guests-tab-badge"
                :class="`is-${invitationStatus}`"
            >{{ badge }}</span>
        </Link>
    </nav>
</template>
