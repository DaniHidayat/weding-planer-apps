<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { zonedDate } from '../core/time';
import type { InvitationContent } from '../types';

const props = defineProps<{
    content: InvitationContent;
}>();

const now = ref(Date.now());
let timer: number | undefined;

const target = computed<Date | null>(() => {
    const event = props.content.events.find((item) => item.show_countdown && item.date)
        ?? props.content.events.find((item) => item.date);

    if (!event) {
        return null;
    }

    const time = event.start_time ? `${event.start_time}:00` : '00:00:00';

    return zonedDate(event.date, time, event.timezone || 'Asia/Jakarta');
});

const remaining = computed(() => {
    if (!target.value) {
        return null;
    }

    const difference = target.value.getTime() - now.value;
    if (difference <= 0) {
        return { done: true, days: 0, hours: 0, minutes: 0, seconds: 0 };
    }

    return {
        done: false,
        days: Math.floor(difference / 86400000),
        hours: Math.floor((difference % 86400000) / 3600000),
        minutes: Math.floor((difference % 3600000) / 60000),
        seconds: Math.floor((difference % 60000) / 1000),
    };
});

onMounted(() => {
    timer = window.setInterval(() => {
        now.value = Date.now();
    }, 1000);
});

onBeforeUnmount(() => {
    window.clearInterval(timer);
});
</script>

<template>
    <section v-if="remaining" id="countdown" class="inv-section inv-reveal inv-countdown">
        <p class="inv-eyebrow">MENGHITUNG HARI</p>
        <p v-if="remaining.done" class="inv-countdown-done">Alhamdulillah, terima kasih atas doa dan kehadirannya.</p>
        <div v-else class="inv-countdown-grid">
            <div><strong>{{ remaining.days }}</strong><span>Hari</span></div>
            <div><strong>{{ remaining.hours }}</strong><span>Jam</span></div>
            <div><strong>{{ remaining.minutes }}</strong><span>Menit</span></div>
            <div><strong>{{ remaining.seconds }}</strong><span>Detik</span></div>
        </div>
    </section>
</template>
