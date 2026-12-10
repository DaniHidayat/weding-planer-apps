<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import GuestsTabs from '../../../Components/GuestsTabs.vue';
import StepAppearance from './steps/StepAppearance.vue';
import StepCouple from './steps/StepCouple.vue';
import StepEvents from './steps/StepEvents.vue';
import StepPhotos from './steps/StepPhotos.vue';
import StepStory from './steps/StepStory.vue';
import type {
    FontPreset,
    GreetingPreset,
    InvitationAsset,
    InvitationContent,
    InvitationMusicConfig,
    InvitationMusicPlayback,
    InvitationMusicTrack,
    QuotePreset,
    SectionConfig,
    TemplateInfo,
    ThemeOverrides,
} from './types';

const props = defineProps<{
    step: string;
    steps: Array<{ key: string; label: string; description: string }>;
    invitation: {
        id: string;
        slug: string;
        status: string;
        status_label: string;
        content: InvitationContent;
        theme_overrides: Partial<ThemeOverrides> | null;
        section_config: SectionConfig[] | null;
        music: InvitationMusicConfig;
    };
    musicPreview: InvitationMusicPlayback;
    musicTracks: InvitationMusicTrack[];
    template: TemplateInfo;
    assets: InvitationAsset[];
    limits: {
        max_assets: number;
        max_gallery: number;
        max_file_kb: number;
        widths: number[];
    };
    presets: {
        greetings: GreetingPreset[];
        quotes: QuotePreset[];
        fonts: Record<string, FontPreset>;
    };
    wedding: {
        bride_name: string;
        groom_name: string;
        wedding_date: string | null;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
}>();

const defaultSections: SectionConfig[] = [
    { key: 'cover', visible: true, locked: true },
    { key: 'opening', visible: true },
    { key: 'couple', visible: true },
    { key: 'events', visible: true },
    { key: 'countdown', visible: true },
    { key: 'story', visible: true },
    { key: 'gallery', visible: true },
    { key: 'gift', visible: true },
    { key: 'rsvp', visible: true },
    { key: 'wishes', visible: true },
    { key: 'closing', visible: true, locked: true },
];

const content = reactive<InvitationContent>(JSON.parse(JSON.stringify(props.invitation.content)) as InvitationContent);
const theme = reactive<ThemeOverrides>({
    palette: props.invitation.theme_overrides?.palette ?? props.template.default_palette?.name ?? '',
    custom: props.invitation.theme_overrides?.custom ?? {},
    font_preset: props.invitation.theme_overrides?.font_preset ?? 'template',
    ornaments: props.invitation.theme_overrides?.ornaments ?? true,
    animation: props.invitation.theme_overrides?.animation ?? 'reduced',
});
const sections = ref<SectionConfig[]>(
    JSON.parse(JSON.stringify(props.invitation.section_config ?? defaultSections)) as SectionConfig[],
);
const music = ref<InvitationMusicConfig>(props.invitation.music ?? null);
const musicPreview = ref<InvitationMusicPlayback>(props.musicPreview ?? null);
const assets = ref<InvitationAsset[]>([...props.assets]);
const previewOpen = ref(false);
const previewFrame = ref<HTMLIFrameElement | null>(null);
const overlayFrame = ref<HTMLIFrameElement | null>(null);
const previewKey = ref(0);

const contentSaving = ref(false);
const themeSaving = ref(false);
const musicSaving = ref(false);
const musicUploading = ref(false);
const musicUploadError = ref('');
const hasUnsavedChanges = ref(false);
const savedAt = ref<string | null>(null);
const saveError = ref('');

const uploadForm = useForm<{ file: File | null; kind: string }>({
    file: null,
    kind: 'gallery',
});

let previewUpdateFrame: number | undefined;
let assetPollTimer: number | undefined;
let assetPollInFlight = false;
let changeRevision = 0;
let saveInFlight: Promise<boolean> | null = null;
let savedMusicSnapshot = JSON.stringify(music.value);
let hydrated = false;

const csrfToken = (): string => (
    typeof document === 'undefined'
        ? ''
        : document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? ''
);

const isSaving = computed(() => contentSaving.value || themeSaving.value || musicSaving.value || musicUploading.value);

const activePalette = computed(() => (
    props.template.palettes.find((palette) => palette.name === theme.palette)
    ?? props.template.default_palette
));

const coupleNames = computed(() => {
    const bride = content.couple.bride.nickname || props.wedding.bride_name || 'Mempelai';
    const groom = content.couple.groom.nickname || props.wedding.groom_name || 'Mempelai';

    return `${bride} & ${groom}`;
});

const currentIndex = computed(() => props.steps.findIndex((step) => step.key === props.step));
const previousStep = computed(() => (currentIndex.value > 0 ? props.steps[currentIndex.value - 1] : null));
const nextStep = computed(() => (currentIndex.value >= 0 && currentIndex.value < props.steps.length - 1 ? props.steps[currentIndex.value + 1] : null));

const saveLabel = computed(() => {
    if (saveError.value) {
        return 'Gagal menyimpan';
    }
    if (isSaving.value) {
        return 'Menyimpan…';
    }

    if (hasUnsavedChanges.value) {
        return 'Ada perubahan belum disimpan';
    }

    return savedAt.value ? 'Tersimpan' : 'Data tersimpan';
});

const previewPayload = computed(() => {
    const fontFallback = {
        heading: props.template.fonts.heading ?? 'Cormorant Garamond',
        script: props.template.fonts.script ?? 'Pinyon Script',
        body: props.template.fonts.body ?? 'Jost',
    };

    return {
        content: JSON.parse(JSON.stringify(content)),
        theme: {
            ...theme,
            fonts: props.presets.fonts[theme.font_preset] ?? fontFallback,
        },
        palette: activePalette.value,
        sections: JSON.parse(JSON.stringify(sections.value)),
        music: resolvePreviewMusic(),
        meta: {
            title: coupleNames.value,
            description: '',
            guest_name: 'Tamu Undangan',
        },
    };
});

watch(content, () => {
    if (!hydrated) {
        return;
    }

    hasUnsavedChanges.value = true;
    changeRevision += 1;
    schedulePreviewUpdate();
}, { deep: true });

watch(theme, () => {
    if (!hydrated) {
        return;
    }

    hasUnsavedChanges.value = true;
    changeRevision += 1;
    schedulePreviewUpdate();
}, { deep: true });

watch(sections, () => {
    if (!hydrated) {
        return;
    }

    hasUnsavedChanges.value = true;
    changeRevision += 1;
    schedulePreviewUpdate();
}, { deep: true });

watch(music, () => {
    if (!hydrated) {
        return;
    }

    if (JSON.stringify(music.value) === savedMusicSnapshot) {
        return;
    }

    hasUnsavedChanges.value = true;
    changeRevision += 1;
    schedulePreviewUpdate();
}, { deep: true });

watch(() => props.assets, (value) => {
    assets.value = [...value];
    previewKey.value += 1;
    syncAssetPolling();
}, { deep: true });

onMounted(() => {
    syncAssetPolling();
    window.addEventListener('message', onPreviewReady);
    void nextTick(() => {
        hydrated = true;
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('message', onPreviewReady);
    if (previewUpdateFrame !== undefined) {
        window.cancelAnimationFrame(previewUpdateFrame);
    }
    window.clearInterval(assetPollTimer);
});

function syncAssetPolling(): void {
    const hasPendingAssets = props.assets.some((asset) => asset.processing);

    if (!hasPendingAssets) {
        window.clearInterval(assetPollTimer);
        assetPollTimer = undefined;

        return;
    }

    if (assetPollTimer !== undefined) {
        return;
    }

    assetPollTimer = window.setInterval(() => {
        if (assetPollInFlight || !props.assets.some((asset) => asset.processing)) {
            return;
        }

        assetPollInFlight = true;
        router.reload({
            only: ['assets'],
            onFinish: () => {
                assetPollInFlight = false;
            },
        });
    }, 2500);
}

function schedulePreviewUpdate(): void {
    if (previewUpdateFrame !== undefined) {
        return;
    }

    previewUpdateFrame = window.requestAnimationFrame(() => {
        previewUpdateFrame = undefined;
        sendPreviewUpdate();
    });
}

function sendPreviewUpdate(): void {
    const payload = createPreviewMessage();
    [previewFrame.value, overlayFrame.value].forEach((frame) => {
        frame?.contentWindow?.postMessage(payload, window.location.origin);
    });
}

function onPreviewReady(event: MessageEvent): void {
    const message = event.data as { type?: string } | null;
    if (event.origin !== window.location.origin || message?.type !== 'invitation:preview-ready') {
        return;
    }

    const frame = [previewFrame.value, overlayFrame.value]
        .find((candidate) => candidate?.contentWindow === event.source);

    frame?.contentWindow?.postMessage(createPreviewMessage(), event.origin);
}

function createPreviewMessage(): { type: string; data: typeof previewPayload.value } {
    const data = JSON.parse(JSON.stringify(previewPayload.value)) as typeof previewPayload.value;

    return { type: 'invitation:update', data };
}

async function saveContent(): Promise<boolean> {
    contentSaving.value = true;

    try {
        const { data } = await axios.patch('/guests/invitation/content', {
            content,
        }, {
            headers: { 'X-CSRF-TOKEN': csrfToken() },
        });
        savedAt.value = data.saved_at ?? new Date().toISOString();
        return true;
    } catch (error) {
        saveError.value = 'Konten gagal disimpan. Coba lagi.';
        void error;

        return false;
    } finally {
        contentSaving.value = false;
    }
}

async function saveTheme(): Promise<boolean> {
    themeSaving.value = true;

    try {
        const { data } = await axios.patch('/guests/invitation/theme', {
            theme_overrides: theme,
            section_config: sections.value,
        }, {
            headers: { 'X-CSRF-TOKEN': csrfToken() },
        });
        savedAt.value = data.saved_at ?? new Date().toISOString();
        return true;
    } catch (error) {
        saveError.value = 'Tampilan gagal disimpan. Coba lagi.';
        void error;

        return false;
    } finally {
        themeSaving.value = false;
    }
}

async function saveMusic(): Promise<boolean> {
    const submittedMusic = JSON.parse(JSON.stringify(music.value)) as InvitationMusicConfig;
    const submittedSnapshot = JSON.stringify(submittedMusic);

    if (submittedSnapshot === savedMusicSnapshot) {
        return true;
    }

    musicSaving.value = true;

    try {
        const { data } = await axios.patch('/guests/invitation/music', {
            music: submittedMusic,
        }, {
            headers: { 'X-CSRF-TOKEN': csrfToken() },
        });
        musicPreview.value = data.music ?? null;
        savedMusicSnapshot = submittedSnapshot;
        savedAt.value = data.saved_at ?? new Date().toISOString();
        return true;
    } catch (error) {
        const responseMessage = axios.isAxiosError(error)
            ? error.response?.data?.errors?.['music.file_path']?.[0] ?? error.response?.data?.message
            : null;
        saveError.value = typeof responseMessage === 'string'
            ? responseMessage
            : 'Musik gagal disimpan. Coba lagi.';
        void error;

        return false;
    } finally {
        musicSaving.value = false;
    }
}

function flushSaves(): Promise<boolean> {
    if (saveInFlight) {
        return saveInFlight;
    }

    saveError.value = '';
    saveInFlight = saveUntilCurrent().finally(() => {
        saveInFlight = null;
    });

    return saveInFlight;
}

async function saveUntilCurrent(): Promise<boolean> {
    while (true) {
        const revision = changeRevision;
        const [contentSaved, themeSaved, musicSaved] = await Promise.all([saveContent(), saveTheme(), saveMusic()]);

        if (!contentSaved || !themeSaved || !musicSaved) {
            return false;
        }

        if (revision === changeRevision) {
            hasUnsavedChanges.value = false;

            return true;
        }
    }
}

function resolvePreviewMusic(): InvitationMusicPlayback {
    const selection = music.value;
    if (selection?.track_id) {
        return props.musicTracks.find((track) => track.id === selection.track_id)?.playback
            ?? musicPreview.value;
    }

    return selection?.provider === 'audio' ? musicPreview.value : null;
}

function updateMusicSelection(selection: InvitationMusicConfig): void {
    music.value = selection;
    musicPreview.value = selection?.track_id
        ? props.musicTracks.find((track) => track.id === selection.track_id)?.playback ?? null
        : selection?.provider === 'audio' ? musicPreview.value : null;
}

async function uploadMusic(payload: { file: File; title: string; artist: string }): Promise<void> {
    musicUploading.value = true;
    musicUploadError.value = '';
    const formData = new FormData();
    formData.append('file', payload.file);
    formData.append('title', payload.title);
    formData.append('artist', payload.artist);

    try {
        const { data } = await axios.post('/guests/invitation/music', formData, {
            headers: { 'X-CSRF-TOKEN': csrfToken() },
        });
        const selectedMusic = data.music_config as InvitationMusicConfig;
        savedMusicSnapshot = JSON.stringify(selectedMusic);
        music.value = selectedMusic;
        musicPreview.value = data.music ?? null;
        savedAt.value = data.saved_at ?? new Date().toISOString();
        schedulePreviewUpdate();
    } catch (error) {
        const responseMessage = axios.isAxiosError(error)
            ? error.response?.data?.errors?.file?.[0] ?? error.response?.data?.message
            : null;
        musicUploadError.value = typeof responseMessage === 'string'
            ? responseMessage
            : 'Musik gagal diunggah. Coba lagi.';
    } finally {
        musicUploading.value = false;
    }
}

function goToStep(key: string): void {
    void flushSaves().then((saved) => {
        if (saved) {
            router.get(`/guests/invitation/edit/${key}`, {}, {
                preserveScroll: true,
                preserveState: true,
            });
        }
    });
}

function finish(): void {
    void flushSaves().then((saved) => {
        if (saved) {
            router.get('/guests/invitation');
        }
    });
}

function saveCurrentStep(): void {
    void flushSaves();
}

function upload(payload: { file: File; kind: string }): void {
    uploadForm.file = payload.file;
    uploadForm.kind = payload.kind;
    uploadForm.post('/guests/invitation/assets', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => uploadForm.reset('file'),
    });
}

async function updateAsset(payload: { asset: InvitationAsset; focal_x?: number; focal_y?: number; alt_text?: string }): Promise<void> {
    const index = assets.value.findIndex((asset) => asset.id === payload.asset.id);
    if (index === -1) {
        return;
    }

    if (payload.focal_x !== undefined) {
        assets.value[index] = { ...assets.value[index], focal_x: payload.focal_x };
    }
    if (payload.focal_y !== undefined) {
        assets.value[index] = { ...assets.value[index], focal_y: payload.focal_y };
    }
    if (payload.alt_text !== undefined) {
        assets.value[index] = { ...assets.value[index], alt_text: payload.alt_text };
    }

    const body: Record<string, number | string> = {};
    if (payload.focal_x !== undefined) body.focal_x = payload.focal_x;
    if (payload.focal_y !== undefined) body.focal_y = payload.focal_y;
    if (payload.alt_text !== undefined) body.alt_text = payload.alt_text;

    try {
        const { data } = await axios.patch(`/guests/invitation/assets/${payload.asset.id}`, body, {
            headers: { 'X-CSRF-TOKEN': csrfToken() },
        });
        assets.value[index] = data.asset as InvitationAsset;
    } catch (error) {
        saveError.value = 'Foto gagal diperbarui.';
        void error;
    }
}

async function removeAsset(asset: InvitationAsset): Promise<void> {
    if (!window.confirm('Hapus foto ini dari undangan?')) {
        return;
    }

    try {
        await axios.delete(`/guests/invitation/assets/${asset.id}`, {
            headers: { 'X-CSRF-TOKEN': csrfToken() },
        });
        assets.value = assets.value.filter((item) => item.id !== asset.id);
    } catch (error) {
        saveError.value = 'Foto gagal dihapus.';
        void error;
    }
}

function resetAppearance(): void {
    theme.palette = props.template.default_palette?.name ?? '';
    theme.custom = {};
    theme.font_preset = 'template';
    theme.ornaments = true;
    theme.animation = 'reduced';
    sections.value = JSON.parse(JSON.stringify(defaultSections)) as SectionConfig[];
}
</script>

<template>
    <Head title="Edit undangan - Bismillah Nikah" />

    <AppLayout active-page="guests" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">UNDANGAN DIGITAL</div>
                <h1>Edit undangan</h1>
                <p class="page-subtitle">{{ template.name }} · /u/{{ invitation.slug }}</p>
            </div>
            <div class="heading-actions">
                <span class="wizard-save-state" :class="{ 'has-error': saveError }" role="status" aria-live="polite">{{ saveLabel }}</span>
                <a class="button button-quiet" href="/guests/invitation/preview" target="_blank" rel="noopener noreferrer">Pratinjau</a>
                <button class="button button-quiet" type="button" :disabled="isSaving" @click="finish">Selesai</button>
            </div>
        </div>

        <GuestsTabs active="invitation" :invitation-status="invitation.status" />

        <nav class="wizard-stepper" aria-label="Langkah pengisian undangan">
            <button
                v-for="(item, index) in steps"
                :key="item.key"
                class="wizard-stepper-item"
                :class="{ 'is-active': item.key === step, 'is-done': index < currentIndex }"
                type="button"
                :disabled="isSaving"
                @click="goToStep(item.key)"
            >
                <span class="wizard-stepper-number">{{ index + 1 }}</span>
                <span class="wizard-stepper-copy"><strong>{{ item.label }}</strong><small>{{ item.description }}</small></span>
            </button>
        </nav>

        <div class="invitation-wizard">
            <div class="invitation-wizard-form card" @input="schedulePreviewUpdate" @change="schedulePreviewUpdate">
                <StepCouple v-if="step === 'couple'" :content="content" :greetings="presets.greetings" />
                <StepEvents v-else-if="step === 'events'" :content="content" />
                <StepPhotos
                    v-else-if="step === 'photos'"
                    :assets="assets"
                    :limits="limits"
                    :uploading="uploadForm.processing"
                    :progress="uploadForm.progress?.percentage ?? null"
                    @upload="upload"
                    @update="updateAsset"
                    @remove="removeAsset"
                />
                <StepStory v-else-if="step === 'story'" :content="content" :sections="sections" />
                <StepAppearance
                    v-else-if="step === 'appearance'"
                    :content="content"
                    :template="template"
                    :theme="theme"
                    :sections="sections"
                    :fonts="presets.fonts"
                    :music="music"
                    :music-preview="musicPreview"
                    :music-tracks="musicTracks"
                    :uploading-music="musicUploading"
                    :music-upload-error="musicUploadError"
                    @update:music="updateMusicSelection"
                    @upload:music="uploadMusic"
                    @reset="resetAppearance"
                />

                <div class="wizard-footer">
                    <button v-if="previousStep" class="button button-quiet" type="button" :disabled="isSaving" @click="goToStep(previousStep.key)">
                        ← {{ previousStep.label }}
                    </button>
                    <span v-else />
                    <button class="button button-quiet" type="button" :disabled="isSaving" @click="saveCurrentStep">
                        {{ isSaving ? 'Menyimpan…' : 'Simpan' }}
                    </button>
                    <button v-if="nextStep" class="button button-primary" type="button" :disabled="isSaving" @click="goToStep(nextStep.key)">
                        {{ nextStep.label }} →
                    </button>
                    <button v-else class="button button-primary" type="button" :disabled="isSaving" @click="finish">Selesai</button>
                </div>
            </div>

            <aside class="invitation-wizard-preview">
                <div class="wizard-preview-sticky">
                    <p class="tiny-label">PRATINJAU LANGSUNG</p>
                    <iframe
                        ref="previewFrame"
                        :key="previewKey"
                        class="wizard-preview-frame"
                        src="/guests/invitation/preview"
                        title="Pratinjau undangan"
                        @load="sendPreviewUpdate"
                    ></iframe>
                    <p class="wizard-hint">Perubahan tampil langsung. Tekan Simpan untuk menyimpan, atau Selanjutnya untuk menyimpan dan lanjut.</p>
                </div>
            </aside>
        </div>

        <button class="wizard-preview-toggle button button-primary" type="button" @click="previewOpen = true">
            Lihat preview
        </button>

        <div v-if="previewOpen" class="wizard-preview-overlay" role="dialog" aria-modal="true" aria-label="Pratinjau undangan">
            <button class="wizard-preview-close icon-button" type="button" aria-label="Tutup pratinjau" @click="previewOpen = false">×</button>
            <iframe
                ref="overlayFrame"
                class="wizard-preview-frame is-large"
                src="/guests/invitation/preview"
                title="Pratinjau undangan layar penuh"
                @load="sendPreviewUpdate"
            ></iframe>
        </div>
    </AppLayout>
</template>
