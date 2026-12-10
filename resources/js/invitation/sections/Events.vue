<script setup lang="ts">
import { timezoneLabel } from '../core/time';
import type { EventsVariant } from '../templates';
import type { InvitationContent, InvitationEvent } from '../types';

const props = defineProps<{
    content: InvitationContent;
    variant: EventsVariant;
    calendarBase?: string | null;
}>();

function dateLabel(event: InvitationEvent): string {
    if (!event.date) {
        return '';
    }

    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${event.date}T00:00:00`));
}

function timeLabel(event: InvitationEvent): string {
    const zone = timezoneLabel(event.timezone ?? '');
    if (event.start_time && event.end_time) {
        return `${event.start_time.replace(':', '.')} – ${event.end_time.replace(':', '.')} ${zone}`;
    }
    if (event.start_time) {
        return `${event.start_time.replace(':', '.')} ${zone}`;
    }

    return zone;
}
</script>

<template>
    <section id="events" class="inv-section inv-reveal">
        <p class="inv-eyebrow">RANGKAIAN ACARA</p>
        <h2 class="inv-section-title">Insya Allah akan diselenggarakan</h2>
        <div class="inv-events" :class="`inv-events--${variant}`">
            <article v-for="event in content.events" :key="event.key" class="inv-event-card">
                <p class="inv-event-title">{{ event.title }}</p>
                <p class="inv-event-date">{{ dateLabel(event) }}</p>
                <p v-if="timeLabel(event)" class="inv-event-time">{{ timeLabel(event) }}</p>
                <div class="inv-event-place">
                    <strong v-if="event.venue">{{ event.venue }}</strong>
                    <span v-if="event.address">{{ event.address }}</span>
                </div>
                <p v-if="event.note" class="inv-event-note">{{ event.note }}</p>
                <div v-if="event.map_url || (calendarBase && event.date)" class="inv-event-actions">
                    <a
                        v-if="event.map_url"
                        class="inv-button inv-button-outline"
                        :href="event.map_url"
                        target="_blank"
                        rel="noopener noreferrer"
                    >Buka Peta</a>
                    <a
                        v-if="calendarBase && event.date"
                        class="inv-button inv-button-outline"
                        :href="`${calendarBase}/${encodeURIComponent(event.key)}.ics`"
                    >Simpan ke kalender</a>
                </div>
            </article>
        </div>
    </section>
</template>
