<script lang="ts">
export type WalkthroughPlacement = 'auto' | 'top' | 'bottom' | 'left' | 'right';

export type WalkthroughStep = {
    target?: string | null;
    title: string;
    body: string;
    placement?: WalkthroughPlacement;
};
</script>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

const props = withDefaults(defineProps<{
    steps: WalkthroughStep[];
    storageKey?: string;
    autoStart?: boolean;
}>(), {
    storageKey: 'bismillah-product-walkthrough',
    autoStart: true,
});

const isOpen = ref(false);
const index = ref(0);
const targetRect = ref<DOMRect | null>(null);
const spotlightStyle = ref<Record<string, string>>({ display: 'none' });
const tooltipStyle = ref<Record<string, string>>({});
const tooltipRef = ref<HTMLElement | null>(null);
const primaryButtonRef = ref<HTMLButtonElement | null>(null);

let previousActive: HTMLElement | null = null;
let autoStartTimer: number | undefined;
let scrollTimer: number | undefined;

const currentStep = computed(() => props.steps[index.value]);
const isLast = computed(() => index.value === props.steps.length - 1);
const progressLabel = computed(() => `${index.value + 1} / ${props.steps.length}`);
const isCentered = computed(() => !targetRect.value);

function completedKey(): string {
    return `${props.storageKey}:completed`;
}

function getTargetElement(): HTMLElement | null {
    const selector = currentStep.value?.target;

    return selector ? (document.querySelector(selector) as HTMLElement | null) : null;
}

function updateSpotlight(): void {
    const element = getTargetElement();

    if (!element) {
        targetRect.value = null;
        spotlightStyle.value = { display: 'none' };
        return;
    }

    const rect = element.getBoundingClientRect();
    targetRect.value = rect;
    spotlightStyle.value = {
        display: 'block',
        top: `${rect.top - 8}px`,
        left: `${rect.left - 8}px`,
        width: `${rect.width + 16}px`,
        height: `${rect.height + 16}px`,
    };
}

function positionTooltip(): void {
    const tooltip = tooltipRef.value;
    if (!tooltip) {
        return;
    }

    const gap = 14;
    const viewportPadding = 12;
    const width = Math.min(340, window.innerWidth - viewportPadding * 2);
    tooltip.style.width = `${width}px`;
    const height = tooltip.offsetHeight || 190;
    const rect = targetRect.value;

    let top = 0;
    let left = 0;

    if (!rect) {
        top = Math.max(viewportPadding, (window.innerHeight - height) / 2);
        left = Math.max(viewportPadding, (window.innerWidth - width) / 2);
    } else {
        let placement = currentStep.value?.placement ?? 'auto';

        if (placement === 'auto') {
            placement = rect.bottom + gap + height <= window.innerHeight ? 'bottom' : 'top';
        }

        if (rect.height > window.innerHeight * 0.55) {
            top = Math.max(viewportPadding, Math.min(rect.top + 16, window.innerHeight - height - viewportPadding));
            left = rect.left + rect.width / 2 - width / 2;
        } else if (placement === 'bottom') {
            top = rect.bottom + gap;
            left = rect.left + rect.width / 2 - width / 2;
        } else if (placement === 'top') {
            top = rect.top - height - gap;
            left = rect.left + rect.width / 2 - width / 2;
        } else if (placement === 'right') {
            top = rect.top + rect.height / 2 - height / 2;
            left = rect.right + gap;
        } else {
            top = rect.top + rect.height / 2 - height / 2;
            left = rect.left - width - gap;
        }

        left = Math.min(Math.max(viewportPadding, left), window.innerWidth - width - viewportPadding);
        top = Math.min(Math.max(viewportPadding, top), window.innerHeight - height - viewportPadding);
    }

    tooltipStyle.value = {
        top: `${Math.round(top)}px`,
        left: `${Math.round(left)}px`,
        width: `${Math.round(width)}px`,
    };
}

function updatePosition(): void {
    updateSpotlight();
    void nextTick(positionTooltip);
}

function revealCurrentStep(): void {
    const element = getTargetElement();

    if (element) {
        const rect = element.getBoundingClientRect();
        if (rect.top < 90 || rect.bottom > window.innerHeight - 80) {
            element.scrollIntoView({ behavior: 'smooth', block: 'center' });
            window.clearTimeout(scrollTimer);
            scrollTimer = window.setTimeout(updatePosition, 380);
        }
    }

    updatePosition();
    void nextTick(() => primaryButtonRef.value?.focus({ preventScroll: true }));
}

