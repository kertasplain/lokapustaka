<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatPaginationLabel } from '@/utils/pagination';

const props = defineProps({
    perpustakaans: Object,
    filters: Object,
    statusOptions: Array,
    statusCounts: {
        type: Object,
        default: () => ({
            pending: 0,
            revision: 0,
            verified: 0,
            suspended: 0,
            semua: 0,
        }),
    },
    jenisOptions: Array,
    kecamatans: Array,
    desasByKecamatan: {
        type: Object,
        default: () => ({}),
    },
    wilayah: {
        type: String,
        default: 'Kabupaten Magelang, Jawa Tengah',
    },
});

const search = ref(props.filters?.search ?? '');
const status = ref(props.filters?.status ?? 'pending');
const jenis = ref(props.filters?.jenis ?? '');
const kecamatan = ref(props.filters?.kecamatan ?? '');
const desa = ref(props.filters?.desa ?? '');
const badge = ref(props.filters?.badge ?? '');

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const availableDesas = computed(() => {
    if (!kecamatan.value) {
        return [];
    }

    return props.desasByKecamatan?.[kecamatan.value] ?? [];
});

watch(kecamatan, (newKec) => {
    if (!newKec) {
        return;
    }

    const list = props.desasByKecamatan?.[newKec] ?? [];
    if (desa.value && !list.some((item) => item.nama === desa.value)) {
        desa.value = '';
    }
});

const statusTabs = computed(() => [
    {
        value: 'pending',
        label: 'Menunggu Verifikasi',
        count: props.statusCounts?.pending ?? 0,
        activeClass: 'bg-amber-500 text-white border-amber-500 shadow-sm',
        badgeClass: 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300',
    },
    {
        value: 'revision',
        label: 'Perlu Revisi',
        count: props.statusCounts?.revision ?? 0,
        activeClass: 'bg-rose-600 text-white border-rose-600 shadow-sm',
        badgeClass: 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-300',
    },
    {
        value: 'verified',
        label: 'Terverifikasi',
        count: props.statusCounts?.verified ?? 0,
        activeClass: 'bg-emerald-600 text-white border-emerald-600 shadow-sm',
        badgeClass: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300',
    },
    {
        value: 'suspended',
        label: 'Ditangguhkan',
        count: props.statusCounts?.suspended ?? 0,
        activeClass: 'bg-purple-600 text-white border-purple-600 shadow-sm',
        badgeClass: 'bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300',
    },
    {
        value: 'semua',
        label: 'Semua Pengajuan',
        count: props.statusCounts?.semua ?? 0,
        activeClass: 'bg-[#1352B8] text-white border-[#1352B8] shadow-sm',
        badgeClass: 'bg-blue-100 text-[#1352B8] dark:bg-blue-900/50 dark:text-blue-300',
    },
]);

const hasActiveFilters = computed(() =>
    Boolean(search.value || jenis.value || kecamatan.value || desa.value || badge.value || status.value !== 'pending'),
);

