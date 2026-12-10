<script setup lang="ts">
import { computed, ref } from 'vue';
import type { GiftVariant } from '../templates';
import type { InvitationContent } from '../types';

const props = defineProps<{
    content: InvitationContent;
    variant: GiftVariant;
}>();

const copied = ref<string | null>(null);

const accounts = computed(() => props.content.gift.accounts);
const ewallets = computed(() => props.content.gift.ewallets);
const hasGift = computed(() => props.content.gift.enabled && (accounts.value.length > 0 || ewallets.value.length > 0 || props.content.gift.shipping_address));

async function copy(value: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(value);
    } catch {
        const textarea = document.createElement('textarea');
        textarea.value = value;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        textarea.remove();
    }

    copied.value = value;
    window.setTimeout(() => {
        if (copied.value === value) {
            copied.value = null;
        }
    }, 1800);
}
</script>

<template>
    <section v-if="hasGift" id="gift" class="inv-section inv-reveal">
        <p class="inv-eyebrow">TANDA KASIH</p>
        <h2 class="inv-section-title">Amplop digital</h2>
        <p class="inv-paragraph">
            Doa dan kehadiran Anda adalah hadiah terbaik. Bila ingin memberi tanda kasih, berikut informasinya.
        </p>

        <div class="inv-gift" :class="`inv-gift--${variant}`">
            <article v-for="account in accounts" :key="`bank-${account.number}`" class="inv-gift-card">
                <span class="inv-gift-label">{{ account.bank }}</span>
                <strong class="inv-gift-number">{{ account.number }}</strong>
                <span class="inv-gift-holder">{{ account.holder }}</span>
                <button class="inv-button inv-button-outline" type="button" @click="copy(account.number)">
                    {{ copied === account.number ? 'Tersalin' : 'Salin nomor' }}
                </button>
            </article>
            <article v-for="wallet in ewallets" :key="`wallet-${wallet.number}`" class="inv-gift-card">
                <span class="inv-gift-label">{{ wallet.name }}</span>
                <strong class="inv-gift-number">{{ wallet.number }}</strong>
                <span class="inv-gift-holder">{{ wallet.holder }}</span>
                <button class="inv-button inv-button-outline" type="button" @click="copy(wallet.number)">
                    {{ copied === wallet.number ? 'Tersalin' : 'Salin nomor' }}
                </button>
            </article>
        </div>

        <p v-if="content.gift.shipping_address" class="inv-gift-address">
            <strong>Alamat kirim kado</strong><br>
            {{ content.gift.shipping_address }}
        </p>
    </section>
</template>
