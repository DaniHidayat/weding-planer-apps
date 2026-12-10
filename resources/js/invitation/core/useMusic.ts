import { onBeforeUnmount, onMounted, ref, type Ref } from 'vue';

export function useMusic(src?: string | null): {
    available: boolean;
    playing: Ref<boolean>;
    play: () => Promise<void>;
    toggle: () => Promise<void>;
    stop: () => void;
} {
    const playing = ref(false);
    let audio: HTMLAudioElement | null = null;

    function element(): HTMLAudioElement | null {
        if (!src) {
            return null;
        }

        if (!audio) {
            audio = new Audio(src);
            audio.loop = true;
            audio.volume = 0.6;
            audio.addEventListener('ended', () => {
                playing.value = false;
            });
        }

        return audio;
    }

    async function play(): Promise<void> {
        const player = element();
        if (!player) {
            return;
        }

        try {
            await player.play();
            playing.value = true;
        } catch {
            playing.value = false;
        }
    }

    async function toggle(): Promise<void> {
        const player = element();
        if (!player) {
            return;
        }

        if (playing.value) {
            player.pause();
            playing.value = false;
            return;
        }

        await play();
    }

    function stop(): void {
        audio?.pause();
        playing.value = false;
    }

    function onVisibilityChange(): void {
        if (document.hidden && playing.value) {
            stop();
        }
    }

    onMounted(() => document.addEventListener('visibilitychange', onVisibilityChange));
    onBeforeUnmount(() => {
        document.removeEventListener('visibilitychange', onVisibilityChange);
        stop();
    });

    return {
        available: Boolean(src),
        playing,
        play,
        toggle,
        stop,
    };
}
