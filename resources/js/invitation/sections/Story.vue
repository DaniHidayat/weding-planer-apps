<script setup lang="ts">
import type { StoryVariant } from '../templates';
import type { InvitationAsset, InvitationContent } from '../types';

defineProps<{
    content: InvitationContent;
    assets: Record<string, InvitationAsset>;
    variant: StoryVariant;
}>();
</script>

<template>
    <section v-if="content.story.length" id="story" class="inv-section inv-reveal">
        <p class="inv-eyebrow">KISAH KAMI</p>
        <div class="inv-story" :class="`inv-story--${variant}`">
            <article v-for="(item, index) in content.story" :key="index" class="inv-story-item">
                <div v-if="item.photo_asset_id && assets[item.photo_asset_id]" class="inv-story-photo">
                    <img
                        :src="assets[item.photo_asset_id].url ?? ''"
                        :alt="item.title || 'Foto cerita'"
                        :style="{
                            objectPosition: `${assets[item.photo_asset_id].focal_x * 100}% ${assets[item.photo_asset_id].focal_y * 100}%`,
                        }"
                        loading="lazy"
                    >
                </div>
                <p v-if="item.date_label" class="inv-story-date">{{ item.date_label }}</p>
                <h2 class="inv-story-title">{{ item.title }}</h2>
                <p v-if="item.text" class="inv-paragraph">{{ item.text }}</p>
            </article>
        </div>
    </section>
</template>
