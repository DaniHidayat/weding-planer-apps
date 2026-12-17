<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import AuthLayout from '../../Layouts/AuthLayout.vue';
import { formatCurrency, normalizeCurrencyDigits } from '../../currencyInput';

type City = {
    id: string;
    name: string;
};

type ScenarioItem = {
    label: string;
    amount: number;
};

type BudgetScenario = {
    id: string;
    name: string;
    amount: number;
    items: ScenarioItem[];
};

type InitialValues = {
    bride_name: string;
    groom_name: string;
    wedding_date: string;
    venue_city_id: string;
    budget_mode: string;
    budget_scenario_id: string;
    total_budget: string | number | null;
    savings_target: string | number;
};

const props = defineProps<{
    cities: City[];
    scenarios: BudgetScenario[];
    minimumWeddingDate: string;
    initial: InitialValues;
    urls: {
        home: string;
        store: string;
    };
}>();

function amountForRequest(value: string): string | null {
    const digits = normalizeCurrencyDigits(value);

    return digits || null;
}

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

const form = useForm({
    bride_name: props.initial.bride_name,
    groom_name: props.initial.groom_name,
    wedding_date: props.initial.wedding_date,
    venue_city_id: props.initial.venue_city_id,
    budget_mode: props.initial.budget_mode || (props.initial.budget_scenario_id ? 'scenario' : ''),
    budget_scenario_id: props.initial.budget_scenario_id,
    total_budget: formatCurrency(props.initial.total_budget ?? ''),
    savings_target: formatCurrency(props.initial.savings_target),
});

const activeStep = ref(1);
const cityQuery = ref(props.cities.find((city) => city.id === form.venue_city_id)?.name ?? '');
const cityOptionsOpen = ref(false);
const citySelectionError = ref('');
const cityCombobox = ref<HTMLElement | null>(null);
const cityInput = ref<HTMLInputElement | null>(null);
const firstStep = ref<HTMLElement | null>(null);

const filteredCities = computed(() => {
    const query = cityQuery.value.trim().toLocaleLowerCase('id-ID');

    return query
        ? props.cities.filter((city) => city.name.toLocaleLowerCase('id-ID').includes(query))
        : [];
});

const selectedScenario = computed(() => props.scenarios.find(
    (scenario) => scenario.id === form.budget_scenario_id,
) ?? null);

function selectCity(city: City): void {
    form.venue_city_id = city.id;
    cityQuery.value = city.name;
    citySelectionError.value = '';
    cityInput.value?.setCustomValidity('');
    form.clearErrors('venue_city_id');
    cityOptionsOpen.value = false;
}

function handleCityInput(): void {
    form.venue_city_id = '';
    citySelectionError.value = '';
    cityInput.value?.setCustomValidity('');
    cityOptionsOpen.value = true;
}

function handleCityKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        cityOptionsOpen.value = false;
    } else if (event.key === 'ArrowDown' && filteredCities.value.length > 0) {
        event.preventDefault();
        document.getElementById('venue-city-option-0')?.focus();
    } else if (event.key === 'Enter' && cityOptionsOpen.value && filteredCities.value.length > 0) {
        event.preventDefault();
        selectCity(filteredCities.value[0]);
    }
}

function handleCityOptionKeydown(event: KeyboardEvent, index: number): void {
    if (event.key === 'Escape') {
        event.preventDefault();
        cityOptionsOpen.value = false;
        cityInput.value?.focus();
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        document.getElementById(`venue-city-option-${Math.min(index + 1, filteredCities.value.length - 1)}`)?.focus();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (index === 0) {
            cityInput.value?.focus();
        } else {
            document.getElementById(`venue-city-option-${index - 1}`)?.focus();
        }
    }
}

function handleDocumentClick(event: MouseEvent): void {
    if (!cityCombobox.value?.contains(event.target as Node)) {
        cityOptionsOpen.value = false;
    }
}

onMounted(() => document.addEventListener('click', handleDocumentClick));
onBeforeUnmount(() => document.removeEventListener('click', handleDocumentClick));

