<script setup lang="ts">
import type { InvitationContent } from '../types';

const props = defineProps<{
    content: InvitationContent;
}>();

const timezones = [
    { value: 'Asia/Jakarta', label: 'WIB' },
    { value: 'Asia/Makassar', label: 'WITA' },
    { value: 'Asia/Jayapura', label: 'WIT' },
];

function addEvent(): void {
    props.content.events.push({
        key: 'acara-'.concat(String(props.content.events.length + 1)),
        title: '',
        date: '',
        start_time: '',
        end_time: '',
        timezone: 'Asia/Jakarta',
        venue: '',
        address: '',
        map_url: '',
        note: '',
        show_countdown: true,
    });
}

function removeEvent(index: number): void {
    props.content.events.splice(index, 1);
}
</script>

<template>
    <section class="wizard-block">
        <div class="wizard-block-head">
            <p class="tiny-label">LANGKAH 2</p>
            <h2>Acara &amp; lokasi</h2>
            <p>Tambahkan akad, resepsi, atau acara adat. Tanggal dan jam akan tampil di undangan.</p>
        </div>

        <div class="wizard-event-list">
            <article v-for="(event, index) in content.events" :key="event.key" class="wizard-event">
                <div class="wizard-event-head">
                    <strong>Acara {{ index + 1 }}</strong>
                    <button class="text-button" type="button" @click="removeEvent(index)">Hapus</button>
                </div>
                <div class="form-grid">
                    <div class="form-field">
                        <label :for="`event-title-${index}`">Nama acara</label>
                        <input :id="`event-title-${index}`" v-model="event.title" maxlength="100" placeholder="Akad Nikah">
                    </div>
                    <div class="form-field">
                        <label :for="`event-date-${index}`">Tanggal</label>
                        <input :id="`event-date-${index}`" v-model="event.date" type="date">
                    </div>
                    <div class="form-field">
                        <label :for="`event-start-${index}`">Jam mulai</label>
                        <input :id="`event-start-${index}`" v-model="event.start_time" type="time">
                    </div>
                    <div class="form-field">
                        <label :for="`event-end-${index}`">Jam selesai</label>
                        <input :id="`event-end-${index}`" v-model="event.end_time" type="time">
                    </div>
                    <div class="form-field">
                        <label :for="`event-tz-${index}`">Zona waktu</label>
                        <select :id="`event-tz-${index}`" v-model="event.timezone">
                            <option v-for="timezone in timezones" :key="timezone.value" :value="timezone.value">{{ timezone.label }}</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label :for="`event-venue-${index}`">Nama tempat</label>
                        <input :id="`event-venue-${index}`" v-model="event.venue" maxlength="120">
                    </div>
                    <div class="form-field full">
                        <label :for="`event-address-${index}`">Alamat</label>
                        <input :id="`event-address-${index}`" v-model="event.address" maxlength="300">
                    </div>
                    <div class="form-field full">
                        <label :for="`event-map-${index}`">Tautan Google Maps (https)</label>
                        <input :id="`event-map-${index}`" v-model="event.map_url" maxlength="2048" placeholder="https://maps.google.com/...">
                    </div>
                    <div class="form-field full">
                        <label :for="`event-note-${index}`">Catatan (dress code, parkir)</label>
                        <input :id="`event-note-${index}`" v-model="event.note" maxlength="200">
                    </div>
                    <label class="wizard-check">
                        <input v-model="event.show_countdown" type="checkbox">
                        Tampilkan hitung mundur
                    </label>
                </div>
            </article>

            <div v-if="content.events.length === 0" class="wizard-empty">
                Belum ada acara. Tambahkan acara pertama agar undangan punya tanggal.
            </div>
        </div>

        <button class="button button-quiet button-small" type="button" :disabled="content.events.length >= 8" @click="addEvent">
            ＋ Tambah acara
        </button>
    </section>
</template>
