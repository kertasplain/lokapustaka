<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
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
});

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const totalPerpus = computed(() => Math.max(1, Number(props.publicStats?.total_perpustakaan ?? 0)));

const percentage = (val) => Math.round((Number(val ?? 0) / totalPerpus.value) * 100);

const maxKecamatanTotal = computed(() => {
    const totals = (props.publicStats?.semua_kecamatan ?? []).map((k) => Number(k.total ?? 0));
    return Math.max(1, ...totals);
});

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
            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl space-y-3">
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-teal-200 ring-1 ring-white/20">
                        {{ $page.props.siteSettings?.public_statistik_badge ?? 'Statistik Literasi Daerah' }}
                    </div>
                    <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight">
                        {{ $page.props.siteSettings?.public_statistik_title ?? 'Statistik Perpustakaan Kabupaten Magelang' }}
                    </h1>
                    <p class="text-sm sm:text-base text-blue-100 leading-relaxed">
                        {{ $page.props.siteSettings?.public_statistik_desc ?? `Gambaran lengkap sebaran perpustakaan, kelengkapan NPP, jenis kelembagaan, peringkat akreditasi, status TPBIS, SDM, dan koleksi di seluruh ${publicStats.kecamatan || 21} kecamatan.` }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 shrink-0">
                    <Link
                        :href="route('data-npp.index')"
                        class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-[#082558] shadow-md hover:bg-blue-50 transition"
                    >
                        {{ $page.props.siteSettings?.public_statistik_cta ?? 'Jelajahi Direktori Data NPP' }} &rarr;
                    </Link>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
            <!-- 8 Main KPIs -->
            <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-gradient-to-br from-[#0B3B8C] to-[#0D6E8A] text-white shadow-md p-5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-teal-200">Kunjungan Bulan Ini</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-white">{{ formatNumber(publicStats.kunjungan_bulan_ini) }}</div>
                    <div class="mt-1 text-[11px] text-blue-100">
                        {{ publicStats.periode_bulan_ini || 'Bulan berjalan' }} &middot; {{ formatNumber(publicStats.pelapor_bulan_ini) }} unit melapor
                    </div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">Total Perpustakaan</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(publicStats.total_perpustakaan) }}</div>
                    <div class="mt-1 text-[11px] text-slate-400">{{ publicStats.kecamatan || 21 }} kecamatan</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-emerald-600 dark:text-emerald-400">Terverifikasi NPP</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ formatNumber(publicStats.terverifikasi) }}</div>
                    <div class="mt-1 text-[11px] text-slate-400">{{ percentage(publicStats.terverifikasi) }}% dari total</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-amber-600 dark:text-amber-400">Total Anggota</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-amber-700 dark:text-amber-300">{{ formatNumber(publicStats.total_anggota) }}</div>
                    <div class="mt-1 text-[11px] text-slate-400">Terdaftar aktif</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-[#1352B8] dark:text-blue-400">Total Eksemplar</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-[#1352B8] dark:text-blue-300">{{ formatNumber(publicStats.total_koleksi) }}</div>
                    <div class="mt-1 text-[11px] text-slate-400">{{ formatNumber(publicStats.total_judul) }} judul</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                    <div class="text-[11px] font-bold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">Total Kunjungan / Bln</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-indigo-700 dark:text-indigo-300">{{ formatNumber(publicStats.total_kunjungan_bulanan) }}</div>
                    <div class="mt-1 text-[11px] text-slate-400">Akumulasi profil unit</div>
                </div>
                <Link
                    :href="route('data-npp.index', { badge: 'tpbis' })"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-teal-400 dark:hover:border-teal-500 shadow-sm p-5 transition"
                >
                    <div class="text-[11px] font-bold uppercase tracking-wide text-teal-600 dark:text-teal-400">Sudah TPBIS</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-teal-700 dark:text-teal-300">{{ formatNumber(publicStats.badge_tpbis) }}</div>
                    <div class="mt-1 text-[11px] text-teal-600 dark:text-teal-400 font-medium">Lihat data &rarr;</div>
                </Link>
                <Link
                    :href="route('data-npp.index', { badge: 'akreditasi' })"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-sky-400 dark:hover:border-sky-500 shadow-sm p-5 transition"
                >
                    <div class="text-[11px] font-bold uppercase tracking-wide text-sky-600 dark:text-sky-400">Sudah Akreditasi</div>
                    <div class="mt-2 text-2xl sm:text-3xl font-extrabold text-sky-700 dark:text-sky-300">{{ formatNumber(publicStats.badge_akreditasi) }}</div>
                    <div class="mt-1 text-[11px] text-sky-600 dark:text-sky-400 font-medium">Lihat data &rarr;</div>
                </Link>
            </section>

            <!-- Kelengkapan NPP & SDM -->
            <section class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-3">
                    <h2 class="text-sm font-bold text-[#082558] dark:text-white">Kelengkapan NPP Resmi</h2>
                    <div class="flex items-end justify-between gap-4">
                        <div>
                            <div class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ formatNumber(publicStats.dengan_npp_resmi) }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">Memiliki NPP Perpusnas</div>
                        </div>
                        <div class="text-right">
                            <div class="text-xl font-bold text-amber-600 dark:text-amber-400">{{ formatNumber(publicStats.tanpa_npp_resmi) }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">Menunggu NPP</div>
                        </div>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-amber-100 dark:bg-amber-950/60 overflow-hidden">
                        <div
                            class="h-full rounded-full bg-emerald-500 transition-all duration-500"
                            :style="{ width: `${percentage(publicStats.dengan_npp_resmi)}%` }"
                        />
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        {{ percentage(publicStats.dengan_npp_resmi) }}% perpustakaan telah memiliki NPP resmi.
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-3">
                    <h2 class="text-sm font-bold text-[#082558] dark:text-white">Sumber Daya Manusia</h2>
                    <div class="grid grid-cols-2 gap-4 pt-1">
                        <div class="rounded-xl bg-blue-50/70 dark:bg-blue-950/40 p-3.5">
                            <div class="text-2xl font-extrabold text-[#1352B8] dark:text-blue-300">{{ formatNumber(publicStats.total_pustakawan) }}</div>
                            <div class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">Pustakawan</div>
                        </div>
                        <div class="rounded-xl bg-teal-50/70 dark:bg-teal-950/40 p-3.5">
                            <div class="text-2xl font-extrabold text-teal-700 dark:text-teal-300">{{ formatNumber(publicStats.total_tenaga_teknis) }}</div>
                            <div class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">Tenaga Teknis</div>
                        </div>
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Total tenaga pengelola: <strong class="text-slate-800 dark:text-slate-200">{{ formatNumber(Number(publicStats.total_pustakawan) + Number(publicStats.total_tenaga_teknis)) }}</strong> orang.
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-3">
                    <h2 class="text-sm font-bold text-[#082558] dark:text-white">Aktivitas &amp; Antrean Verifikasi</h2>
                    <div class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                            <span class="text-slate-600 dark:text-slate-400">Kunjungan Bulan Ini{{ publicStats.periode_bulan_ini ? ` (${publicStats.periode_bulan_ini})` : '' }}</span>
                            <span class="font-extrabold text-[#1352B8] dark:text-blue-400">{{ formatNumber(publicStats.kunjungan_bulan_ini) }}</span>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                            <span class="text-slate-600 dark:text-slate-400">Anggota Baru Bulan Ini</span>
                            <span class="font-bold text-teal-700 dark:text-teal-400">{{ formatNumber(publicStats.anggota_baru_bulan_ini) }}</span>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                            <span class="text-slate-600 dark:text-slate-400">Menunggu Verifikasi</span>
                            <span class="font-bold text-amber-600 dark:text-amber-400">{{ formatNumber(publicStats.menunggu_verifikasi) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-600 dark:text-slate-400">Perlu Revisi</span>
                            <span class="font-bold text-rose-600 dark:text-rose-400">{{ formatNumber(publicStats.revisi) }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Breakdown per Jenis & per Akreditasi -->
            <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold text-[#082558] dark:text-white">{{ $page.props.siteSettings?.public_statistik_jenis_title ?? 'Berdasarkan Jenis Perpustakaan' }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $page.props.siteSettings?.public_statistik_jenis_desc ?? 'Klik kategori untuk membuka daftar di halaman Data NPP.' }}</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <Link
                            v-for="item in publicStats.per_jenis"
                            :key="item.value"
                            :href="route('data-npp.index', { jenis: item.value })"
                            class="block group"
                        >
                            <div class="flex items-center justify-between text-sm mb-1.5">
                                <span class="font-semibold text-slate-700 dark:text-slate-200 group-hover:text-[#1352B8] dark:group-hover:text-blue-400 transition">
                                    {{ item.label }}
                                </span>
                                <span class="font-bold text-slate-900 dark:text-white">
                                    {{ formatNumber(item.total) }}
                                    <span class="text-xs font-normal text-slate-400">({{ percentage(item.total) }}%)</span>
                                </span>
                            </div>
                            <div class="h-3 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="jenisBarClass(item.value)"
                                    :style="{ width: `${percentage(item.total)}%` }"
                                />
                            </div>
                        </Link>
                    </div>
                </div>

                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-5">
                    <div>
                        <h2 class="text-lg font-bold text-[#082558] dark:text-white">{{ $page.props.siteSettings?.public_statistik_akreditasi_title ?? 'Peringkat Akreditasi & Status TPBIS' }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $page.props.siteSettings?.public_statistik_akreditasi_desc ?? 'Distribusi peringkat akreditasi seluruh perpustakaan terdata.' }}</p>
                    </div>

                    <div class="space-y-4">
                        <Link
                            v-for="item in publicStats.per_akreditasi"
                            :key="item.value"
                            :href="route('data-npp.index', { akreditasi: item.value })"
                            class="block group"
                        >
                            <div class="flex items-center justify-between text-sm mb-1.5">
                                <span class="font-semibold text-slate-700 dark:text-slate-200 group-hover:text-[#1352B8] dark:group-hover:text-blue-400 transition">
                                    {{ item.label }}
                                </span>
                                <span class="font-bold text-slate-900 dark:text-white">
                                    {{ formatNumber(item.total) }}
                                    <span class="text-xs font-normal text-slate-400">({{ percentage(item.total) }}%)</span>
                                </span>
                            </div>
                            <div class="h-3 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="akreditasiBarClass(item.value)"
                                    :style="{ width: `${percentage(item.total)}%` }"
                                />
                            </div>
                        </Link>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-2">
                        <Link
                            :href="route('data-npp.index', { badge: 'tpbis' })"
                            class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 dark:bg-teal-950/60 ring-1 ring-inset ring-teal-600/20 px-3 py-1 text-xs font-semibold text-teal-700 dark:text-teal-300 hover:bg-teal-100 dark:hover:bg-teal-900/60 transition"
                        >
                            Sudah TPBIS: {{ formatNumber(publicStats.badge_tpbis) }}
                        </Link>
                        <Link
                            :href="route('data-npp.index', { badge: 'akreditasi' })"
                            class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 dark:bg-sky-950/60 ring-1 ring-inset ring-sky-600/20 px-3 py-1 text-xs font-semibold text-sky-700 dark:text-sky-300 hover:bg-sky-100 dark:hover:bg-sky-900/60 transition"
                        >
                            Sudah Akreditasi: {{ formatNumber(publicStats.badge_akreditasi) }}
                        </Link>
                    </div>
                </div>
            </section>

            <!-- Sebaran 21 Kecamatan -->
            <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-[#082558] dark:text-white">
                            {{ $page.props.siteSettings?.public_statistik_kecamatan_title ?? `Sebaran Perpustakaan di ${publicStats.semua_kecamatan?.length || 21} Kecamatan` }}
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $page.props.siteSettings?.public_statistik_kecamatan_desc ?? 'Rekapitulasi lengkap per kecamatan di Kabupaten Magelang. Klik baris atau tombol untuk memfilter direktori Data NPP.' }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/70">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-12">No</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kecamatan</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-56">Proporsi</th>
                                <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Total</th>
                                <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Terverifikasi</th>
                                <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">TPBIS</th>
                                <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Akreditasi</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr
                                v-for="(kec, idx) in publicStats.semua_kecamatan"
                                :key="kec.nama"
                                class="hover:bg-blue-50/40 dark:hover:bg-slate-800/40 transition"
                            >
                                <td class="px-5 py-3 text-xs text-slate-400">{{ idx + 1 }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white whitespace-nowrap">{{ kec.nama }}</td>
                                <td class="px-5 py-3">
                                    <div class="h-2.5 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-[#1352B8] dark:bg-blue-500"
                                            :style="{ width: `${Math.round((Number(kec.total) / maxKecamatanTotal) * 100)}%` }"
                                        />
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-center font-bold text-[#082558] dark:text-white">{{ formatNumber(kec.total) }}</td>
                                <td class="px-5 py-3 text-center font-semibold text-emerald-600 dark:text-emerald-400">{{ formatNumber(kec.terverifikasi) }}</td>
                                <td class="px-5 py-3 text-center font-semibold text-teal-600 dark:text-teal-400">{{ formatNumber(kec.tpbis) }}</td>
                                <td class="px-5 py-3 text-center font-semibold text-sky-600 dark:text-sky-400">{{ formatNumber(kec.akreditasi) }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <Link
                                        :href="route('data-npp.index', { kecamatan: kec.nama })"
                                        class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                    >
                                        Lihat Data &rarr;
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </PublicLayout>
</template>
