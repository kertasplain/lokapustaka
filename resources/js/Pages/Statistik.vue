<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import MagelangDistributionMap from '@/Components/MagelangDistributionMap.vue';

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
            menunggu_verifikasi: 0,
            revisi: 0,
            total_anggota: 0,
            total_koleksi: 0,
            total_judul: 0,
            total_kunjungan_bulanan: 0,
            periode_bulan_ini: '',
            kunjungan_bulan_ini: 0,
            pelapor_bulan_ini: 0,
            anggota_baru_bulan_ini: 0,
            total_pustakawan: 0,
            total_tenaga_teknis: 0,
            badge_tpbis: 0,
            badge_akreditasi: 0,
            dengan_npp_resmi: 0,
            tanpa_npp_resmi: 0,
            per_jenis: [],
            semua_kecamatan: [],
            per_akreditasi: [],
        }),
    },
    libraryPoints: {
        type: Array,
        default: () => [],
    },
    jenisOptions: {
        type: Array,
        default: () => [],
    },
});

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const totalPerpus = computed(() => Math.max(1, Number(props.publicStats?.total_perpustakaan ?? 0)));
const percentage = (val) => Math.round((Number(val ?? 0) / totalPerpus.value) * 100);

const totalSdm = computed(() =>
    Number(props.publicStats?.total_pustakawan ?? 0) + Number(props.publicStats?.total_tenaga_teknis ?? 0),
);
const pustakawanRatio = computed(() =>
    totalSdm.value > 0 ? Math.round((Number(props.publicStats?.total_pustakawan ?? 0) / totalSdm.value) * 100) : 50,
);

const akreditasiBarClass = (value) => {
    switch (value) {
        case 'A':
            return 'bg-emerald-500';
        case 'B':
            return 'bg-sky-500';
        case 'C':
            return 'bg-amber-500';
        default:
            return 'bg-slate-400 dark:bg-slate-500';
    }
};

const akreditasiBadgeClass = (value) => {
    switch (value) {
        case 'A':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/70 dark:text-emerald-300';
        case 'B':
            return 'bg-sky-100 text-sky-800 dark:bg-sky-950/70 dark:text-sky-300';
        case 'C':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-950/70 dark:text-amber-300';
        default:
            return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300';
    }
};

const jenisBarClass = (value) => {
    switch (value) {
        case 'umum':
            return 'bg-[#1352B8] dark:bg-blue-500';
        case 'sekolah':
            return 'bg-emerald-600 dark:bg-emerald-500';
        case 'perguruan_tinggi':
            return 'bg-amber-500';
        default:
            return 'bg-teal-600 dark:bg-teal-500';
    }
};

const jenisDotClass = (value) => {
    switch (value) {
        case 'umum':
            return 'bg-[#1352B8] dark:bg-blue-400';
        case 'sekolah':
            return 'bg-emerald-600 dark:bg-emerald-400';
        case 'perguruan_tinggi':
            return 'bg-amber-500';
        default:
            return 'bg-teal-600 dark:bg-teal-400';
    }
};
</script>

