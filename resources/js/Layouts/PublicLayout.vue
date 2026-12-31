<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

defineProps({
    title: {
        type: String,
        default: 'Portal Direktori Perpustakaan',
    },
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    kecamatanCount: {
        type: Number,
        default: 21,
    },
});

const mobileMenuOpen = ref(false);

const scrollToTop = () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const navLinkClass = (active) =>
    active
        ? 'text-[#1352B8] dark:text-blue-400 font-bold border-b-2 border-[#1352B8] dark:border-blue-400 pb-0.5'
        : 'text-slate-600 dark:text-slate-300 hover:text-[#1352B8] dark:hover:text-blue-400 font-medium';

const mobileNavLinkClass = (active) =>
    active
        ? 'bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 font-bold'
        : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800';
</script>

<template>
    <div class="min-h-screen flex flex-col overflow-x-clip bg-[#F4F7FB] dark:bg-slate-950 text-slate-800 dark:text-slate-100 transition-colors duration-200">
        <Head :title="title" />

        <!-- Top Institutional Info Strip -->
        <div class="bg-[#061B40] dark:bg-slate-950 border-b border-white/10 text-slate-200 text-xs">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span class="font-medium text-white">
                        {{ $page.props.siteSettings?.public_topbar_text ?? 'Portal Resmi Pendataan Perpustakaan Berbasis NPP' }}
                    </span>
                    <span v-if="$page.props.siteSettings?.kontak_email" class="hidden sm:inline text-slate-300">
                        {{ $page.props.siteSettings.kontak_email }}
                    </span>
                    <span v-if="$page.props.siteSettings?.kontak_telepon" class="hidden md:inline text-slate-300">
                        {{ $page.props.siteSettings.kontak_telepon }}
                    </span>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-medium text-teal-200">
                    <span class="size-1.5 rounded-full bg-emerald-400" />
                    {{ $page.props.siteSettings?.public_topbar_wilayah ?? 'Kabupaten Magelang' }} &middot; {{ kecamatanCount || 21 }} Kecamatan
                </span>
            </div>
        </div>

        <!-- Sticky Navigation Header -->
        <header class="sticky top-0 z-30 border-b border-slate-200/80 dark:border-slate-800 bg-white/95 dark:bg-slate-900/95 backdrop-blur shadow-sm transition-colors duration-200">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 sm:gap-4">
                <Link :href="route('welcome')" class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1 lg:flex-initial lg:max-w-[280px] xl:max-w-sm">
                    <ApplicationMark class="size-9 sm:size-10 rounded-xl shadow-sm shrink-0" />
                    <div class="leading-tight min-w-0 flex-1">
                        <div class="font-extrabold text-sm sm:text-base tracking-tight text-[#082558] dark:text-white truncate">
                            {{ $page.props.siteSettings?.site_name ?? 'SITEMO NPP' }}
                        </div>
                        <div class="text-[10px] sm:text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate">
                            {{ $page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kabupaten Magelang' }}
                        </div>
                    </div>
                </Link>

                <!-- Desktop Navigation -->
                <nav class="hidden lg:flex items-center gap-5 xl:gap-6 text-sm shrink-0 whitespace-nowrap" aria-label="Navigasi utama">
                    <Link
                        :href="route('welcome')"
                        class="transition-colors"
                        :class="navLinkClass(route().current('welcome'))"
                    >
                        {{ $page.props.siteSettings?.public_nav_beranda ?? 'Beranda' }}
                    </Link>
                    <Link
                        :href="route('statistik.index')"
                        class="transition-colors"
                        :class="navLinkClass(route().current('statistik.*'))"
                    >
                        {{ $page.props.siteSettings?.public_nav_statistik ?? 'Statistik' }}
                    </Link>
                    <Link
                        :href="route('data-npp.index')"
                        class="transition-colors"
                        :class="navLinkClass(route().current('data-npp.*'))"
                    >
                        {{ $page.props.siteSettings?.public_nav_data_npp ?? 'Data NPP' }}
                    </Link>
                    <Link
                        :href="route('kalender-event.index')"
                        class="transition-colors"
                        :class="navLinkClass(route().current('kalender-event.*'))"
                    >
                        {{ $page.props.siteSettings?.public_nav_kalender ?? 'Kalender Event' }}
                    </Link>
                </nav>

                <!-- Right Actions -->
                <div class="flex items-center gap-2 shrink-0">
                    <ThemeToggle />

                    <div v-if="canLogin" class="hidden sm:flex items-center gap-2">
                        <Link
                            v-if="$page.props.auth?.user"
                            :href="route('dashboard')"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#1352B8] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0B3B8C] transition whitespace-nowrap"
                        >
                            {{ $page.props.siteSettings?.public_btn_dashboard ?? 'Buka Dashboard' }}
                        </Link>
                        <template v-else>
                            <a
                                :href="route('login')"
                                class="inline-flex items-center rounded-lg px-3 py-2 text-sm font-semibold text-[#0B3B8C] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-800 transition whitespace-nowrap"
                            >
                                {{ $page.props.siteSettings?.public_btn_masuk ?? 'Masuk' }}
                            </a>
                            <a
                                v-if="canRegister"
                                :href="route('register')"
                                class="inline-flex items-center rounded-lg bg-[#1352B8] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0B3B8C] transition whitespace-nowrap"
                            >
                                {{ $page.props.siteSettings?.public_btn_daftar ?? 'Daftar Mitra' }}
                            </a>
                        </template>
                    </div>

                    <!-- Mobile Menu Toggle -->
                    <button
                        type="button"
                        class="lg:hidden inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-700 p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                        aria-label="Buka menu navigasi"
                        :aria-expanded="mobileMenuOpen"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <svg v-if="!mobileMenuOpen" class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <svg v-else class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="mobileMenuOpen" class="lg:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3 space-y-2">
                <Link
                    :href="route('welcome')"
                    class="block rounded-lg px-3 py-2 text-sm transition"
                    :class="mobileNavLinkClass(route().current('welcome'))"
                    @click="mobileMenuOpen = false"
                >
                    {{ $page.props.siteSettings?.public_nav_beranda ?? 'Beranda' }}
                </Link>
                <Link
                    :href="route('statistik.index')"
                    class="block rounded-lg px-3 py-2 text-sm transition"
                    :class="mobileNavLinkClass(route().current('statistik.*'))"
                    @click="mobileMenuOpen = false"
                >
                    {{ $page.props.siteSettings?.public_nav_statistik ?? 'Statistik' }}
                </Link>
                <Link
                    :href="route('data-npp.index')"
                    class="block rounded-lg px-3 py-2 text-sm transition"
                    :class="mobileNavLinkClass(route().current('data-npp.*'))"
                    @click="mobileMenuOpen = false"
                >
                    {{ $page.props.siteSettings?.public_nav_data_npp ?? 'Data NPP' }}
                </Link>
                <Link
                    :href="route('kalender-event.index')"
                    class="block rounded-lg px-3 py-2 text-sm transition"
                    :class="mobileNavLinkClass(route().current('kalender-event.*'))"
                    @click="mobileMenuOpen = false"
                >
                    {{ $page.props.siteSettings?.public_nav_kalender ?? 'Kalender Event' }}
                </Link>

                <div v-if="canLogin" class="pt-2 border-t border-slate-200 dark:border-slate-800 flex flex-col gap-2 sm:hidden">
                    <Link
                        v-if="$page.props.auth?.user"
                        :href="route('dashboard')"
                        class="w-full text-center rounded-lg bg-[#1352B8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B3B8C] transition"
                        @click="mobileMenuOpen = false"
                    >
                        {{ $page.props.siteSettings?.public_btn_dashboard ?? 'Buka Dashboard' }}
                    </Link>
                    <template v-else>
                        <a
                            :href="route('login')"
                            class="w-full text-center rounded-lg border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-semibold text-[#0B3B8C] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-800 transition"
                            @click="mobileMenuOpen = false"
                        >
                            {{ $page.props.siteSettings?.public_btn_masuk ?? 'Masuk' }}
                        </a>
                        <a
                            v-if="canRegister"
                            :href="route('register')"
                            class="w-full text-center rounded-lg bg-[#1352B8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B3B8C] transition"
                            @click="mobileMenuOpen = false"
                        >
                            {{ $page.props.siteSettings?.public_btn_daftar ?? 'Daftar Mitra' }}
                        </a>
                    </template>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Institutional Footer -->
        <footer class="bg-[#061B40] dark:bg-slate-950 text-slate-300 border-t border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <!-- Back to Top (Left) -->
                <button
                    type="button"
                    class="inline-flex items-center gap-2 self-start sm:self-center shrink-0 rounded-xl border border-white/15 bg-white/5 hover:bg-white/15 px-3.5 py-2 text-xs font-semibold text-slate-200 hover:text-white transition"
                    @click="scrollToTop"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5 12 3m0 0 7.5 7.5M12 3v18" />
                    </svg>
                    <span>Kembali ke atas</span>
                </button>

                <!-- Contact & Copyright (Right-Aligned) -->
                <div class="flex-1 flex flex-col items-start sm:items-end text-left sm:text-right gap-1.5">
                    <div
                        v-if="$page.props.siteSettings?.kontak_alamat || $page.props.siteSettings?.kontak_email || $page.props.siteSettings?.kontak_telepon"
                        class="flex flex-wrap items-center sm:justify-end gap-x-2.5 gap-y-1 text-xs text-slate-300 leading-relaxed"
                    >
                        <span v-if="$page.props.siteSettings?.kontak_alamat">{{ $page.props.siteSettings.kontak_alamat }}</span>
                        <span
                            v-if="$page.props.siteSettings?.kontak_alamat && ($page.props.siteSettings?.kontak_email || $page.props.siteSettings?.kontak_telepon)"
                            class="text-slate-500 hidden sm:inline"
                            aria-hidden="true"
                        >&bull;</span>
                        <span v-if="$page.props.siteSettings?.kontak_email" class="break-all sm:whitespace-nowrap">{{ $page.props.siteSettings.kontak_email }}</span>
                        <span
                            v-if="$page.props.siteSettings?.kontak_email && $page.props.siteSettings?.kontak_telepon"
                            class="text-slate-500 hidden sm:inline"
                            aria-hidden="true"
                        >&bull;</span>
                        <span v-if="$page.props.siteSettings?.kontak_telepon" class="whitespace-nowrap">{{ $page.props.siteSettings.kontak_telepon }}</span>
                    </div>

                    <div class="text-[11px] leading-relaxed text-slate-400">
                        &copy; {{ new Date().getFullYear() }} {{ $page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kabupaten Magelang' }}. {{ $page.props.siteSettings?.public_footer_copyright ?? 'Seluruh hak cipta dilindungi.' }}
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