const applyFilters = () => {
    router.get(
        route('bidang.verifikasi.index'),
        {
            search: search.value || undefined,
            status: status.value || 'pending',
            jenis: jenis.value || undefined,
            kecamatan: kecamatan.value || undefined,
            desa: desa.value || undefined,
            badge: badge.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const selectStatusTab = (nextStatus) => {
    status.value = nextStatus;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    status.value = 'pending';
    jenis.value = '';
    kecamatan.value = '';
    desa.value = '';
    badge.value = '';
    applyFilters();
};

const statusBadgeClass = (value) => {
    switch (value) {
        case 'verified':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'pending':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300';
        case 'revision':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';
        case 'suspended':
            return 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20 dark:bg-purple-950/60 dark:text-purple-300';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300';
    }
};
</script>

<template>
    <AppLayout title="Antrean Verifikasi Direktori Perpustakaan">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Antrean Verifikasi Direktori Perpustakaan
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Tinjau kelengkapan pengajuan NPP serta tetapkan status TPBIS &amp; Akreditasi unit perpustakaan.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-3 py-1 text-xs font-semibold text-[#1352B8] dark:text-blue-300">
                    <span class="size-1.5 rounded-full bg-[#0E9F8B]" />
                    {{ wilayah }}
                </span>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ $page.props.flash.success }}
                </div>

                <!-- Status Queue Tabs -->
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.value"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-bold transition"
                        :class="status === tab.value
                            ? tab.activeClass
                            : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        @click="selectStatusTab(tab.value)"
                    >
                        <span>{{ tab.label }}</span>
                        <span
                            class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-[10px] font-extrabold tabular-nums"
                            :class="status === tab.value ? 'bg-white/25 text-white' : tab.badgeClass"
                        >
                            {{ formatNumber(tab.count) }}
                        </span>
                    </button>
                </div>

                <!-- Responsive Filter Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4 sm:p-5">
                    <form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3" @submit.prevent="applyFilters">
                        <div class="sm:col-span-2 lg:col-span-5">
                            <label for="verif-search" class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">
                                Pencarian
                            </label>
                            <TextInput
                                id="verif-search"
                                v-model="search"
                                type="text"
                                placeholder="Cari NPP, nama perpustakaan, desa, kecamatan..."
                                class="w-full"
                            />
                        </div>

                        <div class="lg:col-span-3">
                            <label for="verif-kecamatan" class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">
                                Kecamatan
                            </label>
                            <select
                                id="verif-kecamatan"
                                v-model="kecamatan"
                                class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Kecamatan</option>
                                <option v-for="kec in kecamatans" :key="kec.id" :value="kec.nama">
                                    {{ kec.nama }}
                                </option>
                            </select>
                        </div>

                        <div class="lg:col-span-4">
                            <label for="verif-desa" class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">
                                Desa / Kelurahan
                            </label>
                            <select
                                id="verif-desa"
                                v-model="desa"
                                class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Desa / Kel.</option>
                                <template v-if="kecamatan">
                                    <option v-for="d in availableDesas" :key="d.id" :value="d.nama">
                                        {{ d.nama }}{{ d.tipe === 'kelurahan' ? ' (KEL)' : '' }}
                                    </option>
                                </template>
                                <template v-else>
                                    <optgroup v-for="kec in kecamatans" :key="kec.id" :label="kec.nama">
                                        <option v-for="d in (desasByKecamatan[kec.nama] ?? [])" :key="d.id" :value="d.nama">
                                            {{ d.nama }}{{ d.tipe === 'kelurahan' ? ' (KEL)' : '' }}
                                        </option>
                                    </optgroup>
                                </template>
                            </select>
                        </div>

                        <div class="lg:col-span-4">
                            <label for="verif-jenis" class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">
                                Jenis Perpustakaan
                            </label>
                            <select
                                id="verif-jenis"
                                v-model="jenis"
                                class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Jenis</option>
                                <option v-for="option in jenisOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <div class="lg:col-span-4">
                            <label for="verif-badge" class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 mb-1">
                                Status TPBIS / Akreditasi
                            </label>
                            <select
                                id="verif-badge"
                                v-model="badge"
                                class="w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] text-sm"
                                @change="applyFilters"
                            >
                                <option value="">Semua Status</option>
                                <option value="tpbis">Sudah TPBIS</option>
                                <option value="akreditasi">Sudah Akreditasi</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2 lg:col-span-4 flex items-end justify-end gap-2">
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="inline-flex justify-center items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                            <button
                                type="submit"
                                class="inline-flex justify-center items-center rounded-lg bg-[#1352B8] px-5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0B3B8C] transition"
                            >
                                Terapkan Filter
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Table Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-[#082558] dark:text-white">
                            Daftar Pengajuan
                        </h3>
                        <span class="text-xs text-slate-500 dark:text-slate-400">
                            <template v-if="perpustakaans.total > 0">
                                Menampilkan <strong>{{ perpustakaans.from }}&ndash;{{ perpustakaans.to }}</strong> dari <strong>{{ formatNumber(perpustakaans.total) }}</strong> pengajuan
                            </template>
                            <template v-else>
                                0 pengajuan
                            </template>
                        </span>
                    </div>

                    <div v-if="perpustakaans.data.length === 0" class="px-6 py-12 text-center space-y-2">
                        <div class="text-sm font-semibold text-slate-700 dark:text-slate-300">
                            Tidak ada pengajuan perpustakaan yang sesuai filter.
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Coba pilih tab status lain atau reset filter pencarian Anda.
                        </p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-5 py-3">Perpustakaan &amp; NPP</th>
                                    <th class="px-4 py-3">Wilayah</th>
                                    <th class="px-4 py-3">Jenis</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Diperbarui</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                                <tr
                                    v-for="item in perpustakaans.data"
                                    :key="item.id"
                                    class="hover:bg-blue-50/40 dark:hover:bg-slate-800/50 transition"
                                >
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white leading-snug">
                                            {{ item.nama }}
                                        </div>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs">
                                            <span class="font-mono font-semibold text-[#1352B8] dark:text-blue-400">{{ item.npp }}</span>
                                            <span v-if="item.pengelola_nama" class="text-slate-500 dark:text-slate-400">{{ item.pengelola_nama }}</span>
                                        </div>
                                        <div v-if="item.badge_tpbis || item.badge_akreditasi" class="mt-1.5 flex flex-wrap gap-1.5">
                                            <span
                                                v-if="item.badge_tpbis"
                                                class="inline-flex rounded-full bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300 px-2 py-0.5 text-[10px] font-bold"
                                            >
                                                SUDAH TPBIS<template v-if="item.tahun_tpbis"> ({{ item.tahun_tpbis }})</template>
                                            </span>
                                            <span
                                                v-if="item.badge_akreditasi"
                                                class="inline-flex rounded-full bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300 px-2 py-0.5 text-[10px] font-bold"
                                            >
                                                SUDAH AKREDITASI<template v-if="item.tahun_akreditasi"> ({{ item.tahun_akreditasi }})</template>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">{{ item.kecamatan || '-' }}</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ item.desa || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 align-top whitespace-nowrap text-slate-700 dark:text-slate-300">
                                        {{ item.jenis_label }}
                                    </td>
                                    <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold" :class="statusBadgeClass(item.status)">
                                            {{ item.status_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 align-top whitespace-nowrap text-xs text-slate-500 dark:text-slate-400">
                                        {{ item.updated_at }}
                                    </td>
                                    <td class="px-5 py-3.5 align-top whitespace-nowrap text-right">
                                        <Link
                                            :href="route('bidang.verifikasi.show', item.id)"
                                            class="inline-flex items-center gap-1 rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-3 py-1.5 text-xs font-bold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition"
                                        >
                                            <span>Periksa</span>
                                            <span aria-hidden="true">&rarr;</span>
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="perpustakaans.links && perpustakaans.links.length > 3"
                        class="px-5 py-3.5 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs"
                    >
                        <div class="text-slate-500 dark:text-slate-400">
                            Halaman {{ perpustakaans.current_page }} dari {{ perpustakaans.last_page }}
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, index) in perpustakaans.links" :key="index">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-scroll
                                    class="px-2.5 py-1 rounded-lg font-semibold transition"
                                    :class="link.active
                                        ? 'bg-[#1352B8] text-white'
                                        : 'border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                >
                                    {{ formatPaginationLabel(link.label) }}
                                </Link>
                                <span
                                    v-else
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                >
                                    {{ formatPaginationLabel(link.label) }}
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
