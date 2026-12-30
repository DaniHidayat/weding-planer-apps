<script setup lang="ts">
import { computed } from 'vue';

type AdSenseConfig = {
    enabled?: boolean;
    publisher_id?: string;
    slot_id?: string;
};

const props = defineProps<{
    adsense?: AdSenseConfig | null;
}>();

const showAd = computed(() => Boolean(
    props.adsense?.enabled
    && props.adsense?.publisher_id
    && props.adsense?.slot_id,
));
</script>

<template>
    <aside v-if="showAd" class="adsense-placement" data-adsense-container aria-label="Iklan">
        <ins
            class="adsbygoogle"
            style="display:block;min-height:250px"
            :data-ad-client="adsense?.publisher_id"
            :data-ad-slot="adsense?.slot_id"
            data-ad-format="auto"
            data-full-width-responsive="true"
            data-adsense-slot
        ></ins>
    </aside>
</template>