function goToBudgetStep(): void {
    if (!form.venue_city_id) {
        citySelectionError.value = 'Pilih kota dari hasil pencarian.';
        cityInput.value?.setCustomValidity(citySelectionError.value);
        cityInput.value?.reportValidity();
        cityInput.value?.focus();

        return;
    }

    cityInput.value?.setCustomValidity('');
    const invalidField = firstStep.value?.querySelector<HTMLInputElement>(':invalid');
    if (invalidField) {
        invalidField.reportValidity();
        invalidField.focus();

        return;
    }

    activeStep.value = 2;
    document.querySelector('.auth-page')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function selectScenario(scenario: BudgetScenario): void {
    form.budget_mode = 'scenario';
    form.budget_scenario_id = scenario.id;
    form.total_budget = '';
    form.clearErrors('budget_mode', 'budget_scenario_id', 'total_budget');
}

function selectCustomBudget(): void {
    form.budget_mode = 'custom';
    form.budget_scenario_id = '';
    form.clearErrors('budget_mode', 'budget_scenario_id');
}

function formatTotalBudget(event: Event): void {
    form.total_budget = formatCurrency((event.target as HTMLInputElement).value);
}

function formatSavingsTarget(event: Event): void {
    form.savings_target = formatCurrency((event.target as HTMLInputElement).value);
}

function submit(): void {
    if (activeStep.value === 1) {
        goToBudgetStep();

        return;
    }

    form.transform((data) => ({
        ...data,
        budget_scenario_id: data.budget_mode === 'scenario' ? data.budget_scenario_id : null,
        total_budget: data.budget_mode === 'custom' ? amountForRequest(data.total_budget) : null,
        savings_target: amountForRequest(data.savings_target),
    }));

    form.post(props.urls.store, {
        preserveScroll: true,
        onError: (errors) => {
            const firstStepFields = ['bride_name', 'groom_name', 'wedding_date', 'venue_city_id'];
            activeStep.value = firstStepFields.some((field) => field in errors) ? 1 : 2;
        },
    });
}
</script>

<template>
    <AuthLayout
        title="Buat rencana pernikahan â€” Bismillah Nikah"
        :eyebrow="`LANGKAH ${activeStep} DARI 2`"
        heading="Rencana kalian dimulai di sini"
        description="Isi informasi pernikahan, lalu pilih cara menyusun anggaran. Skenario bisa diubah nanti."
        :home-url="urls.home"
    >
        <div class="onboarding-progress" aria-label="Progres pembuatan rencana">
            <span :class="{ 'is-active': activeStep >= 1 }"></span>
            <span :class="{ 'is-active': activeStep >= 2 }"></span>
        </div>

        <form class="auth-form onboarding-form" @submit.prevent="submit">
            <section v-show="activeStep === 1" ref="firstStep" aria-labelledby="onboarding-step-one">
                <h2 id="onboarding-step-one" class="onboarding-step-title">Informasi pernikahan</h2>
                <p class="onboarding-step-copy">Informasi ini membantu kami menyiapkan timeline dan checklist yang sesuai.</p>

                <div class="auth-field">
                    <label for="bride_name">Nama calon pengantin wanita</label>
                    <input id="bride_name" v-model="form.bride_name" name="bride_name" autocomplete="name" required>
                    <p v-if="form.errors.bride_name" class="auth-error" role="alert">{{ form.errors.bride_name }}</p>
                </div>
                <div class="auth-field">
                    <label for="groom_name">Nama calon pengantin pria</label>
                    <input id="groom_name" v-model="form.groom_name" name="groom_name" autocomplete="name" required>
                    <p v-if="form.errors.groom_name" class="auth-error" role="alert">{{ form.errors.groom_name }}</p>
                </div>
                <div class="auth-field">
                    <label for="wedding_date">Tanggal pernikahan</label>
                    <input
                        id="wedding_date"
                        v-model="form.wedding_date"
                        name="wedding_date"
                        type="date"
                        :min="minimumWeddingDate"
                        required
                    >
                    <p v-if="form.errors.wedding_date" class="auth-error" role="alert">{{ form.errors.wedding_date }}</p>
                </div>
                <div class="auth-field">
                    <label for="venue-city-search">Kota venue</label>
                    <div ref="cityCombobox" class="city-combobox">
                        <input
                            id="venue-city-search"
                            ref="cityInput"
                            v-model="cityQuery"
                            type="search"
                            placeholder="Cari nama kota..."
                            autocomplete="off"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-haspopup="listbox"
                            :aria-expanded="cityOptionsOpen"
                            aria-controls="venue-city-options"
                            required
                            @focus="cityOptionsOpen = true"
                            @input="handleCityInput"
                            @keydown="handleCityKeydown"
                        >
                        <div
                            id="venue-city-options"
                            v-show="cityOptionsOpen"
                            class="city-combobox-options"
                            role="listbox"
                            aria-label="Hasil pencarian kota"
                        >
                            <p v-if="cityQuery.trim().length === 0" class="city-combobox-message">
                                Ketik minimal 1 karakter untuk mencari kota.
                            </p>
                            <template v-else-if="filteredCities.length > 0">
                                <button
                                    v-for="(city, index) in filteredCities"
                                    :id="`venue-city-option-${index}`"
                                    :key="city.id"
                                    type="button"
                                    class="city-combobox-option"
                                    role="option"
                                    :aria-selected="form.venue_city_id === city.id"
                                    @click="selectCity(city)"
                                    @keydown="handleCityOptionKeydown($event, index)"
                                >
                                    {{ city.name }}
                                </button>
                            </template>
                            <p v-else class="city-combobox-message">Tidak ada kota yang cocok.</p>
                        </div>
                    </div>
                    <p v-if="form.errors.venue_city_id || citySelectionError" class="auth-error" role="alert">
                        {{ form.errors.venue_city_id || citySelectionError }}
                    </p>
                </div>

                <div class="onboarding-actions">
                    <button class="auth-button" type="button" @click="goToBudgetStep">Lanjut pilih anggaran</button>
                </div>
            </section>

            <section v-show="activeStep === 2" aria-labelledby="onboarding-step-two">
                <h2 id="onboarding-step-two" class="onboarding-step-title">Pilih rencana anggaran</h2>
                <p class="onboarding-step-copy">Belum yakin? Pilih skenario sebagai panduan, atau atur sendiri. Semua bisa disesuaikan nanti.</p>

                <div class="budget-choice-list" role="radiogroup" aria-label="Cara menyusun anggaran">
                    <label v-for="scenario in scenarios" :key="scenario.id" class="budget-choice">
                        <input
                            type="radio"
                            name="budget_mode"
                            :checked="form.budget_scenario_id === scenario.id"
                            @change="selectScenario(scenario)"
                        >
                        <strong>{{ scenario.name }}</strong>
                        <small>Contoh {{ scenario.items.length }} alokasi. Nominal dan kategori bisa kamu sesuaikan nanti.</small>
                    </label>
                    <label class="budget-choice">
                        <input
                            type="radio"
                            name="budget_mode"
                            required
                            :checked="form.budget_mode === 'custom'"
                            @change="selectCustomBudget"
                        >
                        <strong>Atur sendiri</strong>
                        <small>Tentukan total anggaran tanpa membuat rincian otomatis.</small>
                    </label>
                </div>
                <p v-if="form.errors.budget_mode || form.errors.budget_scenario_id" class="auth-error" role="alert">
                    {{ form.errors.budget_mode || form.errors.budget_scenario_id }}
                </p>

                <div v-if="selectedScenario" class="budget-scenario-preview">
                    <h3>{{ selectedScenario.name }} Â· {{ formatMoney(selectedScenario.amount) }}</h3>
                    <p>Ini hanya contoh pembagian anggaran. Setiap item bisa kamu ubah setelah rencana dibuat.</p>
                    <ul>
                        <li v-for="(item, index) in selectedScenario.items" :key="`${item.label}-${index}`">
                            <span>{{ item.label }}</span>
                            <strong>{{ formatMoney(item.amount) }}</strong>
                        </li>
                    </ul>
                </div>

                <div v-if="form.budget_mode === 'custom'" class="auth-field">
                    <label for="total_budget">Total anggaran yang direncanakan</label>
                    <div class="currency-input-wrap">
                        <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                        <input
                            id="total_budget"
                            v-model="form.total_budget"
                            name="total_budget"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            required
                            placeholder="Contoh: 50.000.000"
                            @input="formatTotalBudget"
                        >
                    </div>
                    <p v-if="form.errors.total_budget" class="auth-error" role="alert">{{ form.errors.total_budget }}</p>
                </div>

                <div class="auth-field">
                    <label for="savings_target">Target tabungan</label>
                    <div class="currency-input-wrap">
                        <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                        <input
                            id="savings_target"
                            v-model="form.savings_target"
                            name="savings_target"
                            type="text"
                            inputmode="numeric"
                            autocomplete="off"
                            required
                            @input="formatSavingsTarget"
                        >
                    </div>
                    <small class="form-hint">Boleh isi 0 jika belum menentukan target tabungan.</small>
                    <p v-if="form.errors.savings_target" class="auth-error" role="alert">{{ form.errors.savings_target }}</p>
                </div>

                <div class="onboarding-actions">
                    <button class="auth-button secondary" type="button" :disabled="form.processing" @click="activeStep = 1">
                        Kembali
                    </button>
                    <button class="auth-button onboarding-submit" type="submit" :disabled="form.processing" :aria-busy="form.processing">
                        <span>{{ form.processing ? 'Menyimpan rencana...' : 'Buat rencana' }}</span>
                        <span v-if="form.processing" class="button-loading-spinner" aria-hidden="true"></span>
                    </button>
                </div>
            </section>
        </form>
    </AuthLayout>
</template>

<style scoped>
.onboarding-progress {
    display: flex;
    gap: 8px;
    margin: 0 0 22px;
}

.onboarding-progress span {
    height: 4px;
    flex: 1;
    border-radius: 4px;
    background: var(--line);
}

.onboarding-progress span.is-active {
    background: var(--sage);
}

.onboarding-step-title {
    margin: 0 0 5px;
    color: var(--ink);
    font: 600 21px Georgia, serif;
}

.onboarding-step-copy {
    margin: 0 0 18px;
    color: var(--muted);
    font-size: 12px;
    line-height: 1.6;
}

.onboarding-actions {
    display: flex;
    gap: 9px;
    margin-top: 18px;
}

.onboarding-actions .auth-button {
    margin-top: 0;
}

.onboarding-actions .secondary {
    flex: 0 0 35%;
}

.onboarding-actions .auth-button:not(.secondary) {
    flex: 1;
}

.budget-choice-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 9px;
    margin: 14px 0;
}

