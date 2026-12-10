<script setup lang="ts">
import { computed, ref } from 'vue';
import { contrastRatio, suggestAccessibleColor } from '../../../../invitation/core/contrast';
import type {
    FontPreset,
    InvitationContent,
    InvitationMusicConfig,
    InvitationMusicPlayback,
    InvitationMusicTrack,
    SectionConfig,
    TemplateInfo,
    ThemeOverrides,
} from '../types';

const props = defineProps<{
    content: InvitationContent;
    template: TemplateInfo;
    theme: ThemeOverrides;
    sections: SectionConfig[];
    fonts: Record<string, FontPreset>;
    music: InvitationMusicConfig;
    musicPreview: InvitationMusicPlayback;
    musicTracks: InvitationMusicTrack[];
    uploadingMusic: boolean;
    musicUploadError: string;
}>();

const emit = defineEmits<{
    reset: [];
    'update:music': [music: InvitationMusicConfig];
    'upload:music': [payload: { file: File; title: string; artist: string }];
}>();

const selectedPalette = computed(() => (
    props.template.palettes.find((palette) => palette.name === props.theme.palette)
    ?? props.template.default_palette
));

const customPrimary = computed(() => props.theme.custom?.primary ?? selectedPalette.value?.primary ?? '#44603f');

const customRatio = computed(() => {
    if (!selectedPalette.value) {
        return 0;
    }

    return contrastRatio(customPrimary.value, selectedPalette.value.bg);
});

const suggestion = computed(() => (
    selectedPalette.value ? suggestAccessibleColor(customPrimary.value, selectedPalette.value.bg) : customPrimary.value
));

const uploadTitle = ref('');
const uploadArtist = ref('');
const legacyYouTubeMusic = computed(() => props.music?.provider === 'youtube');

function clearMusic(): void {
    emit('update:music', null);
}

function chooseTrack(track: InvitationMusicTrack): void {
    emit('update:music', { track_id: track.id });
}

function onMusicFileChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) {
        return;
    }

    emit('upload:music', {
        file,
        title: uploadTitle.value.trim(),
        artist: uploadArtist.value.trim(),
    });
    input.value = '';
}

function setCustomPrimary(value: string): void {
    props.theme.custom = { ...props.theme.custom, primary: value };
}

const sectionLabels: Record<string, string> = {
    cover: 'Sampul',
    opening: 'Pembuka',
    couple: 'Mempelai',
    events: 'Acara',
    countdown: 'Hitung mundur',
    story: 'Cerita',
    gallery: 'Galeri',
    gift: 'Hadiah',
    rsvp: 'RSVP',
    wishes: 'Ucapan',
    closing: 'Penutup',
};

function paletteStyle(bg: string, primary: string): Record<string, string> {
    return { background: `linear-gradient(135deg, ${bg}, ${primary})` };
}
</script>

