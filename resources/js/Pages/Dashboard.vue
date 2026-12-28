<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    roleTitle: {
        type: String,
        default: 'Dashboard',
    },
    roleSubtitle: {
        type: String,
        default: '',
    },
    wilayah: {
        type: String,
        default: null,
    },
    mitraStats: {
        type: Object,
        default: null,
    },
    adminStats: {
        type: Object,
        default: null,
    },
    globalStats: {
        type: Object,
        default: null,
    },
});

const refreshCache = () => {
    router.post(route('superadmin.dashboard.refresh-cache'));
};
</script>

<template>
    <AppLayout :title="roleTitle">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ roleTitle }}
                </h2>
                <span
                    v-if="wilayah"
                    class="inline-flex items-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 px-3 py-1 text-xs font-medium text-indigo-800 dark:text-indigo-200"
                >
                    Wilayah: {{ wilayah }}
                </span>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-md bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">
                    {{ $page.props.flash.success }}
                </div>

                <div v-if="$page.props.flash?.error" class="rounded-md bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-4 text-sm text-red-700 dark:text-red-300">
                    {{ $page.props.flash.error }}
                </div>

                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xl sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Selamat datang, {{ $page.props.auth?.user?.name }}
                    </h3>
                    <p v-if="roleSubtitle" class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        {{ roleSubtitle }}
                    </p>
                    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                        Peran aktif: <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $page.props.authRole?.label ?? '-' }}</span>
                    </p>

                    <div v-if="mitraStats" class="mt-6 flex flex-wrap gap-3">
                        <Link
                            :href="route('mitra.perpustakaan.create')"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                        >
                            Tambah Perpustakaan NPP
                        </Link>
                        <Link
                            :href="route('mitra.perpustakaan.index')"
                            class="inline-flex items-center rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-600 transition"
                        >
                            Kelola Data Perpustakaan ({{ mitraStats.total }})
                        </Link>
                    </div>

                    <div v-if="adminStats" class="mt-6 flex flex-wrap gap-3">
                        <Link
                            :href="route('admin.verifikasi.index')"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                        >
                            Buka Antrean Verifikasi ({{ adminStats.pending }})
                        </Link>
                    </div>

                    <div v-if="globalStats" class="mt-6 flex flex-wrap gap-3">
                        <Link
                            :href="route('superadmin.perpustakaan.index')"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                        >
                            Kelola Perpustakaan NPP
                        </Link>
                        <a
                            :href="route('superadmin.perpustakaan.export')"
                            class="inline-flex items-center rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 transition"
                        >
                            Export CSV
                        </a>
                        <button
                            type="button"
                            class="inline-flex items-center rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-2 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-600 transition"
                            @click="refreshCache"
                        >
                            Segarkan Cache
                        </button>
                    </div>
                </div>

                <!-- Mitra Stats -->
                <div v-if="mitraStats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-gray-400">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Draft</div>
                        <div class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ mitraStats.draft }}</div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-amber-500">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Menunggu Verifikasi</div>
                        <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ mitraStats.pending }}</div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-red-500">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Perlu Revisi</div>
                        <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ mitraStats.revision }}</div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-green-500">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Terverifikasi</div>
                        <div class="mt-1 text-2xl font-semibold text-green-600 dark:text-green-400">{{ mitraStats.verified }}</div>
                    </div>
                </div>

                <!-- Admin Kabupaten Stats -->
                <div v-if="adminStats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-amber-500">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Menunggu Verifikasi</div>
                        <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ adminStats.pending }}</div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-red-500">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Perlu Revisi</div>
                        <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ adminStats.revision }}</div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-green-500">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Terverifikasi</div>
                        <div class="mt-1 text-2xl font-semibold text-green-600 dark:text-green-400">{{ adminStats.verified }}</div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-indigo-500">
                        <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Pengajuan</div>
                        <div class="mt-1 text-2xl font-semibold text-indigo-600 dark:text-indigo-400">{{ adminStats.total_pengajuan }}</div>
                    </div>
                </div>

                <!-- Superadmin Global Stats -->
                <template v-if="globalStats">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-indigo-500">
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Perpustakaan</div>
                            <div class="mt-1 text-2xl font-semibold text-indigo-600 dark:text-indigo-400">{{ globalStats.total }}</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-amber-500">
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Menunggu Verifikasi</div>
                            <div class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ globalStats.pending }}</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-green-500">
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Terverifikasi</div>
                            <div class="mt-1 text-2xl font-semibold text-green-600 dark:text-green-400">{{ globalStats.verified }}</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-red-500">
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Perlu Revisi</div>
                            <div class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ globalStats.revision }}</div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-5 border-l-4 border-purple-500">
                            <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Ditangguhkan</div>
                            <div class="mt-1 text-2xl font-semibold text-purple-600 dark:text-purple-400">{{ globalStats.suspended }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Berdasarkan Jenis</h4>
                            <ul class="space-y-2 text-sm">
                                <li v-for="item in globalStats.per_jenis" :key="item.value" class="flex justify-between">
                                    <span class="text-gray-600 dark:text-gray-300">{{ item.label }}</span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-100">{{ item.total }}</span>
                                </li>
                            </ul>
                        </div>

                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Ringkasan Master & Akun</h4>
                            <ul class="space-y-2 text-sm">
                                <li class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Provinsi</span><span class="font-semibold text-gray-900 dark:text-gray-100">{{ globalStats.total_provinsi }}</span></li>
                                <li class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Kabupaten / Kota</span><span class="font-semibold text-gray-900 dark:text-gray-100">{{ globalStats.total_kabupaten }}</span></li>
                                <li class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Admin Kabupaten</span><span class="font-semibold text-gray-900 dark:text-gray-100">{{ globalStats.total_admin_kabupaten }}</span></li>
                                <li class="flex justify-between"><span class="text-gray-600 dark:text-gray-300">Mitra Perpustakaan</span><span class="font-semibold text-gray-900 dark:text-gray-100">{{ globalStats.total_mitra }}</span></li>
                            </ul>
                        </div>

                        <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                            <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Top 5 Provinsi</h4>
                            <ul class="space-y-2 text-sm">
                                <li v-for="prov in globalStats.top_provinsi" :key="prov.id" class="flex justify-between">
                                    <span class="text-gray-600 dark:text-gray-300">{{ prov.nama }}</span>
                                    <span class="font-semibold text-gray-900 dark:text-gray-100">{{ prov.total }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </AppLayout>
</template>