<template>
    <PublicLayout
        :title="$page.props.siteSettings?.public_statistik_title ?? 'Statistik Perpustakaan Kabupaten Magelang'"
        :can-login="canLogin"
        :can-register="canRegister"
        :kecamatan-count="publicStats.kecamatan || 21"
    >
        <!-- Hero Banner -->
        <section class="relative overflow-hidden bg-gradient-to-br from-[#061B40] via-[#0E3F91] to-[#0D6E8A] text-white">
            <div class="absolute inset-0 perpusnas-grid-bg opacity-60 pointer-events-none" />
            <div class="absolute -top-24 -right-24 size-80 rounded-full bg-teal-400/15 blur-3xl pointer-events-none" />
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl space-y-3">
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-teal-200 ring-1 ring-white/20">
                        {{ $page.props.siteSettings?.public_statistik_badge ?? 'Statistik Literasi Daerah' }}
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight uppercase">
                        {{ $page.props.siteSettings?.public_statistik_title ?? 'Statistik Perpustakaan Kabupaten Magelang' }}
                    </h1>
                    <p class="text-sm sm:text-base text-blue-100 leading-relaxed">
                        {{ $page.props.siteSettings?.public_statistik_desc ?? `Gambaran lengkap sebaran perpustakaan, kelengkapan NPP, jenis kelembagaan, peringkat akreditasi, status TPBIS, SDM, dan koleksi di seluruh ${publicStats.kecamatan || 21} kecamatan.` }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 shrink-0">
                    <a
                        href="#peta-sebaran"
                        class="inline-flex items-center gap-2 rounded-xl bg-white/15 ring-1 ring-white/30 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/25 transition"
                    >
                        <span>Peta Sebaran</span>
                        <span aria-hidden="true">&darr;</span>
                    </a>
                    <Link
                        :href="route('data-npp.index')"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-[#082558] shadow-md hover:bg-blue-50 transition"
                    >
                        {{ $page.props.siteSettings?.public_statistik_cta ?? 'Jelajahi Direktori Data NPP' }} &rarr;
                    </Link>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
            <!-- Executive KPI Overview (8 cards with icons) -->
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Row 1: Primary KPIs -->
                <div class="rounded-2xl bg-gradient-to-br from-[#0B3B8C] to-[#0D6E8A] text-white shadow-md p-5 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-teal-200">Kunjungan Bulan Ini</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-white">{{ formatNumber(publicStats.kunjungan_bulan_ini) }}</div>
                        <div class="mt-1.5 text-[11px] text-blue-100">
                            {{ publicStats.periode_bulan_ini || 'Bulan berjalan' }} &middot; {{ formatNumber(publicStats.pelapor_bulan_ini) }} unit melapor
                        </div>
                    </div>
                    <div class="size-10 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="size-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941" />
                        </svg>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Perpustakaan</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-[#082558] dark:text-white">{{ formatNumber(publicStats.total_perpustakaan) }}</div>
                        <div class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">{{ publicStats.kecamatan || 21 }} kecamatan terdata</div>
                    </div>
                    <div class="size-10 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 flex items-center justify-center shrink-0">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" />
                        </svg>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">Terverifikasi NPP</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300">{{ formatNumber(publicStats.terverifikasi) }}</div>
                        <div class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">{{ percentage(publicStats.terverifikasi) }}% dari total unit</div>
                    </div>
                    <div class="size-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-[#1352B8] dark:text-blue-400">Total Eksemplar</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-[#1352B8] dark:text-blue-300">{{ formatNumber(publicStats.total_koleksi) }}</div>
                        <div class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">{{ formatNumber(publicStats.total_judul) }} judul buku</div>
                    </div>
                    <div class="size-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                </div>

                <!-- Row 2: Secondary KPIs -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-amber-600 dark:text-amber-400">Total Anggota</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-amber-700 dark:text-amber-300">{{ formatNumber(publicStats.total_anggota) }}</div>
                        <div class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Terdaftar aktif</div>
                    </div>
                    <div class="size-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5 flex items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold text-indigo-600 dark:text-indigo-400">Kunjungan / Bulan</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-indigo-700 dark:text-indigo-300">{{ formatNumber(publicStats.total_kunjungan_bulanan) }}</div>
                        <div class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">Akumulasi profil unit</div>
                    </div>
                    <div class="size-10 rounded-xl bg-violet-50 dark:bg-violet-950/60 text-violet-600 dark:text-violet-300 flex items-center justify-center shrink-0">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </div>
                </div>

                <Link
                    :href="route('data-npp.index', { badge: 'tpbis' })"
                    class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-[#0E9F8B] dark:hover:border-teal-500 shadow-sm hover:shadow-md p-5 flex items-start justify-between gap-3 transition"
                >
                    <div>
                        <div class="text-xs font-semibold text-teal-600 dark:text-teal-400">Sudah TPBIS</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-teal-700 dark:text-teal-300">{{ formatNumber(publicStats.badge_tpbis) }}</div>
                        <div class="mt-1.5 text-[11px] font-semibold text-teal-600 dark:text-teal-400 group-hover:translate-x-0.5 transition-transform">Lihat data &rarr;</div>
                    </div>
                    <div class="size-10 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-[#0E9F8B] dark:text-teal-300 flex items-center justify-center shrink-0">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                        </svg>
                    </div>
                </Link>

                <Link
                    :href="route('data-npp.index', { badge: 'akreditasi' })"
                    class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-sky-500 dark:hover:border-sky-500 shadow-sm hover:shadow-md p-5 flex items-start justify-between gap-3 transition"
                >
                    <div>
                        <div class="text-xs font-semibold text-sky-600 dark:text-sky-400">Sudah Akreditasi</div>
                        <div class="mt-2 text-2xl sm:text-3xl font-extrabold tabular-nums text-sky-700 dark:text-sky-300">{{ formatNumber(publicStats.badge_akreditasi) }}</div>
                        <div class="mt-1.5 text-[11px] font-semibold text-sky-600 dark:text-sky-400 group-hover:translate-x-0.5 transition-transform">Lihat data &rarr;</div>
                    </div>
                    <div class="size-10 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-300 flex items-center justify-center shrink-0">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0" />
                        </svg>
                    </div>
                </Link>
            </section>

            <!-- Interactive Distribution Map of Kabupaten Magelang -->
            <MagelangDistributionMap
                :kecamatans="publicStats.semua_kecamatan"
                :total-perpustakaan="publicStats.total_perpustakaan"
                :library-points="libraryPoints"
                :jenis-options="jenisOptions"
            />

            <!-- Ringkasan Kualitas Data & SDM -->
            <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-extrabold text-[#082558] dark:text-white">Kelengkapan NPP Resmi</h2>
                        <span class="inline-flex rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                            {{ percentage(publicStats.dengan_npp_resmi) }}%
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/40 p-3.5">
                            <div class="text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300">{{ formatNumber(publicStats.dengan_npp_resmi) }}</div>
                            <div class="text-[11px] text-emerald-700/80 dark:text-emerald-400 mt-0.5 font-medium">NPP Resmi</div>
                        </div>
                        <div class="rounded-xl bg-amber-50/70 dark:bg-amber-950/40 p-3.5">
                            <div class="text-2xl font-extrabold tabular-nums text-amber-700 dark:text-amber-300">{{ formatNumber(publicStats.tanpa_npp_resmi) }}</div>
                            <div class="text-[11px] text-amber-700/80 dark:text-amber-400 mt-0.5 font-medium">Menunggu NPP</div>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="h-2.5 w-full rounded-full bg-amber-100 dark:bg-amber-950/60 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all duration-500"
                                :style="{ width: `${percentage(publicStats.dengan_npp_resmi)}%` }"
                            />
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Persentase unit yang telah memiliki NPP resmi Perpusnas RI.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 flex flex-col justify-between gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-extrabold text-[#082558] dark:text-white">Sumber Daya Manusia</h2>
                        <span class="inline-flex rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-0.5 text-[11px] font-bold text-[#1352B8] dark:text-blue-300">
                            {{ formatNumber(totalSdm) }} orang
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-blue-50/70 dark:bg-blue-950/40 p-3.5">
                            <div class="text-2xl font-extrabold tabular-nums text-[#1352B8] dark:text-blue-300">{{ formatNumber(publicStats.total_pustakawan) }}</div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5 font-medium">Pustakawan</div>
                        </div>
                        <div class="rounded-xl bg-teal-50/70 dark:bg-teal-950/40 p-3.5">
                            <div class="text-2xl font-extrabold tabular-nums text-teal-700 dark:text-teal-300">{{ formatNumber(publicStats.total_tenaga_teknis) }}</div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5 font-medium">Tenaga Teknis</div>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="h-2.5 w-full rounded-full bg-teal-500 overflow-hidden flex">
                            <div
                                class="h-full bg-[#1352B8] transition-all duration-500"
                                :style="{ width: `${pustakawanRatio}%` }"
                            />
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Komposisi: {{ pustakawanRatio }}% pustakawan &middot; {{ 100 - pustakawanRatio }}% tenaga teknis.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-3.5">
                    <h2 class="text-sm font-extrabold text-[#082558] dark:text-white">Aktivitas &amp; Antrean Verifikasi</h2>
                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">Kunjungan Bulan Ini</span>
                            <span class="inline-flex rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-0.5 font-extrabold tabular-nums text-[#1352B8] dark:text-blue-300">
                                {{ formatNumber(publicStats.kunjungan_bulan_ini) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">Anggota Baru Bulan Ini</span>
                            <span class="inline-flex rounded-full bg-teal-50 dark:bg-teal-950/60 px-2.5 py-0.5 font-extrabold tabular-nums text-teal-700 dark:text-teal-300">
                                {{ formatNumber(publicStats.anggota_baru_bulan_ini) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">Menunggu Verifikasi</span>
                            <span class="inline-flex rounded-full bg-amber-50 dark:bg-amber-950/60 px-2.5 py-0.5 font-extrabold tabular-nums text-amber-700 dark:text-amber-300">
                                {{ formatNumber(publicStats.menunggu_verifikasi) }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-slate-600 dark:text-slate-400 font-medium">Perlu Revisi</span>
                            <span class="inline-flex rounded-full bg-rose-50 dark:bg-rose-950/60 px-2.5 py-0.5 font-extrabold tabular-nums text-rose-700 dark:text-rose-300">
                                {{ formatNumber(publicStats.revisi) }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Breakdown per Jenis & per Akreditasi -->
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-5">
                    <div>
                        <h2 class="text-lg font-extrabold text-[#082558] dark:text-white">{{ $page.props.siteSettings?.public_statistik_jenis_title ?? 'Berdasarkan Jenis Perpustakaan' }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $page.props.siteSettings?.public_statistik_jenis_desc ?? 'Klik kategori untuk membuka daftar di halaman Data NPP.' }}</p>
                    </div>

                    <div class="space-y-3">
                        <Link
                            v-for="item in publicStats.per_jenis"
                            :key="item.value"
                            :href="route('data-npp.index', { jenis: item.value })"
                            class="block group rounded-xl border border-slate-200/70 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/30 hover:bg-blue-50/40 dark:hover:bg-slate-800/60 hover:border-[#1352B8]/40 p-3.5 transition"
                        >
                            <div class="flex items-center justify-between text-sm mb-2">
                                <span class="flex items-center gap-2 font-semibold text-slate-800 dark:text-slate-200 group-hover:text-[#1352B8] dark:group-hover:text-blue-400 transition">
                                    <span class="size-2.5 rounded-full shrink-0" :class="jenisDotClass(item.value)" />
                                    <span>{{ item.label }}</span>
                                </span>
                                <span class="flex items-center gap-2 font-extrabold tabular-nums text-slate-900 dark:text-white">
                                    <span>{{ formatNumber(item.total) }}</span>
                                    <span class="text-xs font-medium text-slate-400">({{ percentage(item.total) }}%)</span>
                                    <span class="text-xs text-[#1352B8] dark:text-blue-400 opacity-0 group-hover:opacity-100 transition-opacity">&rarr;</span>
                                </span>
                            </div>
                            <div class="h-2.5 w-full rounded-full bg-slate-200/70 dark:bg-slate-700/70 overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="jenisBarClass(item.value)"
                                    :style="{ width: `${percentage(item.total)}%` }"
                                />
                            </div>
                        </Link>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 flex flex-col justify-between gap-5">
                    <div class="space-y-5">
                        <div>
                            <h2 class="text-lg font-extrabold text-[#082558] dark:text-white">{{ $page.props.siteSettings?.public_statistik_akreditasi_title ?? 'Peringkat Akreditasi & Status TPBIS' }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $page.props.siteSettings?.public_statistik_akreditasi_desc ?? 'Distribusi peringkat akreditasi seluruh perpustakaan terdata.' }}</p>
                        </div>

                        <div class="space-y-3">
                            <Link
                                v-for="item in publicStats.per_akreditasi"
                                :key="item.value"
                                :href="route('data-npp.index', { akreditasi: item.value })"
                                class="block group rounded-xl border border-slate-200/70 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/30 hover:bg-blue-50/40 dark:hover:bg-slate-800/60 hover:border-[#1352B8]/40 p-3.5 transition"
                            >
                                <div class="flex items-center justify-between text-sm mb-2">
                                    <span class="flex items-center gap-2.5 font-semibold text-slate-800 dark:text-slate-200 group-hover:text-[#1352B8] dark:group-hover:text-blue-400 transition">
                                        <span class="inline-flex size-6 items-center justify-center rounded-lg text-xs font-extrabold shrink-0" :class="akreditasiBadgeClass(item.value)">
                                            {{ item.value }}
                                        </span>
                                        <span>{{ item.label }}</span>
                                    </span>
                                    <span class="flex items-center gap-2 font-extrabold tabular-nums text-slate-900 dark:text-white">
                                        <span>{{ formatNumber(item.total) }}</span>
                                        <span class="text-xs font-medium text-slate-400">({{ percentage(item.total) }}%)</span>
                                        <span class="text-xs text-[#1352B8] dark:text-blue-400 opacity-0 group-hover:opacity-100 transition-opacity">&rarr;</span>
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-slate-200/70 dark:bg-slate-700/70 overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="akreditasiBarClass(item.value)"
                                        :style="{ width: `${percentage(item.total)}%` }"
                                    />
                                </div>
                            </Link>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                        <Link
                            :href="route('data-npp.index', { badge: 'tpbis' })"
                            class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 dark:bg-teal-950/60 ring-1 ring-inset ring-teal-600/20 px-3.5 py-1.5 text-xs font-bold text-teal-700 dark:text-teal-300 hover:bg-teal-100 dark:hover:bg-teal-900/60 transition"
                        >
                            Sudah TPBIS: {{ formatNumber(publicStats.badge_tpbis) }}
                        </Link>
                        <Link
                            :href="route('data-npp.index', { badge: 'akreditasi' })"
                            class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 dark:bg-sky-950/60 ring-1 ring-inset ring-sky-600/20 px-3.5 py-1.5 text-xs font-bold text-sky-700 dark:text-sky-300 hover:bg-sky-100 dark:hover:bg-sky-900/60 transition"
                        >
                            Sudah Akreditasi: {{ formatNumber(publicStats.badge_akreditasi) }}
                        </Link>
                    </div>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
