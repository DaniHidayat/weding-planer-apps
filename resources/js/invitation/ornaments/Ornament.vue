<script setup lang="ts">
import type { OrnamentType } from '../templates';

defineProps<{
    type: OrnamentType;
}>();
</script>

<template>
    <svg v-if="type === 'sage'" class="inv-ornament" viewBox="0 0 120 40" fill="none" aria-hidden="true">
        <path d="M2 20c18-14 33-14 48 0s30 14 48 0" stroke="currentColor" stroke-width="1" stroke-linecap="round" />
        <path d="M42 20c-4-10-2-16 2-20 5 7 6 14 2 20M64 20c5-8 11-10 17-9-2 8-8 12-17 14" stroke="currentColor" stroke-width="1" stroke-linecap="round" />
        <circle cx="60" cy="20" r="2" fill="currentColor" />
    </svg>
    <svg v-else-if="type === 'arabesque'" class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <path d="M60 3 74 30 60 57 46 30 60 3Z" stroke="currentColor" stroke-width="1" />
        <path d="M30 30c8-14 22-14 30 0 8 14 22 14 30 0M30 30c8 14 22 14 30 0 8-14 22-14 30 0" stroke="currentColor" stroke-width="1" />
        <circle cx="60" cy="30" r="3" fill="currentColor" />
    </svg>
    <svg v-else-if="type === 'kawung'" class="inv-ornament" viewBox="0 0 120 40" fill="none" aria-hidden="true">
        <path d="M60 4c14 0 26 11 26 26S74 36 60 36 34 44 34 30 46 4 60 4Z" stroke="currentColor" stroke-width="1" transform="translate(0 -4)" />
        <path d="M60 20c8 0 14 6 14 14s-6 14-14 14-14-6-14-14 6-14 14-14Z" stroke="currentColor" stroke-width="1" transform="translate(0 -22)" />
        <circle cx="60" cy="18" r="2.5" fill="currentColor" />
    </svg>
    <svg v-else-if="type === 'songket'" class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <path d="M0 22h120M0 38h120" stroke="currentColor" stroke-width="1" />
        <path d="M8 22 20 30 8 38 20 30M28 22 40 30 28 38M48 22 60 30 48 38 60 30M68 22 80 30 68 38M88 22 100 30 88 38 100 30M108 22 120 30" stroke="currentColor" stroke-width="1" />
        <path d="M14 14l6 4-6 4-6-4 6-4ZM54 14l6 4-6 4-6-4 6-4ZM94 14l6 4-6 4-6-4 6-4Z" stroke="currentColor" stroke-width="1" />
        <circle cx="60" cy="30" r="2.5" fill="currentColor" />
    </svg>
    <svg v-else-if="type === 'ulos'" class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <path d="M4 12h112M4 48h112" stroke="currentColor" stroke-width="2" />
        <path d="M4 20l14 8-14 8M18 20l14 8-14 8M32 20l14 8-14 8M46 20l14 8-14 8M60 20l14 8-14 8M74 20l14 8-14 8M88 20l14 8-14 8M102 20l14 8" stroke="currentColor" stroke-width="1" />
        <path d="M4 30h112M4 36h112" stroke="currentColor" stroke-width="1" stroke-dasharray="3 4" />
    </svg>
    <svg v-else-if="type === 'megamendung'" class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <path d="M2 44c10 0 10-10 20-10s10 10 20 10 10-14 20-14 10 12 20 12 12-8 20-8 14 6 16 6" stroke="currentColor" stroke-width="1" stroke-linecap="round" />
        <path d="M2 32c10 0 10-10 20-10s10 10 20 10 10-14 20-14 10 12 20 12 12-8 20-8 14 6 16 6" stroke="currentColor" stroke-width="1" stroke-linecap="round" opacity=".7" />
        <path d="M2 20c10 0 10-8 20-8s10 8 20 8 10-10 20-10 10 9 20 9 12-6 20-6 14 4 16 4" stroke="currentColor" stroke-width="1" stroke-linecap="round" opacity=".45" />
    </svg>
    <svg v-else-if="type === 'frangipani'" class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <g transform="translate(60 28)">
            <path d="M0-4C4-16 16-18 18-8 16-2 8-1 0-4Z" stroke="currentColor" stroke-width="1" />
            <path d="M4-2C14-10 24-4 18 4 12 6 6 3 4-2Z" stroke="currentColor" stroke-width="1" />
            <path d="M2 4C10 12 4 22-4 18-8 12-4 6 2 4Z" stroke="currentColor" stroke-width="1" />
            <path d="M-4 3C-12 10-22 4-18-4-12-6-6-2-4 3Z" stroke="currentColor" stroke-width="1" />
            <path d="M-4-2C-14-10-24-4-18 4-12 6-6 3-4-2Z" stroke="currentColor" stroke-width="1" />
            <circle cx="0" cy="0" r="2.5" fill="currentColor" />
        </g>
        <path d="M28 42c8 0 12-5 16-10M92 42c-8 0-12-5-16-10M24 18c6 2 10 0 14-4" stroke="currentColor" stroke-width="1" stroke-linecap="round" />
    </svg>
    <svg v-else-if="type === 'pucukrebung'" class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <path d="M10 40 20 24 30 40 20 34 10 40ZM30 40 40 24 50 40 40 34 30 40ZM50 40 60 24 70 40 60 34 50 40ZM70 40 80 24 90 40 80 34 70 40ZM90 40 100 24 110 40 100 34 90 40Z" stroke="currentColor" stroke-width="1" />
        <path d="M4 46h112" stroke="currentColor" stroke-width="1" />
        <path d="M12 14c10-6 20-6 30 0M78 14c10-6 20-6 30 0" stroke="currentColor" stroke-width="1" stroke-linecap="round" />
        <circle cx="60" cy="12" r="2" fill="currentColor" />
    </svg>
    <svg v-else-if="type === 'boho'" class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <path d="M18 48c-8-8-6-22 4-26s20 2 18 14c-2 10-14 18-22 12Z" stroke="currentColor" stroke-width="1" />
        <path d="M102 48c8-8 6-22-4-26s-20 2-18 14c2 10 14 18 22 12Z" stroke="currentColor" stroke-width="1" />
        <path d="M52 18c0 0 8-8 14 0M60 12v18M60 30c-6 0-9 5-9 10M60 30c6 0 9 5 9 10" stroke="currentColor" stroke-width="1" stroke-linecap="round" />
        <circle cx="60" cy="12" r="2" fill="currentColor" />
        <path d="M8 20c4-6 10-6 14 0M98 20c4-6 10-6 14 0" stroke="currentColor" stroke-width="1" stroke-linecap="round" opacity=".6" />
    </svg>
    <svg v-else class="inv-ornament" viewBox="0 0 120 60" fill="none" aria-hidden="true">
        <path d="M8 12h104v36H8z" stroke="currentColor" stroke-width="1" />
        <path d="M8 12l10 10M112 12l-10 10M8 48l10-10M112 48l-10-10" stroke="currentColor" stroke-width="1" />
        <path d="M50 30h20" stroke="currentColor" stroke-width="1" />
        <circle cx="60" cy="30" r="2" fill="currentColor" />
        <circle cx="30" cy="22" r="1.5" fill="currentColor" opacity=".7" />
        <circle cx="90" cy="22" r="1.5" fill="currentColor" opacity=".7" />
        <circle cx="30" cy="40" r="1.5" fill="currentColor" opacity=".5" />
        <circle cx="90" cy="40" r="1.5" fill="currentColor" opacity=".5" />
    </svg>
</template>
