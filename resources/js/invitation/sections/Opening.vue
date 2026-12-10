<script setup lang="ts">
import type { InvitationContent } from '../types';

defineProps<{
    content: InvitationContent;
}>();
</script>

<template>
    <section id="opening" class="inv-section inv-reveal">
        <p v-if="content.opening.greeting" class="inv-greeting">{{ content.opening.greeting }}</p>
        <p v-if="content.opening.text" class="inv-paragraph">{{ content.opening.text }}</p>
        <blockquote v-if="content.opening.quote.text" class="inv-quote">
            <p>“{{ content.opening.quote.text }}”</p>
            <cite v-if="content.opening.quote.source">{{ content.opening.quote.source }}</cite>
        </blockquote>
    </section>
</template>
