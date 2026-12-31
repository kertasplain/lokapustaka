<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatPaginationLabel } from '@/utils/pagination';

const props = defineProps({
    kecamatans: Object,
    kecamatanOptions: {
        type: Array,
        default: () => [],
    },
    groupedDesas: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            total_kecamatan: 0,
            total_desa: 0,
            total_kelurahan: 0,
        }),
    },
    filters: Object,
    wilayah: {
        type: String,
        default: 'Kabupaten Magelang, Jawa Tengah',
    },
});

const activeTab = ref(props.filters?.tab === 'kecamatan' ? 'kecamatan' : 'desa');
const search = ref(props.filters?.search ?? '');
const desaSearch = ref(props.filters?.desa_search ?? '');
const filterKecamatanId = ref(props.filters?.kecamatan_id ?? '');

const expandedKecamatanIds = ref(
    new Set(
        props.filters?.kecamatan_id
            ? [Number(props.filters.kecamatan_id)]
            : props.groupedDesas.slice(0, 3).map((g) => g.id),
    ),
);

const showKecModal = ref(false);
const editingKecId = ref(null);
const deletingKec = ref(null);
const kecForm = useForm({
    kode: '',
    nama: '',
});

const showDesaModal = ref(false);
const editingDesaId = ref(null);
const deletingDesa = ref(null);
const desaForm = useForm({
    kecamatan_id: props.filters?.kecamatan_id ?? (props.kecamatanOptions?.[0]?.id ?? ''),
    kode: '',
    nama: '',
    tipe: 'desa',
});

const hasDesaFilters = computed(() => Boolean(filterKecamatanId.value || desaSearch.value));

const toggleGroup = (id) => {
    const next = new Set(expandedKecamatanIds.value);
    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }
    expandedKecamatanIds.value = next;
};

const expandAll = () => {
    expandedKecamatanIds.value = new Set(props.groupedDesas.map((g) => g.id));
};

const collapseAll = () => {
    expandedKecamatanIds.value = new Set();
};