<template>
    <section class="wizard-block">
        <div class="wizard-block-head">
            <p class="tiny-label">LANGKAH 5</p>
            <h2>Tampilan &amp; pengaturan</h2>
            <p>Kustomisasi dibatasi pada token desain yang aman. Struktur template tetap konsisten.</p>
        </div>

        <fieldset class="wizard-fieldset">
            <legend>Musik undangan (audio saja)</legend>
            <p class="wizard-hint">Musik dicoba mulai saat tamu menekan “Buka Undangan”. Browser dapat membatasi autoplay; tombol musik tetap tersedia di layar undangan.</p>
            <div v-if="musicTracks.length" class="wizard-music-results" aria-label="Katalog musik">
                <button
                    v-for="track in musicTracks"
                    :key="track.id"
                    class="wizard-music-result"
                    type="button"
                    :class="{ 'is-selected': music?.track_id === track.id }"
                    @click="chooseTrack(track)"
                >
                    <span class="wizard-music-result-icon" aria-hidden="true">♫</span>
                    <span>
                        <strong>{{ track.title }}</strong>
                        <small>{{ track.artist }}<template v-if="track.mood"> · {{ track.mood }}</template></small>
                        <small v-if="track.license_note">{{ track.license_note }}</small>
                    </span>
                    <span v-if="music?.track_id === track.id" aria-label="Terpilih">✓</span>
                </button>
            </div>
            <p v-else class="wizard-hint">Katalog belum berisi lagu aktif. Unggah file audio yang Anda punya hak untuk gunakan.</p>
            <div class="form-grid">
                <div class="form-field">
                    <label for="invitation-music-title">Judul lagu (opsional)</label>
                    <input id="invitation-music-title" v-model="uploadTitle" type="text" maxlength="200" placeholder="Otomatis dari nama file">
                </div>
                <div class="form-field">
                    <label for="invitation-music-artist">Penyanyi (opsional)</label>
                    <input id="invitation-music-artist" v-model="uploadArtist" type="text" maxlength="200" placeholder="Nama penyanyi">
                </div>
            </div>
            <div class="wizard-music-upload">
                <label for="invitation-music-file">{{ uploadingMusic ? 'Mengunggah musik…' : 'Unggah file musik' }}</label>
                <input
                    id="invitation-music-file"
                    type="file"
                    accept=".mp3,.m4a,.aac,.ogg,.wav,audio/mpeg,audio/mp4,audio/aac,audio/ogg,audio/wav"
                    :disabled="uploadingMusic"
                    @change="onMusicFileChange"
                >
                <small>MP3, M4A, AAC, OGG, atau WAV · maksimal 20 MB</small>
            </div>
            <p v-if="musicUploadError" class="wizard-music-error" role="alert">{{ musicUploadError }}</p>
            <div v-if="(music || musicPreview) && !legacyYouTubeMusic" class="wizard-music-selected">
                <span>
                    <strong>{{ music?.title || musicPreview?.title || (music?.track_id ? 'Lagu katalog dipilih' : 'Musik diunggah') }}</strong>
                    <small>{{ music?.artist || musicPreview?.artist || 'Audio' }}</small>
                </span>
                <button class="text-button" type="button" @click="clearMusic">Hapus musik</button>
            </div>
            <p v-if="legacyYouTubeMusic" class="wizard-music-error" role="status">
                Pilihan YouTube sebelumnya tidak dapat diputar sebagai audio saja. Pilih file audio atau lagu katalog.
                <button class="text-button" type="button" @click="clearMusic">Hapus pilihan lama</button>
            </p>
        </fieldset>

        <fieldset class="wizard-fieldset">
            <legend>Palet warna</legend>
            <div class="wizard-palette-list">
                <label v-for="palette in template.palettes" :key="palette.name" class="wizard-palette" :class="{ 'is-selected': theme.palette === palette.name }">
                    <input v-model="theme.palette" type="radio" name="palette" :value="palette.name">
                    <span class="wizard-palette-swatch" :style="paletteStyle(palette.bg, palette.primary)" aria-hidden="true"></span>
                    <span class="wizard-palette-name">{{ palette.name }}</span>
                </label>
            </div>
            <div class="wizard-custom-color">
                <label for="custom-primary">Warna utama kustom</label>
                <div class="wizard-custom-color-row">
                    <input
                        id="custom-primary"
                        type="color"
                        :value="customPrimary"
                        @input="setCustomPrimary(($event.target as HTMLInputElement).value)"
                    >
                    <code>{{ customPrimary }}</code>
                    <span class="wizard-contrast" :class="{ 'is-fail': customRatio < 4.5, 'is-pass': customRatio >= 4.5 }">
                        Kontras {{ customRatio.toFixed(1) }}:1
                    </span>
                </div>
                <p v-if="customRatio < 4.5" class="wizard-contrast-warning">
                    Warna ini kurang terbaca pada latar palet. Gunakan
                    <button class="text-button" type="button" @click="setCustomPrimary(suggestion)">{{ suggestion }}</button>
                    agar lolos minimal 4,5:1.
                </p>
                <p v-else class="wizard-hint">Warna lolos penjaga kontras (minimal 4,5:1).</p>
            </div>
        </fieldset>

        <fieldset class="wizard-fieldset">
            <legend>Tipografi &amp; efek</legend>
            <div class="form-grid">
                <div class="form-field">
                    <label for="font-preset">Pasangan font</label>
                    <select id="font-preset" v-model="theme.font_preset">
                        <option v-for="(font, key) in fonts" :key="key" :value="key">{{ font.label }}</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="animation-level">Animasi</label>
                    <select id="animation-level" v-model="theme.animation">
                        <option value="full">Penuh</option>
                        <option value="reduced">Dikurangi</option>
                        <option value="off">Mati</option>
                    </select>
                </div>
                <label class="wizard-check">
                    <input v-model="theme.ornaments" type="checkbox">
                    Tampilkan ornamen template
                </label>
            </div>
        </fieldset>

        <fieldset class="wizard-fieldset">
            <legend>Bagian yang tampil</legend>
            <div class="wizard-section-list">
                <label v-for="section in sections" :key="section.key" class="wizard-check">
                    <input v-model="section.visible" type="checkbox" :disabled="section.locked">
                    {{ sectionLabels[section.key] ?? section.key }}
                    <small v-if="section.locked" class="muted">(terkunci)</small>
                </label>
            </div>
        </fieldset>

        <fieldset class="wizard-fieldset">
            <legend>RSVP &amp; ucapan</legend>
            <div class="form-grid">
                <label class="wizard-check"><input v-model="content.rsvp.enabled" type="checkbox"> Aktifkan RSVP</label>
                <div class="form-field">
                    <label for="rsvp-deadline">Batas RSVP</label>
                    <input id="rsvp-deadline" v-model="content.rsvp.deadline" type="date">
                </div>
                <div class="form-field">
                    <label for="rsvp-pax">Maks. orang (link umum)</label>
                    <input id="rsvp-pax" v-model.number="content.rsvp.max_pax_public" type="number" min="1" max="50">
                </div>
                <label class="wizard-check"><input v-model="content.rsvp.ask_message" type="checkbox"> Minta pesan saat RSVP</label>
                <label class="wizard-check"><input v-model="content.wishes.enabled" type="checkbox"> Aktifkan ucapan</label>
                <div class="form-field">
                    <label for="wishes-moderation">Moderasi ucapan</label>
                    <select id="wishes-moderation" v-model="content.wishes.moderation">
                        <option value="after">Tampilkan langsung</option>
                        <option value="before">Tinjau sebelum tampil</option>
                    </select>
                </div>
            </div>
        </fieldset>

        <button class="button button-quiet button-small" type="button" @click="emit('reset')">Reset ke bawaan template</button>
    </section>
</template>