.budget-choice {
    position: relative;
    display: grid;
    gap: 6px;
    padding: 12px;
    border: 1px solid var(--line);
    border-radius: 10px;
    background: #fff;
    cursor: pointer;
}

.budget-choice:has(input:checked) {
    border-color: var(--sage);
    background: var(--sage-light);
    box-shadow: 0 0 0 2px rgba(113, 139, 120, .12);
}

.budget-choice input {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 16px;
    height: 16px;
    accent-color: var(--sage-dark);
}

.budget-choice strong {
    padding-right: 20px;
    color: var(--ink);
    font-size: 13px;
}

.budget-choice small {
    color: var(--muted);
    font-size: 10px;
    line-height: 1.45;
}

.budget-scenario-preview {
    margin: 12px 0;
    padding: 13px;
    border: 1px solid var(--line);
    border-radius: 10px;
    background: #fafbf9;
}

.budget-scenario-preview h3 {
    margin: 0 0 8px;
    color: var(--ink);
    font-size: 12px;
}

.budget-scenario-preview p {
    margin: 0 0 9px;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.5;
}

.budget-scenario-preview ul {
    display: grid;
    gap: 6px;
    margin: 0;
    padding: 0;
    list-style: none;
}

.budget-scenario-preview li {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    color: var(--muted);
    font-size: 10px;
}

