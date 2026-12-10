<script setup lang="ts">
import { computed } from 'vue';
import type { GiftAccount, InvitationContent, SectionConfig } from '../types';

const props = defineProps<{
    content: InvitationContent;
    sections: SectionConfig[];
}>();

function findSection(key: string): SectionConfig | undefined {
    return props.sections.find((section) => section.key === key);
}

const storyVisible = computed({
    get: () => findSection('story')?.visible ?? true,
    set: (visible: boolean) => {
        const section = findSection('story');
        if (section) {
            section.visible = visible;
        }
    },
});

const giftVisible = computed({
    get: () => props.content.gift.enabled && (findSection('gift')?.visible ?? true),
    set: (visible: boolean) => {
        props.content.gift.enabled = visible;
        const section = findSection('gift');
        if (section) {
            section.visible = visible;
        }
    },
});

function applyQuote(source: string): void {
    const preset = props.content.opening.quote;
    preset.source = source;
    if (source === '') {
        preset.text = '';
    }
}

function addStory(): void {
    props.content.story.push({
        date_label: '',
        title: '',
        text: '',
        photo_asset_id: null,
    });
}

function addAccount(): void {
    props.content.gift.accounts.push({ bank: '', number: '', holder: '' });
}

function addEwallet(): void {
    props.content.gift.ewallets.push({ name: '', number: '', holder: '' });
}

function removeAccount(list: GiftAccount[], index: number): void {
    list.splice(index, 1);
}

const quoteOptions = [
    { source: 'QS. Ar-Rum: 21', label: 'Islam · QS. Ar-Rum: 21' },
    { source: '1 Korintus 13:4-7', label: 'Kristen · 1 Korintus 13:4-7' },
    { source: 'Markus 10:9', label: 'Katolik · Markus 10:9' },
];
</script>

<template>
    <section class="wizard-block">
        <div class="wizard-block-head">
            <p class="tiny-label">LANGKAH 4</p>
            <h2>Cerita, kutipan &amp; hadiah</h2>
            <p>Semua teks boleh dikosongkan. Bagian yang kosong tidak akan ditampilkan.</p>
        </div>

        <fieldset class="wizard-fieldset">
            <legend>Pembuka &amp; kutipan</legend>
            <div class="form-grid">
                <div class="form-field full">
                    <label for="opening-text">Kata pembuka</label>
                    <textarea id="opening-text" v-model="content.opening.text" maxlength="600" rows="3"></textarea>
                </div>
                <div class="form-field">
                    <label for="quote-source">Referensi kutipan</label>
                    <select id="quote-source" :value="content.opening.quote.source" @change="applyQuote(($event.target as HTMLSelectElement).value)">
                        <option value="">Tanpa kutipan</option>
                        <option v-for="option in quoteOptions" :key="option.source" :value="option.source">{{ option.label }}</option>
                    </select>
                    <small class="wizard-hint">Teks kutipan harus diisi dari sumber terverifikasi.</small>
                </div>
                <div class="form-field full">
                    <label for="quote-text">Teks kutipan (opsional)</label>
                    <textarea id="quote-text" v-model="content.opening.quote.text" maxlength="600" rows="2"></textarea>
                </div>
            </div>
        </fieldset>

        <fieldset class="wizard-fieldset">
            <legend>Cerita singkat (maks. 4)</legend>
            <label class="wizard-check">
                <input v-model="storyVisible" type="checkbox">
                Tampilkan cerita singkat di undangan
            </label>
            <div v-for="(item, index) in content.story" :key="index" class="wizard-event">
                <div class="wizard-event-head">
                    <strong>Momen {{ index + 1 }}</strong>
                    <button class="text-button" type="button" @click="content.story.splice(index, 1)">Hapus</button>
                </div>
                <div class="form-grid">
                    <div class="form-field">
                        <label :for="`story-date-${index}`">Label waktu</label>
                        <input :id="`story-date-${index}`" v-model="item.date_label" maxlength="40" placeholder="2021">
                    </div>
                    <div class="form-field">
                        <label :for="`story-title-${index}`">Judul</label>
                        <input :id="`story-title-${index}`" v-model="item.title" maxlength="100" placeholder="Pertama bertemu">
                    </div>
                    <div class="form-field full">
                        <label :for="`story-text-${index}`">Cerita</label>
                        <textarea :id="`story-text-${index}`" v-model="item.text" maxlength="600" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <button class="button button-quiet button-small" type="button" :disabled="content.story.length >= 4" @click="addStory">＋ Tambah momen</button>
        </fieldset>

        <fieldset class="wizard-fieldset">
            <legend>Amplop digital</legend>
            <label class="wizard-check">
                <input v-model="giftVisible" type="checkbox">
                Tampilkan bagian hadiah di undangan
            </label>
            <template v-if="giftVisible">
                <div v-for="(account, index) in content.gift.accounts" :key="`bank-${index}`" class="wizard-account">
                    <div class="form-grid">
                        <div class="form-field"><label>Bank</label><input v-model="account.bank" maxlength="60" placeholder="BCA"></div>
                        <div class="form-field"><label>Nomor rekening</label><input v-model="account.number" maxlength="40" inputmode="numeric" placeholder="1234567890"></div>
                        <div class="form-field"><label>Atas nama</label><input v-model="account.holder" maxlength="120"></div>
                    </div>
                    <button class="text-button" type="button" @click="removeAccount(content.gift.accounts, index)">Hapus rekening</button>
                </div>
                <button class="button button-quiet button-small" type="button" :disabled="content.gift.accounts.length >= 5" @click="addAccount">＋ Tambah rekening</button>

                <div v-for="(wallet, index) in content.gift.ewallets" :key="`wallet-${index}`" class="wizard-account">
                    <div class="form-grid">
                        <div class="form-field"><label>E-wallet</label><input v-model="wallet.name" maxlength="60" placeholder="DANA"></div>
                        <div class="form-field"><label>Nomor</label><input v-model="wallet.number" maxlength="40" inputmode="numeric"></div>
                        <div class="form-field"><label>Atas nama</label><input v-model="wallet.holder" maxlength="120"></div>
                    </div>
                    <button class="text-button" type="button" @click="removeAccount(content.gift.ewallets, index)">Hapus e-wallet</button>
                </div>
                <button class="button button-quiet button-small" type="button" :disabled="content.gift.ewallets.length >= 5" @click="addEwallet">＋ Tambah e-wallet</button>

                <div class="form-field">
                    <label for="shipping-address">Alamat kirim kado (opsional)</label>
                    <input id="shipping-address" v-model="content.gift.shipping_address" maxlength="300">
                </div>
            </template>
        </fieldset>

        <fieldset class="wizard-fieldset">
            <legend>Penutup</legend>
            <div class="form-grid">
                <div class="form-field full">
                    <label for="closing-text">Ucapan penutup</label>
                    <textarea id="closing-text" v-model="content.closing.text" maxlength="600" rows="2"></textarea>
                </div>
                <div class="form-field full">
                    <label for="closing-signature">Tanda tangan</label>
                    <input id="closing-signature" v-model="content.closing.signature" maxlength="160" placeholder="Kami yang berbahagia, ...">
                </div>
                <div class="form-field full">
                    <label for="livestream-url">Tautan live streaming (https, opsional)</label>
                    <input id="livestream-url" v-model="content.livestream_url" maxlength="2048" placeholder="https://...">
                </div>
            </div>
        </fieldset>
    </section>
</template>