const applyKecFilters = () => {
    router.get(
        route('superadmin.wilayah.index'),
        {
            tab: 'kecamatan',
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const applyDesaFilters = () => {
    router.get(
        route('superadmin.wilayah.index'),
        {
            tab: 'desa',
            kecamatan_id: filterKecamatanId.value || undefined,
            desa_search: desaSearch.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
            onSuccess: () => {
                if (filterKecamatanId.value || desaSearch.value) {
                    expandAll();
                }
            },
        },
    );
};

const resetDesaFilters = () => {
    filterKecamatanId.value = '';
    desaSearch.value = '';
    applyDesaFilters();
};

const openCreateKecModal = () => {
    editingKecId.value = null;
    kecForm.reset();
    kecForm.clearErrors();
    showKecModal.value = true;
};

const openEditKecModal = (kec) => {
    editingKecId.value = kec.id;
    kecForm.kode = kec.kode;
    kecForm.nama = kec.nama;
    kecForm.clearErrors();
    showKecModal.value = true;
};

const closeKecModal = () => {
    showKecModal.value = false;
    editingKecId.value = null;
    kecForm.reset();
    kecForm.clearErrors();
};

const submitKecForm = () => {
    if (editingKecId.value) {
        kecForm.put(route('superadmin.wilayah.kecamatan.update', editingKecId.value), {
            preserveScroll: true,
            onSuccess: closeKecModal,
        });
        return;
    }

    kecForm.post(route('superadmin.wilayah.kecamatan.store'), {
        preserveScroll: true,
        onSuccess: closeKecModal,
    });
};

const confirmDeleteKecamatan = () => {
    if (!deletingKec.value) {
        return;
    }

    router.delete(route('superadmin.wilayah.kecamatan.destroy', deletingKec.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingKec.value = null;
        },
    });
};

const openCreateDesaModal = (prefillKecamatanId = null) => {
    editingDesaId.value = null;
    desaForm.reset('kode', 'nama');
    desaForm.kecamatan_id = prefillKecamatanId ?? props.filters?.kecamatan_id ?? (props.kecamatanOptions?.[0]?.id ?? '');
    desaForm.tipe = 'desa';
    desaForm.clearErrors();
    showDesaModal.value = true;
};

const openEditDesaModal = (desa) => {
    editingDesaId.value = desa.id;
    desaForm.kecamatan_id = desa.kecamatan_id;
    desaForm.kode = desa.kode;
    desaForm.nama = desa.nama;
    desaForm.tipe = desa.tipe;
    desaForm.clearErrors();
    showDesaModal.value = true;
};

const closeDesaModal = () => {
    showDesaModal.value = false;
    editingDesaId.value = null;
    desaForm.reset('kode', 'nama');
    desaForm.tipe = 'desa';
    desaForm.clearErrors();
};

const submitDesaForm = () => {
    if (editingDesaId.value) {
        desaForm.put(route('superadmin.wilayah.desa.update', editingDesaId.value), {
            preserveScroll: true,
            onSuccess: closeDesaModal,
        });
        return;
    }

    desaForm.post(route('superadmin.wilayah.desa.store'), {
        preserveScroll: true,
        onSuccess: () => {
            expandedKecamatanIds.value = new Set([...expandedKecamatanIds.value, Number(desaForm.kecamatan_id)]);
            closeDesaModal();
        },
    });
};

const confirmDeleteDesa = () => {
    if (!deletingDesa.value) {
        return;
    }

    router.delete(route('superadmin.wilayah.desa.destroy', deletingDesa.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingDesa.value = null;
        },
    });
};
</script>

<template>
    <AppLayout title="Master Wilayah & Desa Kabupaten Magelang">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                            Master Wilayah &amp; Desa
                        </h2>
                        <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                            {{ wilayah }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Kelola referensi kecamatan, desa, dan kelurahan untuk pendataan perpustakaan se-Kabupaten Magelang.
                    </p>
                </div>
                <button
                    v-if="activeTab === 'desa'"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                    @click="openCreateDesaModal()"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Desa / Kel.</span>
                </button>
                <button
                    v-else
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                    @click="openCreateKecModal"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Kecamatan</span>
                </button>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Messages -->
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200"
                >
                    {{ $page.props.flash.error }}
                </div>

                <!-- Summary KPI Strip -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Kecamatan</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#082558] dark:text-white">{{ summary.total_kecamatan }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Desa</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ summary.total_desa }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Kelurahan</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#0E9F8B] dark:text-teal-400">{{ summary.total_kelurahan }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-[#0E9F8B] dark:text-teal-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Segmented Tab Switcher -->
                <div class="inline-flex flex-wrap gap-1.5 rounded-2xl bg-slate-100/90 dark:bg-slate-800/80 p-1.5 border border-slate-200/70 dark:border-slate-700/70">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition"
                        :class="activeTab === 'desa'
                            ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm'
                            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        @click="activeTab = 'desa'"
                    >
                        <span>Master Desa / Kelurahan</span>
                        <span class="inline-flex items-center justify-center rounded-full bg-slate-200/80 dark:bg-slate-700 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:text-slate-200">
                            {{ summary.total_desa + summary.total_kelurahan }}
                        </span>
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition"
                        :class="activeTab === 'kecamatan'
                            ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm'
                            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                        @click="activeTab = 'kecamatan'"
                    >
                        <span>Master Kecamatan</span>
                        <span class="inline-flex items-center justify-center rounded-full bg-slate-200/80 dark:bg-slate-700 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:text-slate-200">
                            {{ summary.total_kecamatan }}
                        </span>
                    </button>
                </div>

                <!-- TAB: MASTER DESA GROUPED PER KECAMATAN -->
                <template v-if="activeTab === 'desa'">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4 sm:p-5 flex flex-col lg:flex-row gap-3 lg:items-end lg:justify-between">
                        <form class="flex flex-col sm:flex-row sm:items-end gap-3 w-full lg:flex-1" @submit.prevent="applyDesaFilters">
                            <div class="w-full sm:w-56">
                                <label for="filter_kec_desa" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                    Kecamatan
                                </label>
                                <select
                                    id="filter_kec_desa"
                                    v-model="filterKecamatanId"
                                    class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                    @change="applyDesaFilters"
                                >
                                    <option value="">Semua Kecamatan ({{ summary.total_kecamatan }})</option>
                                    <option v-for="kec in kecamatanOptions" :key="kec.id" :value="kec.id">{{ kec.nama }}</option>
                                </select>
                            </div>
                            <div class="w-full sm:flex-1">
                                <label for="filter_search_desa" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                    Pencarian Desa / Kelurahan
                                </label>
                                <TextInput
                                    id="filter_search_desa"
                                    v-model="desaSearch"
                                    type="text"
                                    :uppercase="false"
                                    placeholder="Cari nama atau kode desa/kelurahan..."
                                    class="block w-full rounded-xl"
                                />
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="submit"
                                    class="rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                                >
                                    Cari
                                </button>
                                <button
                                    v-if="hasDesaFilters"
                                    type="button"
                                    class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                                    @click="resetDesaFilters"
                                >
                                    Reset
                                </button>
                            </div>
                        </form>
                        <div class="flex items-center gap-2 text-xs shrink-0 pb-1">
                            <button type="button" class="font-bold text-[#1352B8] dark:text-blue-400 hover:underline" @click="expandAll">Buka Semua</button>
                            <span class="text-slate-300 dark:text-slate-700">|</span>
                            <button type="button" class="font-semibold text-slate-500 dark:text-slate-400 hover:underline" @click="collapseAll">Tutup Semua</button>
                        </div>
                    </div>

                    <!-- Grouped Cards per Kecamatan -->
                    <div v-if="groupedDesas.length === 0" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-12 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Tidak ada desa/kelurahan yang sesuai pencarian.</p>
                        <button
                            v-if="hasDesaFilters"
                            type="button"
                            class="mt-2 text-xs font-bold text-[#1352B8] dark:text-blue-400 hover:underline"
                            @click="resetDesaFilters"
                        >
                            Reset filter
                        </button>
                    </div>
                    <div v-else class="space-y-4">
                        <div
                            v-for="group in groupedDesas"
                            :key="group.id"
                            class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                        >
                            <div
                                class="px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 bg-slate-50/90 dark:bg-slate-800/60 hover:bg-blue-50/40 dark:hover:bg-slate-800 transition cursor-pointer"
                                role="button"
                                tabindex="0"
                                @click="toggleGroup(group.id)"
                                @keydown.enter.prevent="toggleGroup(group.id)"
                                @keydown.space.prevent="toggleGroup(group.id)"
                            >
                                <div class="flex items-center gap-3">
                                    <span class="font-mono text-xs font-bold rounded-md bg-blue-50 text-[#1352B8] dark:bg-blue-950/70 dark:text-blue-300 px-2 py-0.5">
                                        {{ group.kode }}
                                    </span>
                                    <span class="font-bold text-slate-900 dark:text-white">Kecamatan {{ group.nama }}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-full bg-blue-50 text-[#1352B8] ring-1 ring-inset ring-blue-600/20 dark:bg-blue-950/60 dark:text-blue-300 px-2.5 py-0.5 font-semibold">
                                        {{ group.total_desa }} Desa
                                    </span>
                                    <span
                                        v-if="group.total_kelurahan > 0"
                                        class="rounded-full bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300 px-2.5 py-0.5 font-semibold"
                                    >
                                        {{ group.total_kelurahan }} Kelurahan
                                    </span>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-blue-200 dark:border-blue-800 bg-white dark:bg-slate-900 px-2.5 py-1 text-[11px] font-bold text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-blue-950/60 transition"
                                        @click.stop="openCreateDesaModal(group.id)"
                                    >
                                        <span>+ Tambah Desa</span>
                                    </button>
                                    <svg
                                        class="size-4 text-slate-400 transition-transform"
                                        :class="{ 'rotate-180': expandedKecamatanIds.has(group.id) }"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke-width="2"
                                        stroke="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </div>
                            </div>

                            <div v-if="expandedKecamatanIds.has(group.id)" class="overflow-x-auto border-t border-slate-200/80 dark:border-slate-800">
                                <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                                    <thead class="bg-white dark:bg-slate-900">
                                        <tr>
                                            <th class="px-5 py-2.5 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kode</th>
                                            <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama Desa / Kelurahan</th>
                                            <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tipe</th>
                                            <th class="px-4 py-2.5 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Perpustakaan</th>
                                            <th class="px-5 py-2.5 text-right text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="desa in group.desas" :key="desa.id" class="hover:bg-blue-50/30 dark:hover:bg-slate-800/30 transition">
                                            <td class="px-5 py-2.5 font-mono text-xs text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ desa.kode }}</td>
                                            <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-white">{{ desa.nama }}</td>
                                            <td class="px-4 py-2.5 whitespace-nowrap">
                                                <span
                                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset"
                                                    :class="desa.tipe === 'kelurahan'
                                                        ? 'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300'
                                                        : 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300'"
                                                >
                                                    {{ desa.tipe === 'kelurahan' ? 'Kelurahan' : 'Desa' }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5 text-center">
                                                <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                                                    {{ desa.perpustakaans_count }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-2.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                                        @click="openEditDesaModal(desa)"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50/70 dark:bg-rose-950/40 px-2.5 py-1 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition"
                                                        @click="deletingDesa = desa"
                                                    >
                                                        Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- TAB: MASTER KECAMATAN -->
                <template v-else>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800">
                            <form class="flex flex-col sm:flex-row gap-3" @submit.prevent="applyKecFilters">
                                <TextInput
                                    v-model="search"
                                    type="text"
                                    :uppercase="false"
                                    placeholder="Cari kode atau nama kecamatan..."
                                    class="w-full sm:flex-1 rounded-xl"
                                />
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="submit"
                                        class="rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                                    >
                                        Cari
                                    </button>
                                    <button
                                        v-if="search"
                                        type="button"
                                        class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                                        @click="search = ''; applyKecFilters()"
                                    >
                                        Reset
                                    </button>
                                </div>
                            </form>
                        </div>

                        <div v-if="!kecamatans.data || kecamatans.data.length === 0" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Tidak ada kecamatan yang sesuai pencarian.</p>
                        </div>

                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                                <thead class="bg-slate-50/90 dark:bg-slate-800/70">
                                    <tr>
                                        <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kode</th>
                                        <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama Kecamatan</th>
                                        <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Desa / Kel.</th>
                                        <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Perpustakaan</th>
                                        <th class="px-5 py-3 text-right text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <tr v-for="kec in kecamatans.data" :key="kec.id" class="hover:bg-blue-50/30 dark:hover:bg-slate-800/40 transition">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <span class="inline-flex rounded-md bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 font-mono text-xs font-bold text-[#1352B8] dark:text-blue-300">
                                                {{ kec.kode }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-white">{{ kec.nama }}</td>
                                        <td class="px-4 py-3.5 text-center">
                                            <span class="inline-flex items-center rounded-full bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300 px-2.5 py-0.5 text-xs font-bold">
                                                {{ kec.desas_count ?? 0 }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 text-center">
                                            <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                                                {{ kec.perpustakaans_count }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                                    @click="openEditKecModal(kec)"
                                                >
                                                    Edit
                                                </button>
                                                <button
                                                    type="button"
                                                    class="rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50/70 dark:bg-rose-950/40 px-2.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition"
                                                    @click="deletingKec = kec"
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="kecamatans.links && kecamatans.links.length > 3"
                            class="px-5 py-3.5 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs"
                        >
                            <div class="text-slate-500 dark:text-slate-400">
                                Menampilkan <span class="font-semibold text-slate-700 dark:text-slate-200">{{ kecamatans.from ?? 0 }}&ndash;{{ kecamatans.to ?? 0 }}</span> dari <span class="font-semibold text-slate-700 dark:text-slate-200">{{ kecamatans.total ?? 0 }}</span> kecamatan
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <template v-for="(link, index) in kecamatans.links" :key="index">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        preserve-scroll
                                        class="px-3 py-1.5 rounded-lg border font-semibold transition"
                                        :class="link.active
                                            ? 'bg-[#1352B8] text-white border-[#1352B8]'
                                            : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                    >
                                        {{ formatPaginationLabel(link.label) }}
                                    </Link>
                                    <span
                                        v-else
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                    >
                                        {{ formatPaginationLabel(link.label) }}
                                    </span>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- Create / Edit Desa Modal -->
        <DialogModal :show="showDesaModal" max-width="lg" @close="closeDesaModal">
            <template #title>
                {{ editingDesaId ? `Edit Desa/Kelurahan: ${desaForm.nama}` : 'Tambah Desa / Kelurahan Baru' }}
            </template>

            <template #content>
                <form id="desa-form" class="space-y-4" @submit.prevent="submitDesaForm">
                    <div>
                        <InputLabel for="desa_kecamatan" value="Kecamatan *" />
                        <select
                            id="desa_kecamatan"
                            v-model="desaForm.kecamatan_id"
                            class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                            required
                        >
                            <option v-for="kec in kecamatanOptions" :key="kec.id" :value="kec.id">{{ kec.nama }}</option>
                        </select>
                        <InputError :message="desaForm.errors.kecamatan_id" class="mt-1" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="desa_kode" value="Kode *" />
                            <TextInput
                                id="desa_kode"
                                v-model="desaForm.kode"
                                type="text"
                                :uppercase="false"
                                class="mt-1 block w-full rounded-xl font-mono"
                                placeholder="3308082099"
                                required
                            />
                            <InputError :message="desaForm.errors.kode" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="desa_tipe" value="Tipe *" />
                            <select
                                id="desa_tipe"
                                v-model="desaForm.tipe"
                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                            >
                                <option value="desa">Desa</option>
                                <option value="kelurahan">Kelurahan</option>
                            </select>
                            <InputError :message="desaForm.errors.tipe" class="mt-1" />
                        </div>
                    </div>
                    <div>
                        <InputLabel for="desa_nama" value="Nama Desa / Kelurahan *" />
                        <TextInput
                            id="desa_nama"
                            v-model="desaForm.nama"
                            type="text"
                            class="mt-1 block w-full rounded-xl"
                            placeholder="Contoh: Sawitan"
                            required
                        />
                        <InputError :message="desaForm.errors.nama" class="mt-1" />
                    </div>
                </form>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="closeDesaModal">Batal</SecondaryButton>
                <PrimaryButton
                    type="submit"
                    form="desa-form"
                    class="ms-3"
                    :class="{ 'opacity-25': desaForm.processing }"
                    :disabled="desaForm.processing"
                >
                    {{ editingDesaId ? 'Simpan Perubahan' : 'Tambah Desa / Kel.' }}
                </PrimaryButton>
            </template>
        </DialogModal>

        <!-- Create / Edit Kecamatan Modal -->
        <DialogModal :show="showKecModal" max-width="lg" @close="closeKecModal">
            <template #title>
                {{ editingKecId ? `Edit Kecamatan: ${kecForm.nama}` : 'Tambah Kecamatan Baru' }}
            </template>

            <template #content>
                <form id="kec-form" class="space-y-4" @submit.prevent="submitKecForm">
                    <div>
                        <InputLabel for="kec_kode" value="Kode *" />
                        <TextInput
                            id="kec_kode"
                            v-model="kecForm.kode"
                            type="text"
                            :uppercase="false"
                            class="mt-1 block w-full rounded-xl font-mono"
                            placeholder="330822"
                            required
                        />
                        <InputError :message="kecForm.errors.kode" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="kec_nama" value="Nama Kecamatan *" />
                        <TextInput
                            id="kec_nama"
                            v-model="kecForm.nama"
                            type="text"
                            class="mt-1 block w-full rounded-xl"
                            placeholder="Contoh: Mungkid"
                            required
                        />
                        <InputError :message="kecForm.errors.nama" class="mt-1" />
                    </div>
                </form>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="closeKecModal">Batal</SecondaryButton>
                <PrimaryButton
                    type="submit"
                    form="kec-form"
                    class="ms-3"
                    :class="{ 'opacity-25': kecForm.processing }"
                    :disabled="kecForm.processing"
                >
                    {{ editingKecId ? 'Simpan Perubahan' : 'Tambah Kecamatan' }}
                </PrimaryButton>
            </template>
        </DialogModal>

        <!-- Delete Desa Confirmation Modal -->
        <ConfirmationModal :show="Boolean(deletingDesa)" @close="deletingDesa = null">
            <template #title>
                Hapus {{ deletingDesa?.tipe === 'kelurahan' ? 'Kelurahan' : 'Desa' }}
            </template>
            <template #content>
                Apakah Anda yakin ingin menghapus {{ deletingDesa?.tipe === 'kelurahan' ? 'kelurahan' : 'desa' }} <strong>{{ deletingDesa?.nama }}</strong> (<span class="font-mono">{{ deletingDesa?.kode }}</span>)?
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="deletingDesa = null">Batal</SecondaryButton>
                <DangerButton type="button" class="ms-3" @click="confirmDeleteDesa">Hapus</DangerButton>
            </template>
        </ConfirmationModal>

        <!-- Delete Kecamatan Confirmation Modal -->
        <ConfirmationModal :show="Boolean(deletingKec)" @close="deletingKec = null">
            <template #title>
                Hapus Kecamatan
            </template>
            <template #content>
                Apakah Anda yakin ingin menghapus kecamatan <strong>{{ deletingKec?.nama }}</strong> (<span class="font-mono">{{ deletingKec?.kode }}</span>)?
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="deletingKec = null">Batal</SecondaryButton>
                <DangerButton type="button" class="ms-3" @click="confirmDeleteKecamatan">Hapus</DangerButton>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
