<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

defineProps({
    title: String,
});

const sidebarOpen = ref(false);

const logout = () => {
    router.post(route('logout'));
};

const navItemClass = (active) =>
    active
        ? 'bg-white/15 text-white shadow-sm ring-1 ring-white/15'
        : 'text-blue-100/80 hover:bg-white/10 hover:text-white';
</script>

<template>
    <div class="min-h-screen bg-[#F4F7FB] dark:bg-slate-950 text-slate-800 dark:text-slate-100">
        <Head :title="title" />

        <Banner />

        <!-- Mobile Sidebar Backdrop -->
        <div
            v-if="sidebarOpen"
            class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
            @click="sidebarOpen = false"
        />

        <!-- Institutional Sidebar (Perpusnas Portal Shell) -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-[#061B40] via-[#092556] to-[#0B3270] text-white flex flex-col transform transition-transform duration-200 ease-in-out lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <!-- Brand Header -->
            <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
                <Link :href="route('dashboard')" class="flex items-center gap-3 min-w-0">
                    <ApplicationMark class="size-9 rounded-lg shadow shrink-0" />
                    <div class="min-w-0 leading-tight">
                        <div class="font-extrabold text-sm tracking-tight text-white truncate">
                            {{ $page.props.siteSettings?.site_name ?? 'SITEMO NPP' }}
                        </div>
                        <div class="text-[10px] text-blue-200 truncate">
                            {{ $page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kab. Magelang' }}
                        </div>
                    </div>
                </Link>
                <button
                    type="button"
                    class="lg:hidden rounded-md p-1 text-blue-200 hover:bg-white/10"
                    aria-label="Tutup menu"
                    @click="sidebarOpen = false"
                >
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-4 text-sm font-medium">
                <div class="space-y-1">
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                        Menu Utama
                    </div>
                    <Link
                        :href="route('dashboard')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                        :class="navItemClass(route().current('dashboard') || route().current('*.dashboard'))"
                        @click="sidebarOpen = false"
                    >
                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                        </svg>
                        <span>Dashboard</span>
                    </Link>
                </div>

                <!-- Mitra Menu -->
                <div
                    v-if="!$page.props.authRole?.is_superadmin && ($page.props.authRole?.is_mitra || $page.props.authRole?.permissions?.includes('perpustakaan.create'))"
                    class="space-y-1 border-t border-white/10 pt-3.5"
                >
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                        Unit Perpustakaan
                    </div>
                    <Link
                        :href="route('mitra.perpustakaan.index')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                        :class="navItemClass(route().current('mitra.perpustakaan.index') || route().current('mitra.perpustakaan.show') || route().current('mitra.perpustakaan.edit'))"
                        @click="sidebarOpen = false"
                    >
                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                        <span>Data Perpustakaan</span>
                    </Link>
                    <Link
                        v-if="$page.props.authRole?.can_create_perpustakaan !== false"
                        :href="route('mitra.perpustakaan.create')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                        :class="navItemClass(route().current('mitra.perpustakaan.create'))"
                        @click="sidebarOpen = false"
                    >
                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Tambah Perpustakaan</span>
                    </Link>
                </div>

                <!-- Admin Bidang Perpustakaan Menu -->
                <div
                    v-if="!$page.props.authRole?.is_superadmin && ($page.props.authRole?.is_admin_bidang || $page.props.authRole?.permissions?.includes('perpustakaan.verify') || $page.props.authRole?.permissions?.includes('perpustakaan.badge'))"
                    class="space-y-1 border-t border-white/10 pt-3.5"
                >
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                        Verifikasi &amp; Mitra
                    </div>
                    <Link
                        :href="route('bidang.verifikasi.index')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                        :class="navItemClass(route().current('bidang.verifikasi.*'))"
                        @click="sidebarOpen = false"
                    >
                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
                        </svg>
                        <span>Verifikasi, TPBIS &amp; Akreditasi</span>
                    </Link>
                    <Link
                        :href="route('bidang.klaim.index')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                        :class="navItemClass(route().current('bidang.klaim.*'))"
                        @click="sidebarOpen = false"
                    >
                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                        </svg>
                        <span>Persetujuan Akun Mitra</span>
                    </Link>
                </div>

                <!-- Admin Bidang: Layanan Pemustaka -->
                <div
                    v-if="!$page.props.authRole?.is_superadmin && $page.props.authRole?.is_admin_bidang"
                    class="space-y-1 border-t border-white/10 pt-3.5"
                >
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                        Layanan Pemustaka
                    </div>
                    <Link
                        :href="route('invalid-whatsapp.index')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                        :class="navItemClass(route().current('invalid-whatsapp.*'))"
                        @click="sidebarOpen = false"
                    >
                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>Pembaruan Nomor WA</span>
                    </Link>
                </div>

                <!-- Pustakawan Menu -->
                <div
                    v-if="!$page.props.authRole?.is_superadmin && ($page.props.authRole?.is_pustakawan || $page.props.authRole?.permissions?.includes('event.manage'))"
                    class="space-y-1 border-t border-white/10 pt-3.5"
                >
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                        Kegiatan
                    </div>
                    <Link
                        :href="route('events.index')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                        :class="navItemClass(route().current('events.*'))"
                        @click="sidebarOpen = false"
                    >
                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        <span>Kelola Event</span>
                    </Link>
                </div>

                <!-- Superadmin Menu -->
                <template v-if="$page.props.authRole?.is_superadmin">
                    <!-- 1. Direktori & Kegiatan -->
                    <div class="space-y-1 border-t border-white/10 pt-3.5">
                        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                            Direktori &amp; Kegiatan
                        </div>
                        <Link
                            :href="route('superadmin.perpustakaan.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.perpustakaan.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18" />
                            </svg>
                            <span>Direktori Perpustakaan</span>
                        </Link>
                        <Link
                            :href="route('superadmin.perpusnas-sync.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.perpusnas-sync.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            <span>Sinkronisasi Perpusnas</span>
                        </Link>
                        <Link
                            :href="route('events.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('events.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                            <span>Calendar of Event</span>
                        </Link>
                    </div>

                    <!-- 2. Data Master -->
                    <div class="space-y-1 border-t border-white/10 pt-3.5">
                        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                            Data Master
                        </div>
                        <Link
                            :href="route('superadmin.jenis-perpustakaan.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.jenis-perpustakaan.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                            </svg>
                            <span>Jenis Perpustakaan</span>
                        </Link>
                        <Link
                            :href="route('superadmin.wilayah.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.wilayah.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                            <span>Wilayah &amp; Desa</span>
                        </Link>
                    </div>

                    <!-- 3. Layanan INLISLite & WA -->
                    <div class="space-y-1 border-t border-white/10 pt-3.5">
                        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                            Layanan INLISLite &amp; WA
                        </div>
                        <Link
                            :href="route('superadmin.inlislite.edit')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.inlislite.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            <span>Reminder INLISLite (SSH)</span>
                        </Link>
                        <Link
                            :href="route('invalid-whatsapp.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('invalid-whatsapp.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>Pembaruan Nomor WA</span>
                        </Link>
                        <Link
                            :href="route('superadmin.gowa.edit')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.gowa.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                            </svg>
                            <span>Notifikasi WhatsApp (GOWA)</span>
                        </Link>
                    </div>

                    <!-- 4. Administrasi & RBAC -->
                    <div class="space-y-1 border-t border-white/10 pt-3.5">
                        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                            Administrasi &amp; RBAC
                        </div>
                        <Link
                            :href="route('superadmin.users.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.users.*') || route().current('superadmin.admin-bidang.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                            <span>Manajemen Pengguna</span>
                        </Link>
                        <Link
                            :href="route('superadmin.klaim.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.klaim.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                            </svg>
                            <span>Persetujuan Akun Mitra</span>
                        </Link>
                        <Link
                            :href="route('superadmin.roles.index')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.roles.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                            </svg>
                            <span>Role &amp; Hak Akses</span>
                        </Link>
                    </div>

                    <!-- 5. Pengaturan Sistem -->
                    <div class="space-y-1 border-t border-white/10 pt-3.5">
                        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-blue-300/80">
                            Pengaturan Sistem
                        </div>
                        <Link
                            :href="route('superadmin.settings.edit')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.settings.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <span>Pengaturan Website</span>
                        </Link>
                        <Link
                            :href="route('superadmin.google-auth.edit')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.google-auth.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                            </svg>
                            <span>Google Auth (OAuth)</span>
                        </Link>
                        <Link
                            :href="route('superadmin.hcaptcha.edit')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.hcaptcha.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                            </svg>
                            <span>Keamanan Login (hCaptcha)</span>
                        </Link>
                        <Link
                            :href="route('superadmin.security-notifications.edit')"
                            class="flex items-center gap-3 rounded-xl px-3 py-2 transition"
                            :class="navItemClass(route().current('superadmin.security-notifications.*'))"
                            @click="sidebarOpen = false"
                        >
                            <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286Zm0 13.036h.008v.008H12v-.008Z" />
                            </svg>
                            <span>Notifikasi Keamanan</span>
                        </Link>
                    </div>
                </template>

                <div class="pt-4 border-t border-white/10 space-y-1">
                    <Link
                        :href="route('welcome')"
                        class="flex items-center gap-3 rounded-xl px-3 py-2 text-xs text-blue-200 hover:bg-white/10 hover:text-white transition"
                    >
                        <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                        <span>Beranda Portal</span>
                    </Link>
                </div>
            </nav>

            <!-- Sidebar User Card -->
            <div class="p-4 border-t border-white/10 bg-[#051531]/60 shrink-0">
                <div class="flex items-center gap-3">
                    <img
                        v-if="$page.props.jetstream.managesProfilePhotos && $page.props.auth?.user?.profile_photo_url"
                        :src="$page.props.auth.user.profile_photo_url"
                        :alt="$page.props.auth.user.name"
                        class="size-9 rounded-full object-cover ring-2 ring-white/20 shrink-0"
                    >
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-bold text-white truncate">{{ $page.props.auth?.user?.name }}</div>
                        <div class="text-[10px] text-teal-300 truncate">{{ $page.props.authRole?.label ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Workspace Wrapper -->
        <div class="lg:pl-64 flex flex-col min-h-screen">
            <!-- Sticky Topbar -->
            <header class="sticky top-0 z-20 bg-white/95 dark:bg-slate-900/95 backdrop-blur border-b border-slate-200/80 dark:border-slate-800 shadow-sm">
                <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            class="lg:hidden rounded-lg p-2 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800"
                            aria-label="Buka menu navigasi"
                            @click="sidebarOpen = true"
                        >
                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>
                        <div class="text-sm font-semibold text-slate-500 dark:text-slate-400 truncate hidden sm:block">
                            Direktori Perpustakaan &mdash; <span class="text-[#082558] dark:text-white font-bold">Kabupaten Magelang</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                        <ThemeToggle />

                        <span
                            v-if="$page.props.authRole?.label"
                            class="hidden sm:inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-xs font-semibold text-[#1352B8] dark:text-blue-300"
                        >
                            {{ $page.props.authRole.label }}
                        </span>

                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                >
                                    <span class="max-w-[140px] truncate">{{ $page.props.auth?.user?.name }}</span>
                                    <svg class="size-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </template>

                            <template #content>
                                <div class="block px-4 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                    Akun Saya
                                </div>
                                <DropdownLink :href="route('profile.show')">
                                    Profil &amp; Keamanan
                                </DropdownLink>
                                <DropdownLink v-if="$page.props.jetstream.hasApiFeatures && $page.props.authRole?.is_superadmin" :href="route('api-tokens.index')">
                                    Token API
                                </DropdownLink>
                                <div class="border-t border-slate-200 dark:border-slate-700" />
                                <form @submit.prevent="logout">
                                    <DropdownLink as="button">
                                        Keluar
                                    </DropdownLink>
                                </form>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- Page Heading Slot -->
            <div v-if="$slots.header" class="bg-white dark:bg-slate-900 border-b border-slate-200/70 dark:border-slate-800">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
                    <slot name="header" />
                </div>
            </div>

            <!-- Page Content -->
            <main class="flex-1">
                <slot />
            </main>

            <footer class="px-4 sm:px-6 lg:px-8 py-4 border-t border-slate-200/70 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400 flex flex-wrap items-center justify-between gap-2">
                <span>&copy; {{ new Date().getFullYear() }} {{ $page.props.siteSettings?.site_name ?? 'SITEMO NPP' }} &mdash; {{ $page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kabupaten Magelang' }}</span>
                <span>Kabupaten Magelang, Jawa Tengah</span>
            </footer>
        </div>
    </div>
</template>
