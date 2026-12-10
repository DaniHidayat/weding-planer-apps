<script setup lang="ts">
import { computed } from 'vue';
import type { CoupleVariant } from '../templates';
import type { InvitationAsset, InvitationContent, Person } from '../types';

const props = defineProps<{
    content: InvitationContent;
    assets: Record<string, InvitationAsset>;
    variant: CoupleVariant;
}>();

type DisplayPerson = {
    role: string;
    person: Person;
    photo: string | null;
    focal: string;
};

const order = computed<DisplayPerson[]>(() => {
    const { groom, bride } = props.content.couple;
    const build = (role: string, kind: 'groom' | 'bride', person: Person): DisplayPerson => {
        const asset = person.photo_asset_id
            ? props.assets[person.photo_asset_id]
            : Object.values(props.assets).find((candidate) => candidate.kind === kind);

        return {
            role,
            person,
            photo: asset?.url ?? null,
            focal: asset ? `${asset.focal_x * 100}% ${asset.focal_y * 100}%` : '50% 50%',
        };
    };

    return props.content.couple.order === 'groom_first'
        ? [build('Mempelai pria', 'groom', groom), build('Mempelai wanita', 'bride', bride)]
        : [build('Mempelai wanita', 'bride', bride), build('Mempelai pria', 'groom', groom)];
});

function parentLabel(person: Person): string {
    const parts: string[] = [];
    if (person.child_order) {
        parts.push(person.child_order);
    }
    const father = person.father ? `${person.father_deceased ? 'Alm. ' : ''}${person.father}` : '';
    const mother = person.mother ? `${person.mother_deceased ? 'Almh. ' : ''}${person.mother}` : '';
    const parents = [father, mother].filter(Boolean).join(' & ');
    if (parents) {
        parts.push(`dari ${parents}`);
    }

    return parts.join(' ');
}
</script>

<template>
    <section id="couple" class="inv-section inv-reveal">
        <p class="inv-eyebrow">MEMPERKENALKAN</p>
        <div class="inv-couple" :class="`inv-couple--${variant}`">
            <article v-for="entry in order" :key="entry.role" class="inv-person">
                <div class="inv-person-photo" :class="{ 'is-empty': !entry.photo }">
                    <img
                        v-if="entry.photo"
                        :src="entry.photo"
                        :alt="entry.person.full_name || entry.person.nickname"
                        :style="{ objectPosition: entry.focal }"
                        loading="lazy"
                    >
                    <span v-else aria-hidden="true">✦</span>
                </div>
                <h2>{{ entry.person.nickname }}</h2>
                <p class="inv-person-full">{{ entry.person.full_name }}</p>
                <p v-if="content.couple.show_parents && parentLabel(entry.person)" class="inv-person-parents">
                    {{ parentLabel(entry.person) }}
                </p>
            </article>
            <span class="inv-couple-amp" aria-hidden="true">&amp;</span>
        </div>
    </section>
</template>
