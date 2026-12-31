<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '../../../Layouts/AppLayout.vue';
import ProductWalkthrough, { type WalkthroughStep } from '../../../Components/ProductWalkthrough.vue';

type ScenarioItem = {
    id: string;
    label: string;
    amount: number;
    sort_order: number;
};

type BudgetScenario = {
    id: string;
    name: string;
    amount: number;
    items: ScenarioItem[];
};

type ComparisonRow = {
    label: string;
    amounts: Record<string, number>;
};

const props = defineProps<{
    scenarios: BudgetScenario[];
    selectedScenarioId: string | null;
    compareIds: string[];
    wedding: {
        bride_name: string;
        groom_name: string;
    };
    navigation: {
        remaining_tasks: number;
        today: string;
        user_name: string;
    };
}>();

const walkthroughRef = ref<InstanceType<typeof ProductWalkthrough> | null>(null);
const walkthroughSteps: WalkthroughStep[] = [
    {
        title: 'Selamat datang di Skenario budget',
        body: 'Halaman ini membantu kalian melihat dan membandingkan beberapa skenario total anggaran sebelum menerapkannya ke anggaran utama.',
    },
    {
        target: '[data-tour="scenario-picker"]',
        title: 'Pilih total anggaran',
        body: 'Klik salah satu kartu nominal untuk melihat rincian alokasi tiap pos, atau pilih Atur sendiri untuk menentukan jumlahnya sendiri.',
    },
    {
        target: '[data-tour="scenario-detail"]',
        title: 'Rincian dan penerapan',
        body: 'Periksa pembagian dana per pos. Jika sudah yakin, centang konfirmasi lalu klik Terapkan ke anggaran. Tindakan ini mengganti item anggaran dan catatan pembayaran saat ini.',
    },
    {
        target: '[data-tour="scenario-compare"]',
        title: 'Bandingkan skenario',
        body: 'Pilih hingga dua nominal lalu klik Bandingkan untuk melihat tabel selisih tiap kategori.',
    },
];

const selectedScenario = computed(() => props.scenarios.find(
    (scenario) => scenario.id === props.selectedScenarioId,
) ?? props.scenarios[0] ?? null);

const customActive = ref(false);
const customAmount = ref(50_000_000);
const customAmountMin = 1_000_000;
const customAmountMax = 2_000_000_000;
const customAmountPresets = [25_000_000, 50_000_000, 100_000_000, 150_000_000, 250_000_000];
const customBaseScenario = computed<BudgetScenario | null>(() => {
    if (!props.scenarios.length) {
        return null;
    }

    return props.scenarios.reduce(
        (largest, scenario) => (scenario.amount > largest.amount ? scenario : largest),
        props.scenarios[0],
    );
});
const customScenario = computed<BudgetScenario | null>(() => {
    const base = customBaseScenario.value;
    const rawAmount = Number(customAmount.value);

    if (!base || !Number.isFinite(rawAmount)) {
        return null;
    }

    const amount = Math.round(rawAmount);
    if (amount < customAmountMin || amount > customAmountMax || base.amount <= 0 || base.items.length === 0) {
        return null;
    }

    let allocated = 0;
    const lastIndex = base.items.length - 1;
    const items = base.items.map((item, index) => {
        let itemAmount: number;
        if (index === lastIndex) {
            itemAmount = Math.max(0, amount - allocated);
        } else {
            itemAmount = Math.floor((amount * item.amount / base.amount) / 1000) * 1000;
            allocated += itemAmount;
        }

        return {
            id: `custom-${index}`,
            label: item.label,
            amount: itemAmount,
            sort_order: index,
        };
    });

    return {
        id: 'custom',
        name: `Skenario ${formatMoney(amount)}`,
        amount,
        items,
    };
});
const detailScenario = computed<BudgetScenario | null>(() => (
    customActive.value ? customScenario.value : selectedScenario.value
));

// Draft pilihan pada dropdown (belum diterapkan sampai tombol "Bandingkan" ditekan).
const compareSelection = ref<[string, string]>(getCompareSelection(props.compareIds));
// Pilihan yang benar-benar sedang ditampilkan sebagai hasil perbandingan.
const appliedCompareIds = ref<[string, string]>(getCompareSelection(props.compareIds));
const confirmed = ref(false);
const applyForm = useForm<{ amount: number | null }>({ amount: null });

