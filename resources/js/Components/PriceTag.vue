<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(defineProps<{
    amount?: number;
    freeLabel?: string;
}>(), {
    amount: 0,
    freeLabel: 'Gratis selama peluncuran',
});

const formatted = computed(() => new Intl.NumberFormat('id-ID').format(props.amount));
</script>

<template>
    <span class="price-tag" :class="{ 'is-free': amount === 0 }">
        <template v-if="amount === 0">
            <span class="price-tag-mark" aria-hidden="true">✦</span>
            {{ freeLabel }}
        </template>
        <template v-else>
            Rp {{ formatted }}
        </template>
    </span>
</template>
