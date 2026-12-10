<script setup lang="ts">
import { computed } from 'vue';
import type { InvitationContent } from '../types';

const props = defineProps<{
    content: InvitationContent;
}>();

const signature = computed(() => props.content.closing.signature
    || `${props.content.couple.bride.nickname} & ${props.content.couple.groom.nickname}`);
</script>

<template>
    <section id="closing" class="inv-section inv-reveal inv-closing">
        <p v-if="content.closing.text" class="inv-paragraph">{{ content.closing.text }}</p>
        <p class="inv-closing-signature">{{ signature }}</p>
        <a
            v-if="content.livestream_url"
            class="inv-button inv-button-outline"
            :href="content.livestream_url"
            target="_blank"
            rel="noopener noreferrer"
        >Tonton live streaming</a>
    </section>
</template>