const comparedScenarios = computed<BudgetScenario[]>(() => {
    const seen = new Set<string>();
    const result: BudgetScenario[] = [];

    for (const id of appliedCompareIds.value) {
        if (!id || seen.has(id)) {
            continue;
        }

        const scenario = props.scenarios.find((item) => item.id === id);
        if (scenario) {
            seen.add(id);
            result.push(scenario);
        }
    }

    return result;
});

const isPair = computed(() => comparedScenarios.value.length === 2);
const comparisonRows = computed<ComparisonRow[]>(() => {
    const labels: string[] = [];

    comparedScenarios.value.forEach((scenario) => {
        scenario.items.forEach((item) => {
            if (!labels.includes(item.label)) {
                labels.push(item.label);
            }
        });
    });

    return labels.map((label) => {
        const amounts: Record<string, number> = {};

        comparedScenarios.value.forEach((scenario) => {
            const item = scenario.items.find((entry) => entry.label === label);
            amounts[scenario.id] = item ? item.amount : 0;
        });

        return { label, amounts };
    });
});

const totalDiff = computed(() => {
    if (!isPair.value) {
        return 0;
    }

    const [first, second] = comparedScenarios.value;

    return second.amount - first.amount;
});

watch(() => props.compareIds, (compareIds) => {
    compareSelection.value = getCompareSelection(compareIds);
    appliedCompareIds.value = getCompareSelection(compareIds);
}, { deep: true });

function getCompareSelection(ids: string[]): [string, string] {
    const firstId = props.scenarios[0]?.id ?? '';
    const lastId = props.scenarios[props.scenarios.length - 1]?.id ?? firstId;

    return [ids[0] ?? firstId, ids[1] ?? lastId];
}

function formatMoney(value: number): string {
    return `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value)}`;
}

function formatDiff(value: number): string {
    const sign = value > 0 ? '+' : value < 0 ? '−' : '';

    return `${sign}${formatMoney(Math.abs(value))}`;
}

function deltaClass(value: number): string {
    if (value > 0) {
        return 'is-up';
    }

    if (value < 0) {
        return 'is-down';
    }

    return 'is-flat';
}

function rowDiff(row: ComparisonRow): number {
    if (!isPair.value) {
        return 0;
    }

    const [first, second] = comparedScenarios.value;

    return (row.amounts[second.id] ?? 0) - (row.amounts[first.id] ?? 0);
}

function displayScenarioName(scenario: BudgetScenario): string {
    return scenario.name === `Skenario ${formatMoney(scenario.amount)}`
        ? 'Skenario budget'
        : scenario.name;
}

function scenarioHref(scenarioId: string): string {
    const params = new URLSearchParams();
    params.set('scenario', scenarioId);
    compareSelection.value.forEach((id) => {
        if (id) {
            params.append('compare[]', id);
        }
    });

    return `/scenarios?${params.toString()}`;
}

function updateComparison(): void {
    if (!selectedScenario.value) {
        return;
    }

    const next = [...compareSelection.value] as [string, string];
    appliedCompareIds.value = next;

    router.get('/scenarios', {
        scenario: selectedScenario.value.id,
        compare: next,
    }, {
        preserveScroll: true,
        preserveState: true,
    });
}

function selectCustomScenario(): void {
    customActive.value = true;
    confirmed.value = false;
}

function selectPresetScenario(): void {
    customActive.value = false;
    confirmed.value = false;
}

function applySelectedScenario(): void {
    const scenario = detailScenario.value;
    if (!scenario || !confirmed.value || applyForm.processing) {
        return;
    }

    if (customActive.value) {
        applyForm.amount = scenario.amount;
        applyForm.post('/planner/budget-scenarios/custom');
        return;
    }

    applyForm.post(`/planner/budget-scenarios/${scenario.id}`);
}
</script>

