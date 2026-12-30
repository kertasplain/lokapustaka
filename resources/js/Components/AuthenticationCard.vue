<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
</script>

<template>
    <div class="min-h-screen bg-[#F4F7FB] dark:bg-slate-950 lg:grid lg:grid-cols-12">
        <!-- Left Institutional Panel (data.perpusnas.go.id Style) -->
        <aside class="hidden lg:flex lg:col-span-5 relative overflow-hidden bg-gradient-to-br from-[#061B40] via-[#0E3F91] to-[#0D6E8A] text-white flex-col justify-between p-10 xl:p-12">
            <div class="absolute inset-0 perpusnas-grid-bg opacity-60 pointer-events-none" />
            <div class="relative space-y-6">
                <Link href="/" class="inline-flex items-center gap-3">
                    <ApplicationMark class="size-11 rounded-xl shadow-lg" />
                    <div>
                        <div class="font-extrabold text-lg leading-tight tracking-tight">
                            {{ $page.props.siteSettings?.site_name ?? 'SITEMO NPP' }}
                        </div>
                        <div class="text-xs text-blue-200">
                            {{ $page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kabupaten Magelang' }}
                        </div>
                    </div>
                </Link>

                <div class="pt-8 space-y-4">
                    <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-teal-200 ring-1 ring-white/20">
                        Kabupaten Magelang &middot; Jawa Tengah
                    </span>
                    <h2 class="text-3xl font-extrabold leading-tight tracking-tight">
                        Portal Pendataan Perpustakaan Berbasis NPP
                    </h2>
                    <p class="text-sm text-blue-100 leading-relaxed">
                        Terintegrasi untuk pengelola unit perpustakaan, Pustakawan, Admin Bidang Perpustakaan DISPUSPA, dan Superadmin dalam satu sistem terpadu.
                    </p>
                </div>

                <ul class="space-y-3 pt-4 text-sm text-blue-50">
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 size-5 rounded-full bg-teal-400/20 text-teal-300 flex items-center justify-center text-xs shrink-0">&check;</span>
                        <span>Pendataan mandiri berbasis NPP 16 digit untuk 21 kecamatan.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 size-5 rounded-full bg-teal-400/20 text-teal-300 flex items-center justify-center text-xs shrink-0">&check;</span>
                        <span>Pencatatan status <strong>Sudah TPBIS</strong> dan <strong>Sudah Akreditasi</strong> beserta tahunnya.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-0.5 size-5 rounded-full bg-teal-400/20 text-teal-300 flex items-center justify-center text-xs shrink-0">&check;</span>
                        <span>Rekap jumlah kunjungan bulanan yang terpantau secara berkala.</span>
                    </li>
                </ul>
            </div>

            <div class="relative pt-8 border-t border-white/15 flex items-center justify-between text-xs text-blue-200">
                <Link href="/" class="inline-flex items-center gap-1.5 font-semibold text-white hover:text-teal-200 transition">
                    &larr; Kembali ke Portal Publik
                </Link>
                <span>&copy; {{ new Date().getFullYear() }} DISPUSPA</span>
            </div>
        </aside>

        <!-- Right Form Area -->
        <main class="relative lg:col-span-7 flex flex-col justify-center items-center px-4 py-10 sm:px-6 lg:px-12">
            <div class="w-full max-w-md flex justify-end mb-4 lg:absolute lg:top-6 lg:right-6 lg:mb-0 lg:w-auto">
                <ThemeToggle :show-label="true" />
            </div>

            <div class="lg:hidden mb-6">
                <slot name="logo" />
            </div>

            <div class="w-full sm:max-w-md bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xl rounded-2xl px-7 py-8">
                <div class="hidden lg:flex justify-center mb-5">
                    <slot name="logo" />
                </div>
                <slot />
            </div>

            <Link href="/" class="lg:hidden mt-6 text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline">
                &larr; Kembali ke Portal Publik
            </Link>
        </main>
    </div>
</template>