function addListeners(): void {
    window.addEventListener('resize', updatePosition);
    window.addEventListener('scroll', updatePosition, true);
    window.addEventListener('keydown', onKeydown);
}

function removeListeners(): void {
    window.removeEventListener('resize', updatePosition);
    window.removeEventListener('scroll', updatePosition, true);
    window.removeEventListener('keydown', onKeydown);
}

function onKeydown(event: KeyboardEvent): void {
    if (!isOpen.value) {
        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        finish(false);
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        next();
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        previous();
    }
}

function start(): void {
    if (!props.steps.length || isOpen.value) {
        return;
    }

    window.clearTimeout(autoStartTimer);
    previousActive = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    index.value = 0;
    isOpen.value = true;
    document.body.classList.add('walkthrough-active');
    addListeners();
    void nextTick(revealCurrentStep);
}

function finish(completed: boolean): void {
    if (completed) {
        try {
            window.localStorage.setItem(completedKey(), '1');
        } catch {
            // Storage can be unavailable (private mode); the tour still works.
        }
    }

    window.clearTimeout(scrollTimer);
    isOpen.value = false;
    targetRect.value = null;
    document.body.classList.remove('walkthrough-active');
    removeListeners();
    previousActive?.focus({ preventScroll: true });
}

function next(): void {
    if (isLast.value) {
        finish(true);
        return;
    }

    index.value += 1;
    void nextTick(revealCurrentStep);
}

function previous(): void {
    if (index.value === 0) {
        return;
    }

    index.value -= 1;
    void nextTick(revealCurrentStep);
}

function skip(): void {
    finish(true);
}

function resetProgress(): void {
    try {
        window.localStorage.removeItem(completedKey());
    } catch {
        // Ignore unavailable storage.
    }
}

onMounted(() => {
    if (!props.autoStart || !props.steps.length) {
        return;
    }

    let seen = false;
    try {
        seen = window.localStorage.getItem(completedKey()) === '1';
    } catch {
        seen = false;
    }

    if (!seen) {
        autoStartTimer = window.setTimeout(start, 700);
    }
});

onBeforeUnmount(() => {
    window.clearTimeout(autoStartTimer);
    window.clearTimeout(scrollTimer);
    removeListeners();
    document.body.classList.remove('walkthrough-active');
});

defineExpose({ start, resetProgress });
</script>

<template>
    <Teleport to="body">
        <div
            v-if="isOpen && currentStep"
            class="walkthrough-layer"
            :class="{ 'is-centered': isCentered }"
            role="dialog"
            aria-modal="true"
            aria-labelledby="walkthrough-title"
        >
            <div class="walkthrough-spotlight" :style="spotlightStyle" aria-hidden="true"></div>

            <div ref="tooltipRef" class="walkthrough-card" :style="tooltipStyle">
                <div class="walkthrough-head">
                    <span class="walkthrough-eyebrow">
                        <span class="walkthrough-orb" aria-hidden="true">✦</span>
                        PANDUAN PRODUK
                    </span>
                    <span class="walkthrough-count">{{ progressLabel }}</span>
                </div>

                <h2 id="walkthrough-title" class="walkthrough-title">{{ currentStep.title }}</h2>
                <p class="walkthrough-body">{{ currentStep.body }}</p>

                <div class="walkthrough-dots" aria-hidden="true">
                    <span
                        v-for="(step, stepIndex) in steps"
                        :key="`${step.title}-${stepIndex}`"
                        class="walkthrough-dot"
                        :class="{ 'is-active': stepIndex === index, 'is-done': stepIndex < index }"
                    ></span>
                </div>

                <div class="walkthrough-actions">
                    <button class="walkthrough-skip" type="button" @click="skip">Lewati</button>
                    <div class="walkthrough-nav">
                        <button v-if="index > 0" class="button button-quiet button-small" type="button" @click="previous">
                            Kembali
                        </button>
                        <button ref="primaryButtonRef" class="button button-primary button-small" type="button" @click="next">
                            {{ isLast ? 'Selesai' : 'Berikutnya' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