.budget-scenario-preview li strong {
    color: var(--ink);
    white-space: nowrap;
}

.currency-input-wrap {
    display: flex;
    width: 100%;
    min-width: 0;
    min-height: 42px;
    align-items: center;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: #fff;
    color: var(--ink);
}

.currency-input-wrap:focus-within {
    border-color: var(--sage);
    box-shadow: 0 0 0 3px rgba(113, 139, 120, .12);
}

.currency-input-prefix {
    flex: 0 0 auto;
    padding-left: 11px;
    color: var(--muted);
    font-size: 13px;
    font-weight: 600;
}

.currency-input-wrap input {
    width: 100%;
    min-width: 0;
    height: 40px;
    padding: 0 11px 0 6px;
    border: 0;
    border-radius: inherit;
    outline: 0;
    background: transparent;
    color: inherit;
    font: inherit;
}

.form-hint {
    color: var(--muted);
    font-size: 11px;
}

.city-combobox {
    position: relative;
}

.city-combobox-options {
    position: absolute;
    top: calc(100% + 6px);
    right: 0;
    left: 0;
    z-index: 20;
    display: grid;
    max-height: min(250px, 36vh);
    gap: 3px;
    overflow-y: auto;
    padding: 6px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 12px 30px rgba(37, 53, 46, .14);
}

.city-combobox-option {
    display: flex;
    width: 100%;
    min-height: 38px;
    align-items: center;
    padding: 8px 10px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: var(--ink);
    cursor: pointer;
    font-size: 12px;
    text-align: left;
}

.city-combobox-option:hover,
.city-combobox-option[aria-selected="true"] {
    background: var(--sage-light);
    color: var(--sage-dark);
    font-weight: 700;
}

.city-combobox-message {
    margin: 0;
    padding: 11px 9px;
    color: var(--muted);
    font-size: 11px;
    text-align: center;
}

.onboarding-submit {
    gap: 9px;
}

@media (max-width: 480px) {
    .budget-choice-list {
        grid-template-columns: 1fr;
    }

    .onboarding-actions .secondary {
        flex-basis: 30%;
    }
}
</style>
