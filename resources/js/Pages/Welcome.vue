<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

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
            kecamatan: 0,
            menunggu_verifikasi: 0,
            total_anggota: 0,
            total_koleksi: 0,
            badge_tpbis: 0,
            badge_akreditasi: 0,
            per_jenis: [],
            per_kecamatan: [],
        }),
    },
    kecamatans: {
        type: Array,
        default: () => [],
    },
    jenisOptions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            kecamatan: '',
            jenis: '',
            badge: '',
        }),
    },
});

const search = ref(props.filters?.search ?? '');
const kecamatan = ref(props.filters?.kecamatan ?? '');
const jenis = ref(props.filters?.jenis ?? '');
const badge = ref(props.filters?.badge ?? '');

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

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

const goToDirectory = () => {
    router.get(route('data-npp.index'), {
        search: search.value || undefined,
        kecamatan: kecamatan.value || undefined,
        jenis: jenis.value || undefined,
        badge: badge.value || undefined,
    });
};
</script>

<template>
    <PublicLayout
        :title="$page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kabupaten Magelang'"
        :can-login="canLogin"
        :can-register="canRegister"
        :kecamatan-count="publicStats.kecamatan || 21"
    >
        <!-- Hero Section -->
        <section class="relative overflow-hidden bg-gradient-to-br from-[#061B40] via-[#0E3F91] to-[#0D6E8A] text-white">
            <div class="absolute inset-0 perpusnas-grid-bg opacity-70 pointer-events-none" />
            <div class="absolute -top-24 -right-24 size-96 rounded-full bg-teal-400/15 blur-3xl pointer-events-none" />
            <div class="absolute -bottom-24 -left-24 size-96 rounded-full bg-blue-400/15 blur-3xl pointer-events-none" />

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-24 sm:pt-16 sm:pb-28 space-y-8">
                <div class="max-w-3xl space-y-4">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 backdrop-blur px-3.5 py-1 text-xs font-semibold text-blue-50 ring-1 ring-white/25">
                        {{ $page.props.siteSettings?.hero_badge ?? 'DISPUSPA KABUPATEN MAGELANG — PROVINSI JAWA TENGAH' }}
                    </span>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight text-white">
                        {{ $page.props.siteSettings?.hero_title ?? 'DATABASE & VERIFIKASI DIREKTORI PERPUSTAKAAN KABUPATEN MAGELANG' }}
                    </h1>

                    <p class="text-base sm:text-lg text-blue-100 leading-relaxed max-w-2xl">
                        {{ $page.props.siteSettings?.hero_description ?? 'Platform pendataan mandiri berbasis Nomor Pokok Perpustakaan (NPP) untuk seluruh perpustakaan di 21 kecamatan se-Kabupaten Magelang dengan verifikasi oleh Bidang Perpustakaan DISPUSPA.' }}
                    </p>

                    <div v-if="!$page.props.auth?.user" class="flex flex-wrap items-center gap-3 pt-1">
                        <a
                            v-if="$page.props.authFeatures?.google_enabled === true"
                            :href="route('auth.google.redirect')"
                            class="inline-flex items-center gap-2.5 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-[#082558] shadow-md hover:bg-blue-50 transition"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                            </svg>
                            <span>{{ $page.props.siteSettings?.public_hero_cta_google ?? 'Masuk / Daftar Mitra (Google)' }}</span>
                        </a>
                        <template v-else>
                            <a
                                :href="route('login')"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-[#082558] shadow-md hover:bg-blue-50 transition"
                            >
                                <span>{{ $page.props.siteSettings?.public_hero_cta_login ?? 'Masuk ke Portal' }}</span>
                            </a>
                            <a
                                v-if="canRegister"
                                :href="route('register')"
                                class="inline-flex items-center gap-2 rounded-xl bg-teal-500/90 px-5 py-2.5 text-sm font-semibold text-white shadow-md hover:bg-teal-500 transition"
                            >
                                <span>{{ $page.props.siteSettings?.public_btn_daftar ?? 'Daftar Mitra' }}</span>
                            </a>
                        </template>
                        <Link
                            :href="route('data-npp.index')"
                            class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/30 hover:bg-white/25 transition"
                        >
                            {{ $page.props.siteSettings?.public_hero_cta_directory ?? 'Jelajahi Data NPP' }} &rarr;
                        </Link>
                    </div>
                </div>

                <!-- Quick Search Card (Routes to /data-npp) -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 shadow-2xl p-5 sm:p-6 text-slate-900 dark:text-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-[#082558] dark:text-white">
                                {{ $page.props.siteSettings?.public_search_title ?? 'Temukan Perpustakaan di Kabupaten Magelang' }}
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $page.props.siteSettings?.public_search_subtitle ?? 'Pencarian cepat akan membuka hasil lengkap pada halaman Direktori Data NPP.' }}
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 dark:bg-blue-950/60 px-2.5 py-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                            {{ formatNumber(publicStats.terverifikasi) }} Terverifikasi
                        </span>
                    </div>

                    <form class="grid grid-cols-1 md:grid-cols-12 gap-3" @submit.prevent="goToDirectory">
                        <div class="md:col-span-4 relative">
                            <input
                                :value="search"
                                type="text"
                                :placeholder="$page.props.siteSettings?.public_search_placeholder ?? 'Cari nama perpustakaan, NPP, atau alamat...'"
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
                        <div class="md:col-span-2">
                            <button
                                type="submit"
                                class="w-full rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition"
                            >
                                {{ $page.props.siteSettings?.public_search_button ?? 'Cari NPP' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Overlapping KPI Strip -->
        <section class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 z-10">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-lg p-5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Perpustakaan</div>
                    <div class="mt-2 text-3xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(publicStats.total_perpustakaan) }}</div>
                    <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Di {{ publicStats.kecamatan || 21 }} kecamatan</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-lg p-5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-emerald-600 dark:text-emerald-400">Terverifikasi NPP</div>
                    <div class="mt-2 text-3xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ formatNumber(publicStats.terverifikasi) }}</div>
                    <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tampil di direktori publik</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-lg p-5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-[#1352B8] dark:text-blue-400">Total Koleksi</div>
                    <div class="mt-2 text-3xl font-extrabold text-[#1352B8] dark:text-blue-300">{{ formatNumber(publicStats.total_koleksi) }}</div>
                    <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Eksemplar buku terdata</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-lg p-5">
                    <div class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">Total Anggota</div>
                    <div class="mt-2 text-3xl font-extrabold text-amber-700 dark:text-amber-300">{{ formatNumber(publicStats.total_anggota) }}</div>
                    <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">Anggota perpustakaan aktif</div>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">
            <!-- 2 Dedicated Page Feature Cards -->
            <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <Link
                    :href="route('statistik.index')"
                    class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-[#1352B8] dark:hover:border-blue-500 shadow-sm hover:shadow-xl p-7 transition flex flex-col justify-between gap-6"
                >
                    <div class="space-y-3">
                        <div class="size-12 rounded-xl bg-blue-100 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 flex items-center justify-center">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                            </svg>
                        </div>
                        <h2 class="text-xl font-extrabold text-[#082558] dark:text-white group-hover:text-[#1352B8] dark:group-hover:text-blue-400 transition">
                            {{ $page.props.siteSettings?.public_feature_statistik_title ?? 'Statistik Perpustakaan' }}
                        </h2>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ $page.props.siteSettings?.public_feature_statistik_desc ?? `Lihat grafik & tabel sebaran lengkap per jenis perpustakaan, peringkat akreditasi, status TPBIS, SDM, dan seluruh ${publicStats.kecamatan || 21} kecamatan.` }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-800 text-xs">
                        <span class="text-slate-500 dark:text-slate-400">
                            TPBIS: <strong class="text-teal-700 dark:text-teal-400">{{ formatNumber(publicStats.badge_tpbis) }}</strong> &middot;
                            Akreditasi: <strong class="text-sky-700 dark:text-sky-400">{{ formatNumber(publicStats.badge_akreditasi) }}</strong>
                        </span>
                        <span class="font-bold text-[#1352B8] dark:text-blue-400 group-hover:translate-x-1 transition-transform">
                            {{ $page.props.siteSettings?.public_feature_statistik_cta ?? 'Buka Statistik' }} &rarr;
                        </span>
                    </div>
                </Link>

                <Link
                    :href="route('data-npp.index')"
                    class="group rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-teal-500 dark:hover:border-teal-500 shadow-sm hover:shadow-xl p-7 transition flex flex-col justify-between gap-6"
                >
                    <div class="space-y-3">
                        <div class="size-12 rounded-xl bg-teal-100 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 flex items-center justify-center">
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                            </svg>
                        </div>
                        <h2 class="text-xl font-extrabold text-[#082558] dark:text-white group-hover:text-teal-700 dark:group-hover:text-teal-400 transition">
                            {{ $page.props.siteSettings?.public_feature_npp_title ?? 'Direktori Data NPP' }}
                        </h2>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ $page.props.siteSettings?.public_feature_npp_desc ?? 'Telusuri direktori perpustakaan terverifikasi dengan pencarian kata kunci, filter kecamatan, jenis, status TPBIS, peringkat akreditasi, dan profil lengkap.' }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-800 text-xs">
                        <span class="text-slate-500 dark:text-slate-400">
                            Terverifikasi: <strong class="text-emerald-700 dark:text-emerald-400">{{ formatNumber(publicStats.terverifikasi) }}</strong> unit
                        </span>
                        <span class="font-bold text-teal-700 dark:text-teal-400 group-hover:translate-x-1 transition-transform">
                            {{ $page.props.siteSettings?.public_feature_npp_cta ?? 'Buka Data NPP' }} &rarr;
                        </span>
                    </div>
                </Link>
            </section>

            <!-- Alur Pendataan -->
            <section class="space-y-6">
                <div class="text-center max-w-2xl mx-auto">
                    <h2 class="text-2xl font-extrabold text-[#082558] dark:text-white">{{ $page.props.siteSettings?.public_alur_title ?? 'Alur Pendataan & Verifikasi NPP' }}</h2>
                    <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">
                        {{ $page.props.siteSettings?.public_alur_subtitle ?? 'Proses terpadu sesuai standar pendataan Perpustakaan Nasional RI untuk seluruh unit perpustakaan di Kabupaten Magelang.' }}
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm">
                        <div class="size-10 rounded-xl bg-blue-100 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 font-extrabold flex items-center justify-center">01</div>
                        <h3 class="mt-4 font-bold text-slate-900 dark:text-white">{{ $page.props.siteSettings?.public_alur_1_title ?? 'Pendaftaran Mandiri Mitra' }}</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ $page.props.siteSettings?.public_alur_1_desc ?? 'Pengelola mendaftar secara mandiri atau masuk menggunakan akun Google, melengkapi NPP 15–16 karakter, data pengelola, koleksi, anggota, dan mengunggah SK Pendirian.' }}
                        </p>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm">
                        <div class="size-10 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-extrabold flex items-center justify-center">02</div>
                        <h3 class="mt-4 font-bold text-slate-900 dark:text-white">{{ $page.props.siteSettings?.public_alur_2_title ?? 'Verifikasi, TPBIS & Akreditasi' }}</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ $page.props.siteSettings?.public_alur_2_desc ?? 'Admin Bidang Perpustakaan DISPUSPA memeriksa kelayakan dokumen serta mencatat status Sudah TPBIS dan Sudah Akreditasi beserta tahunnya.' }}
                        </p>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-6 shadow-sm">
                        <div class="size-10 rounded-xl bg-teal-100 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 font-extrabold flex items-center justify-center">03</div>
                        <h3 class="mt-4 font-bold text-slate-900 dark:text-white">{{ $page.props.siteSettings?.public_alur_3_title ?? 'Pembaruan & Rekap Bulanan' }}</h3>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ $page.props.siteSettings?.public_alur_3_desc ?? 'Mitra memperbarui profil koleksi, anggota, serta menginput rekap jumlah kunjungan setiap 1 bulan sekali untuk pelaporan daerah.' }}
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
