<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import LibraryBadges from '@/Components/LibraryBadges.vue';
import LibraryProfileModal from '@/Components/LibraryProfileModal.vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    publicStats: {
        type: Object,
        default: () => ({
            total_perpustakaan: 0,
            terverifikasi: 0,
            kecamatan: 21,
            dengan_npp_resmi: 0,
            tanpa_npp_resmi: 0,
        }),
    },
    directory: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            total: 0,
            from: null,
            to: null,
        }),
    },
    kecamatans: {
        type: Array,
        default: () => [],
    },
    desasByKecamatan: {
        type: Object,
        default: () => ({}),
    },
    jenisOptions: {
        type: Array,
        default: () => [],
    },
    akreditasiOptions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            kecamatan: '',
            desa: '',
            jenis: '',
            badge: '',
            akreditasi: '',
        }),
    },
});

const search = ref(props.filters?.search ?? '');
const kecamatan = ref(props.filters?.kecamatan ?? '');
const desa = ref(props.filters?.desa ?? '');
const jenis = ref(props.filters?.jenis ?? '');
const badge = ref(props.filters?.badge ?? '');
const akreditasi = ref(props.filters?.akreditasi ?? '');
const selectedLibrary = ref(null);

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const hasActiveFilters = computed(() =>
    Boolean(search.value || kecamatan.value || desa.value || jenis.value || badge.value || (badge.value === 'akreditasi' && akreditasi.value)),
);

const availableDesas = computed(() => {
    if (!kecamatan.value) {
        return [];
    }

    return props.desasByKecamatan?.[kecamatan.value] ?? [];
});