<template>
    <Head title="Skenario budget - Bismillah Nikah" />

    <AppLayout active-page="scenarios" :wedding="wedding" :navigation="navigation">
        <div class="page-heading">
            <div>
                <div class="eyebrow">BISMILLAH NIKAH</div>
                <h1>Skenario budget</h1>
                <p class="page-subtitle">Pilih alokasi yang paling sesuai dengan cerita dan prioritas kalian.</p>
            </div>
            <div class="heading-actions">
                <button class="button button-quiet" type="button" @click="walkthroughRef?.start()">
                    <span aria-hidden="true">✦</span> Panduan
                </button>
            </div>
        </div>

        <div v-if="scenarios.length === 0" class="card empty-state">
            <strong>Belum ada skenario</strong>
            <p>Jalankan seeder budget untuk menambahkan template.</p>
        </div>

        <template v-else-if="selectedScenario">
            <section class="scenario-picker" aria-labelledby="scenario-picker-title" data-tour="scenario-picker">
                <div class="scenario-picker-heading">
                    <div>
                        <h2 id="scenario-picker-title" class="section-title">Pilih total anggaran</h2>
                        <p class="page-subtitle">Pilih satu nominal untuk melihat rincian alokasinya.</p>
                    </div>
                    <span class="status-badge">{{ scenarios.length + 1 }} pilihan</span>
                </div>

                <nav class="scenario-tabs" aria-label="Pilihan skenario budget">
                    <Link
                        v-for="scenario in scenarios"
                        :key="scenario.id"
                        class="scenario-tab"
                        :class="{ active: !customActive && selectedScenario.id === scenario.id }"
                        :href="scenarioHref(scenario.id)"
                        :aria-current="!customActive && selectedScenario.id === scenario.id ? 'page' : undefined"
                        @click="selectPresetScenario"
                    >
                        <span class="scenario-tab-name">{{ displayScenarioName(scenario) }}</span>
                        <strong class="scenario-tab-amount">{{ formatMoney(scenario.amount) }}</strong>
                        <span class="scenario-tab-status">{{ !customActive && selectedScenario.id === scenario.id ? 'Sedang dipilih' : 'Lihat rincian' }}</span>
                    </Link>
                    <button
                        type="button"
                        class="scenario-tab scenario-tab-custom"
                        :class="{ active: customActive }"
                        :aria-pressed="customActive"
                        @click="selectCustomScenario"
                    >
                        <span class="scenario-tab-name">Atur sendiri</span>
                        <strong class="scenario-tab-amount">{{ customScenario ? formatMoney(customScenario.amount) : 'Pilih nominal' }}</strong>
                        <span class="scenario-tab-status">{{ customActive ? 'Sedang dipilih' : 'Tentukan nominal' }}</span>
                    </button>
                </nav>

                <div v-if="customActive" class="custom-scenario-panel">
                    <div class="custom-scenario-field">
                        <label for="custom-scenario-amount">Jumlah anggaran sendiri</label>
                        <span class="custom-scenario-input">
                            <span aria-hidden="true">Rp</span>
                            <input
                                id="custom-scenario-amount"
                                v-model.number="customAmount"
                                type="number"
                                inputmode="numeric"
                                :min="customAmountMin"
                                :max="customAmountMax"
                                step="500000"
                                required
                            >
                        </span>
                    </div>
                    <div class="custom-scenario-presets" aria-label="Pilihan cepat nominal">
                        <button
                            v-for="preset in customAmountPresets"
                            :key="preset"
                            type="button"
                            class="custom-preset"
                            :class="{ active: Number(customAmount) === preset }"
                            @click="customAmount = preset"
                        >{{ formatMoney(preset) }}</button>
                    </div>
                    <p v-if="!customScenario" class="custom-amount-error">
                        Masukkan nominal antara {{ formatMoney(customAmountMin) }} dan {{ formatMoney(customAmountMax) }}.
                    </p>
                    <p v-else class="custom-scenario-hint">
                        Pembagian mengikuti proporsi skenario {{ formatMoney(customBaseScenario?.amount ?? 0) }}.
                    </p>
                </div>
            </section>

            <section v-if="detailScenario" class="card scenario-card" data-tour="scenario-detail">
                <div>
                    <div class="section-head">
                        <div>
                            <div class="tiny-label">RINCIAN ALOKASI</div>
                            <h2 class="section-title">{{ detailScenario.name }}</h2>
                        </div>
                        <span class="status-badge done">{{ detailScenario.items.length }} pos</span>
                    </div>

                    <div
                        v-for="(item, index) in detailScenario.items"
                        :key="item.id"
                        class="scenario-item"
                    >
                        <span class="scenario-number">{{ String(index + 1).padStart(2, '0') }}</span>
                        <strong>{{ item.label }}</strong>
                        <small>{{ formatMoney(item.amount) }}</small>
                        <div class="scenario-bar">
                            <span :style="{ width: `${detailScenario.amount ? item.amount / detailScenario.amount * 100 : 0}%` }"></span>
                        </div>
                    </div>

                    <div class="divider"></div>
                    <div class="budget-total-row">
                        <strong>Total alokasi</strong>
                        <strong>{{ formatMoney(detailScenario.amount) }}</strong>
                    </div>
                </div>

                <aside class="scenario-summary">
                    <div class="tiny-label">TOTAL ANGGARAN TERPILIH</div>
                    <div class="scenario-amount">{{ formatMoney(detailScenario.amount) }}</div>
                    <p class="page-subtitle scenario-disclaimer">
                        Menerapkan <strong>{{ detailScenario.name }}</strong> akan mengganti item anggaran saat ini dan menghapus catatan pembayarannya. Daftar seserahan template hanya ditambahkan saat pertama kali diterapkan.
                    </p>
                    <form @submit.prevent="applySelectedScenario">
                        <label class="scenario-confirm">
                            <input v-model="confirmed" type="checkbox" required>
                            Saya paham item anggaran dan catatan pembayaran saat ini akan diganti.
                        </label>
                        <button class="button button-primary" type="submit" :disabled="applyForm.processing || !confirmed">
                            {{ applyForm.processing ? 'Menerapkan…' : '✦ Terapkan ke anggaran' }}
                        </button>
                    </form>
                </aside>
            </section>

            <section class="compare-section">
                <div class="section-head">
                    <h2 class="section-title">Bandingkan skenario</h2>
                    <span class="small muted">Pilih hingga dua nominal</span>
                </div>
                <form class="toolbar" data-tour="scenario-compare" @submit.prevent="updateComparison">
                    <input type="hidden" name="scenario" :value="selectedScenario.id">
                    <select
                        v-for="(_, slot) in compareSelection"
                        :key="slot"
                        v-model="compareSelection[slot]"
                        class="filter-select"
                        aria-label="Pilih skenario pembanding"
                    >
                        <option v-for="scenario in scenarios" :key="scenario.id" :value="scenario.id">
                            {{ scenario.name }}
                        </option>
                    </select>
                    <button class="button button-quiet" type="submit">Bandingkan</button>
                </form>

                <template v-if="comparedScenarios.length">
                    <div class="compare-grid">
                        <article v-for="scenario in comparedScenarios" :key="scenario.id" class="compare-card">
                            <div class="tiny-label">SKENARIO</div>
                            <strong>{{ displayScenarioName(scenario) }}</strong>
                            <small>{{ scenario.items.length }} kategori · {{ formatMoney(scenario.amount) }}</small>
                        </article>
                    </div>

                    <div class="card card-pad compare-detail">
                        <div class="section-head">
                            <div>
                                <div class="tiny-label">PERBANDINGAN ALOKASI</div>
                                <h3 class="section-title">Rincian per kategori</h3>
                            </div>
                            <span class="small muted">{{ comparedScenarios.length }} skenario</span>
                        </div>

                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Kategori</th>
                                        <th v-for="scenario in comparedScenarios" :key="scenario.id">
                                            {{ displayScenarioName(scenario) }}
                                        </th>
                                        <th v-if="isPair">Selisih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="row in comparisonRows" :key="row.label">
                                        <td><strong>{{ row.label }}</strong></td>
                                        <td v-for="scenario in comparedScenarios" :key="scenario.id">
                                            {{ formatMoney(row.amounts[scenario.id] ?? 0) }}
                                        </td>
                                        <td v-if="isPair" :class="['compare-delta', deltaClass(rowDiff(row))]">
                                            {{ formatDiff(rowDiff(row)) }}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td><strong>Total alokasi</strong></td>
                                        <td v-for="scenario in comparedScenarios" :key="scenario.id">
                                            <strong>{{ formatMoney(scenario.amount) }}</strong>
                                        </td>
                                        <td v-if="isPair" :class="['compare-delta', deltaClass(totalDiff)]">
                                            <strong>{{ formatDiff(totalDiff) }}</strong>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <p v-if="isPair" class="compare-note">
                            Selisih dihitung dari kolom kedua dikurangi kolom pertama.
                        </p>
                        <p v-else class="compare-note">
                            Pilih dua skenario berbeda untuk melihat selisih tiap kategori.
                        </p>
                    </div>
                </template>
            </section>
        </template>

        <ProductWalkthrough
            ref="walkthroughRef"
            storage-key="scenarios-walkthrough-v1"
            :steps="walkthroughSteps"
            :auto-start="scenarios.length > 0"
        />
    </AppLayout>
</template>
