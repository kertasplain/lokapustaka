<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatPaginationLabel } from '@/utils/pagination';

const props = defineProps({
    perpustakaans: Object,
    filters: Object,
    kecamatans: Array,
    desasByKecamatan: {
        type: Object,
        default: () => ({}),
    },
    statusOptions: Array,
    jenisOptions: Array,
    exportUrl: String,
});

const search = ref(props.filters?.search ?? '');
const kecamatan = ref(props.filters?.kecamatan ?? '');
const desa = ref(props.filters?.desa ?? '');
const status = ref(props.filters?.status ?? '');
const jenis = ref(props.filters?.jenis ?? '');
const badge = ref(props.filters?.badge ?? '');

const availableDesas = computed(() => {
    if (!kecamatan.value) {
        return [];
    }

    return props.desasByKecamatan?.[kecamatan.value] ?? [];
});

const hasActiveFilters = computed(() =>
    Boolean(search.value || kecamatan.value || desa.value || status.value || jenis.value || badge.value),
);

watch(kecamatan, (newKec) => {
    if (!newKec) {
        return;
    }

    const list = props.desasByKecamatan?.[newKec] ?? [];
    if (desa.value && !list.some((item) => item.nama === desa.value)) {
        desa.value = '';
    }
});

const applyFilters = () => {
    router.get(
        route('superadmin.perpustakaan.index'),
        {
            search: search.value || undefined,
            kecamatan: kecamatan.value || undefined,
            desa: desa.value || undefined,
            status: status.value || undefined,
            jenis: jenis.value || undefined,
            badge: badge.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    search.value = '';
    kecamatan.value = '';
    desa.value = '';
    status.value = '';
    jenis.value = '';
    badge.value = '';
    applyFilters();
};

const statusBadgeClass = (value) => {
    switch (value) {
        case 'verified':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30';
        case 'pending':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30';
        case 'revision':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-500/30';
        case 'suspended':
            return 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20 dark:bg-purple-950/60 dark:text-purple-300 dark:ring-purple-500/30';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-600/30';
    }
};
</script>

<template>
    <AppLayout title="Direktori Perpustakaan">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Direktori Perpustakaan
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Kabupaten Magelang, Jawa Tengah &middot; Kelola seluruh data perpustakaan, TPBIS, dan akreditasi.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        :href="exportUrl"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/50 px-3.5 py-2 text-xs font-bold text-emerald-800 dark:text-emerald-200 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Export CSV</span>
                    </a>
                    <Link
                        :href="route('superadmin.perpustakaan.create')"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Tambah Perpustakaan</span>
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Message -->
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ $page.props.flash.success }}
                </div>

                <!-- 12-Column Filter Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                    <form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end" @submit.prevent="applyFilters">
                        <div class="lg:col-span-4">
                            <label for="dir_search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                Pencarian
                            </label>
                            <TextInput
                                id="dir_search"
                                v-model="search"
                                type="text"
                                placeholder="Cari NPP, nama, atau desa/kelurahan..."
                                class="block w-full rounded-xl"
                            />
                        </div>

                        <div class="lg:col-span-2">
                            <label for="dir_kecamatan" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                Kecamatan
                            </label>
                            <select
                                id="dir_kecamatan"
                                v-model="kecamatan"
                                class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                @change="applyFilters"
                            >
                                <option value="">Semua Kecamatan</option>
                                <option v-for="kec in kecamatans" :key="kec.id" :value="kec.nama">{{ kec.nama }}</option>
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <label for="dir_desa" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                Desa / Kelurahan
                            </label>
                            <select
                                id="dir_desa"
                                v-model="desa"
                                class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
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

                        <div class="lg:col-span-2">
                            <label for="dir_status" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                Status
                            </label>
                            <select
                                id="dir_status"
                                v-model="status"
                                class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                @change="applyFilters"
                            >
                                <option value="">Semua Status</option>
                                <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <label for="dir_jenis" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                Jenis
                            </label>
                            <select
                                id="dir_jenis"
                                v-model="jenis"
                                class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                @change="applyFilters"
                            >
                                <option value="">Semua Jenis</option>
                                <option v-for="option in jenisOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </div>

                        <div class="lg:col-span-3">
                            <label for="dir_badge" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                TPBIS / Akreditasi
                            </label>
                            <select
                                id="dir_badge"
                                v-model="badge"
                                class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                @change="applyFilters"
                            >
                                <option value="">Semua Status TPBIS/Akreditasi</option>
                                <option value="tpbis">Sudah TPBIS</option>
                                <option value="akreditasi">Sudah Akreditasi</option>
                            </select>
                        </div>

                        <div class="lg:col-span-9 flex flex-wrap items-center justify-between gap-3 pt-1">
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                Total data ditemukan: <span class="font-bold text-[#082558] dark:text-white">{{ Number(perpustakaans.total ?? perpustakaans.data.length).toLocaleString('id-ID') }}</span> perpustakaan
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    v-if="hasActiveFilters"
                                    type="button"
                                    class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                                    @click="resetFilters"
                                >
                                    Reset Filter
                                </button>
                                <button
                                    type="submit"
                                    class="rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                                >
                                    Terapkan Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Table Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div v-if="!perpustakaans.data || perpustakaans.data.length === 0" class="px-6 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Tidak ada data perpustakaan yang sesuai filter.</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Coba reset filter atau tambahkan perpustakaan baru.</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50/90 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">NPP</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama Perpustakaan</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Wilayah</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Jenis</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                                    <th class="px-5 py-3 text-right text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="item in perpustakaans.data" :key="item.id" class="hover:bg-blue-50/30 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex rounded-md bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 font-mono text-xs font-bold text-[#1352B8] dark:text-blue-300">
                                            {{ item.npp }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ item.nama }}</div>
                                        <div v-if="item.pengelola_nama" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ item.pengelola_nama }}</div>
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
                                    <td class="px-4 py-3.5 text-slate-700 dark:text-slate-300">
                                        <div class="font-medium">{{ item.kecamatan || '-' }}</div>
                                        <div v-if="item.desa" class="text-xs text-slate-500 dark:text-slate-400">{{ item.desa }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-medium text-slate-700 dark:text-slate-300">
                                            {{ item.jenis_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusBadgeClass(item.status)">
                                            {{ item.status_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <Link
                                                :href="route('superadmin.perpustakaan.show', item.id)"
                                                class="rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50/70 dark:bg-blue-950/40 px-2.5 py-1.5 text-xs font-semibold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition"
                                            >
                                                Detail
                                            </Link>
                                            <Link
                                                :href="route('superadmin.perpustakaan.edit', item.id)"
                                                class="rounded-lg border border-amber-300 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/40 px-2.5 py-1.5 text-xs font-semibold text-amber-700 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/50 transition"
                                            >
                                                Edit
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="perpustakaans.links && perpustakaans.links.length > 3"
                        class="px-5 py-3.5 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs"
                    >
                        <div class="text-slate-500 dark:text-slate-400">
                            Menampilkan <span class="font-semibold text-slate-700 dark:text-slate-200">{{ perpustakaans.from ?? 0 }}&ndash;{{ perpustakaans.to ?? 0 }}</span> dari <span class="font-semibold text-slate-700 dark:text-slate-200">{{ perpustakaans.total ?? 0 }}</span> perpustakaan
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, index) in perpustakaans.links" :key="index">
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
            </div>
        </div>
    </AppLayout>
</template>