const accreditedPredikatOptions = computed(() =>
    (props.akreditasiOptions ?? []).filter((opt) => opt.value !== 'belum'),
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

watch(badge, (val) => {
    if (val !== 'akreditasi') {
        akreditasi.value = '';
    }
});

const onSearchInput = (event) => {
    const el = event.target;
    const start = el.selectionStart;
    const end = el.selectionEnd;
    const upper = el.value.toUpperCase();
    el.value = upper;
    search.value = upper;

    try {
        if (start !== null && end !== null) {
            el.setSelectionRange(start, end);
        }
    } catch {
        // Abaikan jika browser tidak mendukung setSelectionRange.
    }
};

const applyFilters = () => {
    router.get(
        route('data-npp.index'),
        {
            search: search.value || undefined,
            kecamatan: kecamatan.value || undefined,
            desa: desa.value || undefined,
            jenis: jenis.value || undefined,
            badge: badge.value || undefined,
            akreditasi: badge.value === 'akreditasi' && akreditasi.value ? akreditasi.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    search.value = '';
    kecamatan.value = '';
    desa.value = '';
    jenis.value = '';
    badge.value = '';
    akreditasi.value = '';
    applyFilters();
};
</script>

<template>
    <PublicLayout
        :title="$page.props.siteSettings?.public_npp_title ?? 'Direktori Data NPP Perpustakaan'"
        :can-login="canLogin"
        :can-register="canRegister"
        :kecamatan-count="publicStats.kecamatan || 21"
    >
        <!-- Hero Banner -->
        <section class="relative overflow-hidden bg-gradient-to-br from-[#061B40] via-[#0E3F91] to-[#0D6E8A] text-white">
            <div class="absolute inset-0 perpusnas-grid-bg opacity-60 pointer-events-none" />
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl space-y-3">
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-teal-200 ring-1 ring-white/20">
                        {{ $page.props.siteSettings?.public_npp_badge ?? 'Direktori Resmi' }} &middot; {{ formatNumber(publicStats.terverifikasi) }} Terverifikasi
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                        {{ $page.props.siteSettings?.public_npp_title ?? 'Direktori Data NPP Kabupaten Magelang' }}
                    </h1>
                    <p class="text-sm sm:text-base text-blue-100 leading-relaxed">
                        {{ $page.props.siteSettings?.public_npp_desc ?? 'Telusuri profil lengkap perpustakaan terverifikasi berdasarkan NPP, nama, alamat, kecamatan, jenis perpustakaan, status TPBIS/Akreditasi, serta peringkat akreditasi.' }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 shrink-0">
                    <Link
                        :href="route('statistik.index')"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/30 hover:bg-white/25 transition"
                    >
                        {{ $page.props.siteSettings?.public_npp_cta ?? 'Lihat Statistik Lengkap' }} &rarr;
                    </Link>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Search & Filter Card -->
            <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5 sm:p-6">
                <form class="grid grid-cols-1 md:grid-cols-12 gap-3" @submit.prevent="applyFilters">
                    <div class="md:col-span-4 relative">
                        <input
                            :value="search"
                            type="text"
                            :placeholder="$page.props.siteSettings?.public_npp_search_placeholder ?? 'Cari nama perpustakaan, NPP, desa, atau alamat...'"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:border-[#1352B8] focus:ring-[#1352B8] ps-10 py-2.5 uppercase"
                            @input="onSearchInput"
                        >
                        <svg class="size-4 text-slate-400 absolute left-3.5 top-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="md:col-span-2">
                        <select
                            v-model="kecamatan"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-sm text-slate-900 dark:text-white focus:border-[#1352B8] focus:ring-[#1352B8] py-2.5"
                        >
                            <option value="">Semua Kecamatan</option>
                            <option v-for="kec in kecamatans" :key="kec.id" :value="kec.nama">
                                {{ kec.nama }}
                            </option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <select
                            v-model="desa"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-sm text-slate-900 dark:text-white focus:border-[#1352B8] focus:ring-[#1352B8] py-2.5"
                        >
                            <option value="">Semua Desa / Kel.</option>
                            <template v-if="kecamatan">
                                <option v-for="d in availableDesas" :key="d.id" :value="d.nama">
                                    {{ d.nama }}{{ d.tipe === 'kelurahan' ? ' (KEL)' : '' }}
                                </option>
                            </template>
                            <template v-else>
                                <optgroup v-for="kec in kecamatans" :key="kec.id" :label="kec.nama">
                                    <option
                                        v-for="d in (desasByKecamatan[kec.nama] ?? [])"
                                        :key="d.id"
                                        :value="d.nama"
                                    >
                                        {{ d.nama }}{{ d.tipe === 'kelurahan' ? ' (KEL)' : '' }}
                                    </option>
                                </optgroup>
                            </template>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <select
                            v-model="jenis"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-sm text-slate-900 dark:text-white focus:border-[#1352B8] focus:ring-[#1352B8] py-2.5"
                        >
                            <option value="">Semua Jenis</option>
                            <option v-for="opt in jenisOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <select
                            v-model="badge"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-sm text-slate-900 dark:text-white focus:border-[#1352B8] focus:ring-[#1352B8] py-2.5"
                        >
                            <option value="">Semua Status TPBIS/Akreditasi</option>
                            <option value="tpbis">Sudah TPBIS</option>
                            <option value="akreditasi">Sudah Akreditasi</option>
                        </select>
                    </div>
                    <div v-if="badge === 'akreditasi'" class="md:col-span-3">
                        <select
                            v-model="akreditasi"
                            class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-sm text-slate-900 dark:text-white focus:border-[#1352B8] focus:ring-[#1352B8] py-2.5"
                        >
                            <option value="">Semua Predikat Akreditasi</option>
                            <option v-for="opt in accreditedPredikatOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div class="md:col-span-12 flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span v-if="search" class="rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-1 font-medium text-[#1352B8] dark:text-blue-300">
                                Kata kunci: "{{ search }}"
                            </span>
                            <span v-if="kecamatan" class="rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-1 font-medium text-[#1352B8] dark:text-blue-300">
                                Kec: {{ kecamatan }}
                            </span>
                            <span v-if="desa" class="rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-1 font-medium text-[#1352B8] dark:text-blue-300">
                                Desa/Kel: {{ desa }}
                            </span>
                            <span v-if="jenis" class="rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-1 font-medium text-[#1352B8] dark:text-blue-300">
                                Jenis: {{ jenisOptions.find(o => o.value === jenis)?.label ?? jenis }}
                            </span>
                            <span v-if="badge" class="rounded-full bg-teal-50 dark:bg-teal-950/60 px-2.5 py-1 font-medium text-teal-700 dark:text-teal-300 uppercase">
                                {{ badge === 'tpbis' ? 'Sudah TPBIS' : 'Sudah Akreditasi' }}
                            </span>
                            <span v-if="badge === 'akreditasi' && akreditasi" class="rounded-full bg-amber-50 dark:bg-amber-950/60 px-2.5 py-1 font-medium text-amber-700 dark:text-amber-300">
                                Predikat: {{ akreditasiOptions.find(o => o.value === akreditasi)?.label ?? akreditasi }}
                            </span>
                            <span v-if="!hasActiveFilters" class="text-slate-500 dark:text-slate-400">
                                {{ $page.props.siteSettings?.public_npp_filter_hint ?? 'Gunakan filter di atas untuk mempersempit daftar perpustakaan terverifikasi.' }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="rounded-lg border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                @click="resetFilters"
                            >
                                Reset Filter
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-[#1352B8] px-5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-[#0B3B8C] transition"
                            >
                                Cari Data
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Directory Table -->
            <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm font-bold text-[#082558] dark:text-white">
                        Hasil Pencarian: {{ formatNumber(directory.total ?? 0) }} Perpustakaan Terverifikasi
                    </div>
                    <div v-if="directory.total > 0" class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan {{ directory.from ?? 0 }}&ndash;{{ directory.to ?? 0 }} dari {{ formatNumber(directory.total ?? 0) }}
                    </div>
                </div>

                <div v-if="!directory.data || directory.data.length === 0" class="px-6 py-16 text-center">
                    <p class="text-sm font-medium text-slate-700 dark:text-slate-300">
                        {{ $page.props.siteSettings?.public_npp_empty_text ?? 'Tidak ditemukan perpustakaan terverifikasi yang sesuai dengan filter pencarian Anda.' }}
                    </p>
                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        class="mt-3 inline-flex items-center rounded-lg bg-[#1352B8] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0B3B8C] transition"
                        @click="resetFilters"
                    >
                        Tampilkan Semua Perpustakaan
                    </button>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/70">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">NPP</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama Perpustakaan &amp; Status</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Jenis</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Wilayah</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Akreditasi</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Koleksi / Anggota</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Profil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="item in directory.data" :key="item.id" class="hover:bg-blue-50/40 dark:hover:bg-slate-800/40 transition">
                                <td class="px-5 py-3.5 whitespace-nowrap font-mono text-xs font-semibold text-[#0B3B8C] dark:text-blue-300">
                                    {{ item.npp }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ item.nama }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 truncate max-w-md">{{ item.alamat }}</div>
                                    <div v-if="item.badge_tpbis || item.badge_akreditasi" class="mt-1.5">
                                        <LibraryBadges :tpbis="item.badge_tpbis" :tahun-tpbis="item.tahun_tpbis" :akreditasi="item.badge_akreditasi" :tahun-akreditasi="item.tahun_akreditasi" size="xs" />
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ item.jenis_label }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600 dark:text-slate-300">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ item.kecamatan || '-' }}</div>
                                    <div class="text-slate-400">{{ item.desa || '' }}</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    {{ item.akreditasi_label }}
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600 dark:text-slate-300">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">{{ formatNumber(item.jumlah_eksemplar_buku) }} eks</div>
                                    <div class="text-slate-400">{{ formatNumber(item.jumlah_anggota) }} anggota</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-3 py-1.5 text-xs font-semibold text-[#1352B8] dark:text-blue-300 hover:bg-[#1352B8] hover:text-white transition"
                                        @click="selectedLibrary = item"
                                    >
                                        Lihat Profil
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="directory.links && directory.links.length > 3" class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan {{ directory.from ?? 0 }}&ndash;{{ directory.to ?? 0 }} dari {{ formatNumber(directory.total ?? 0) }} data
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, index) in directory.links" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                preserve-state
                                class="px-3 py-1.5 text-xs font-medium rounded-lg border transition"
                                :class="link.active
                                    ? 'bg-[#1352B8] text-white border-[#1352B8]'
                                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="px-3 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </section>
        </div>

        <LibraryProfileModal :library="selectedLibrary" @close="selectedLibrary = null" />
    </PublicLayout>
</template>
