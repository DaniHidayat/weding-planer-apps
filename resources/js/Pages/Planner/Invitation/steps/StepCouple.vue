<script setup lang="ts">
import type { GreetingPreset, InvitationContent } from '../types';

const props = defineProps<{
    content: InvitationContent;
    greetings: GreetingPreset[];
}>();

function applyGreeting(value: string): void {
    const preset = props.greetings.find((greeting) => greeting.value === value);
    props.content.religion = value;
    if (preset) {
        props.content.opening.greeting = preset.text;
    }
}
</script>

<template>
    <section class="wizard-block">
        <div class="wizard-block-head">
            <p class="tiny-label">LANGKAH 1</p>
            <h2>Mempelai &amp; orang tua</h2>
            <p>Nama panggilan tampil paling besar. Nama lengkap dan orang tua bisa ditampilkan atau disembunyikan.</p>
        </div>

        <div class="wizard-pair">
            <fieldset class="wizard-fieldset">
                <legend>Calon pengantin pria</legend>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="groom-nickname">Nama panggilan</label>
                        <input id="groom-nickname" v-model="content.couple.groom.nickname" maxlength="80">
                    </div>
                    <div class="form-field">
                        <label for="groom-full">Nama lengkap &amp; gelar</label>
                        <input id="groom-full" v-model="content.couple.groom.full_name" maxlength="120">
                    </div>
                    <div class="form-field">
                        <label for="groom-order">Anak ke-</label>
                        <input id="groom-order" v-model="content.couple.groom.child_order" maxlength="60" placeholder="Putra pertama">
                    </div>
                    <div class="form-field">
                        <label for="groom-father">Nama ayah</label>
                        <input id="groom-father" v-model="content.couple.groom.father" maxlength="120">
                    </div>
                    <div class="form-field">
                        <label for="groom-mother">Nama ibu</label>
                        <input id="groom-mother" v-model="content.couple.groom.mother" maxlength="120">
                    </div>
                    <label class="wizard-check">
                        <input v-model="content.couple.groom.father_deceased" type="checkbox">
                        Ayah sudah alm.
                    </label>
                    <label class="wizard-check">
                        <input v-model="content.couple.groom.mother_deceased" type="checkbox">
                        Ibu sudah almh.
                    </label>
                </div>
            </fieldset>

            <fieldset class="wizard-fieldset">
                <legend>Calon pengantin wanita</legend>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="bride-nickname">Nama panggilan</label>
                        <input id="bride-nickname" v-model="content.couple.bride.nickname" maxlength="80">
                    </div>
                    <div class="form-field">
                        <label for="bride-full">Nama lengkap &amp; gelar</label>
                        <input id="bride-full" v-model="content.couple.bride.full_name" maxlength="120">
                    </div>
                    <div class="form-field">
                        <label for="bride-order">Anak ke-</label>
                        <input id="bride-order" v-model="content.couple.bride.child_order" maxlength="60" placeholder="Putri kedua">
                    </div>
                    <div class="form-field">
                        <label for="bride-father">Nama ayah</label>
                        <input id="bride-father" v-model="content.couple.bride.father" maxlength="120">
                    </div>
                    <div class="form-field">
                        <label for="bride-mother">Nama ibu</label>
                        <input id="bride-mother" v-model="content.couple.bride.mother" maxlength="120">
                    </div>
                    <label class="wizard-check">
                        <input v-model="content.couple.bride.father_deceased" type="checkbox">
                        Ayah sudah alm.
                    </label>
                    <label class="wizard-check">
                        <input v-model="content.couple.bride.mother_deceased" type="checkbox">
                        Ibu sudah almh.
                    </label>
                </div>
            </fieldset>
        </div>

        <div class="form-grid">
            <label class="wizard-check">
                <input v-model="content.couple.show_parents" type="checkbox">
                Tampilkan nama orang tua di undangan
            </label>
            <div class="form-field">
                <label for="couple-order">Urutan nama</label>
                <select id="couple-order" v-model="content.couple.order">
                    <option value="bride_first">Wanita dulu</option>
                    <option value="groom_first">Pria dulu</option>
                </select>
            </div>
            <div class="form-field">
                <label for="greeting-religion">Gaya salam</label>
                <select id="greeting-religion" :value="content.religion" @change="applyGreeting(($event.target as HTMLSelectElement).value)">
                    <option v-for="greeting in greetings" :key="greeting.value" :value="greeting.value">{{ greeting.label }}</option>
                </select>
            </div>
            <div class="form-field full">
                <label for="greeting-text">Teks salam pembuka</label>
                <input id="greeting-text" v-model="content.opening.greeting" maxlength="160">
            </div>
        </div>
    </section>
</template>
