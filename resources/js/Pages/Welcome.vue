<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';

defineProps({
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
            provinsi: 0,
            kabupaten: 0,
        }),
    },
});
</script>

<template>
    <div class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-indigo-50/70 dark:from-gray-950 dark:via-gray-900 dark:to-slate-900 text-gray-800 dark:text-gray-100">
        <Head title="SITEMO NPP — Database Perpustakaan Berbasis NPP" />

        <!-- Top Navbar -->
        <header class="sticky top-0 z-20 border-b border-gray-200/70 dark:border-gray-800 bg-white/80 dark:bg-gray-900/80 backdrop-blur">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <Link href="/" class="flex items-center gap-3">
                    <ApplicationMark class="size-9 rounded-lg shadow-sm" />
                    <div>
                        <div class="font-bold text-base leading-tight text-gray-900 dark:text-white">SITEMO NPP</div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400">Pendataan Perpustakaan Nasional</div>
                    </div>
                </Link>

                <nav v-if="canLogin" class="flex items-center gap-2 sm:gap-3">
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                    >
                        Buka Dashboard
                    </Link>

                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 hover:text-indigo-600 dark:hover:text-indigo-400 transition"
                        >
                            Masuk
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                        >
                            Daftar
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Hero -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 space-y-16">
            <section class="text-center max-w-3xl mx-auto space-y-6">
                <span class="inline-flex items-center gap-2 rounded-full bg-indigo-100 dark:bg-indigo-900/50 px-3.5 py-1 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                    Sistem Pendataan Nasional Berbasis NPP
                </span>

                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-gray-900 dark:text-white leading-tight">
                    Database &amp; Verifikasi Perpustakaan Terintegrasi
                </h1>

                <p class="text-base sm:text-lg text-gray-600 dark:text-gray-300 leading-relaxed">
                    Platform pendaftaran mandiri berbasis <strong>Nomor Pokok Perpustakaan (NPP)</strong> untuk Mitra Perpustakaan dengan proses verifikasi berjenjang oleh Admin Kabupaten/Kota dan Superadmin Pusat.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                    <template v-if="$page.props.auth?.user">
                        <Link
                            :href="route('dashboard')"
                            class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-md hover:bg-indigo-500 transition"
                        >
                            Buka Dashboard Saya
                        </Link>
                    </template>
                    <template v-else>
                        <a
                            :href="route('auth.google.redirect')"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-6 py-3 text-sm font-semibold text-gray-800 dark:text-gray-100 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                            </svg>
                            <span>Masuk dengan Google (Mitra)</span>
                        </a>
                        <Link
                            :href="route('login')"
                            class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-md hover:bg-indigo-500 transition"
                        >
                            Masuk Admin / Staf
                        </Link>
                    </template>
                </div>
            </section>

            <!-- Public Stats -->
            <section class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 p-6 shadow-sm text-center">
                    <div class="text-3xl font-extrabold text-indigo-600 dark:text-indigo-400">{{ publicStats.total_perpustakaan }}</div>
                    <div class="mt-1 text-sm font-medium text-gray-600 dark:text-gray-300">Perpustakaan Terdaftar</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 p-6 shadow-sm text-center">
                    <div class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ publicStats.terverifikasi }}</div>
                    <div class="mt-1 text-sm font-medium text-gray-600 dark:text-gray-300">Terverifikasi</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 p-6 shadow-sm text-center">
                    <div class="text-3xl font-extrabold text-slate-800 dark:text-white">{{ publicStats.provinsi }}</div>
                    <div class="mt-1 text-sm font-medium text-gray-600 dark:text-gray-300">Provinsi Terjangkau</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 p-6 shadow-sm text-center">
                    <div class="text-3xl font-extrabold text-slate-800 dark:text-white">{{ publicStats.kabupaten }}</div>
                    <div class="mt-1 text-sm font-medium text-gray-600 dark:text-gray-300">Kabupaten / Kota</div>
                </div>
            </section>

            <!-- Alur Verifikasi -->
            <section class="space-y-6">
                <div class="text-center">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Alur Pendataan &amp; Verifikasi</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Proses transparan dari pengisian profil hingga terverifikasi secara resmi.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 p-6 shadow-sm">
                        <div class="size-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 font-bold flex items-center justify-center">1</div>
                        <h3 class="mt-4 font-semibold text-gray-900 dark:text-white">Pendaftaran Mandiri Mitra</h3>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                            Masuk dengan akun Google, lengkapi identitas NPP 16 digit, lokasi, SDM, koleksi, sarana, dan unggah SK Pendirian / Sertifikat NPP.
                        </p>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 p-6 shadow-sm">
                        <div class="size-10 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 font-bold flex items-center justify-center">2</div>
                        <h3 class="mt-4 font-semibold text-gray-900 dark:text-white">Verifikasi Berjenjang Wilayah</h3>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                            Admin Kabupaten/Kota memeriksa kesesuaian data dan dokumen sesuai wilayah kerja masing-masing, lengkap dengan catatan perbaikan jika perlu revisi.
                        </p>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 p-6 shadow-sm">
                        <div class="size-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 font-bold flex items-center justify-center">3</div>
                        <h3 class="mt-4 font-semibold text-gray-900 dark:text-white">Audit Pusat &amp; Pelaporan</h3>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                            Data yang telah terverifikasi tercatat dalam riwayat audit nasional, dipantau lewat dashboard statistik ter-cache, dan siap diekspor ke CSV.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Roles -->
            <section class="rounded-2xl bg-slate-900 text-white p-8 sm:p-10 shadow-xl">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-teal-300">Mitra Perpustakaan</div>
                        <h3 class="mt-2 text-lg font-bold">Pengelola Unit</h3>
                        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                            Akses cepat melalui Google OAuth untuk mengelola profil NPP, menyimpan draft, mengunggah dokumen SK, dan memantau status verifikasi.
                        </p>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-amber-300">Admin Kabupaten/Kota</div>
                        <h3 class="mt-2 text-lg font-bold">Verifikator Daerah</h3>
                        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                            Akses terisolasi per wilayah kabupaten/kota untuk memproses antrean pengajuan, menyetujui, atau meminta revisi dengan notifikasi otomatis.
                        </p>
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-indigo-300">Superadmin Pusat</div>
                        <h3 class="mt-2 text-lg font-bold">Administrator Nasional</h3>
                        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                            Mengelola master wilayah, akun Admin Kabupaten, audit/override status lintas daerah, statistik nasional, serta ekspor laporan CSV.
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-gray-200 dark:border-gray-800 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
            &copy; {{ new Date().getFullYear() }} SITEMO NPP — Sistem Informasi Database Perpustakaan Berbasis NPP.
        </footer>
    </div>
</template>
