<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatPaginationLabel } from '@/utils/pagination';

const props = defineProps({
    perpustakaans: Object,
    filters: Object,
    statusOptions: Array,
    periodeBulanIni: {
        type: String,
        default: '',
    },
});

const search = ref(props.filters?.search ?? '');
const status = ref(props.filters?.status ?? '');

const applyFilters = () => {
    router.get(
        route('mitra.perpustakaan.index'),
        {
            search: search.value || undefined,
            status: status.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = '';
    applyFilters();
};

const destroyItem = (item) => {
    if (window.confirm(`Hapus draft perpustakaan "${item.nama}"?`)) {
        router.delete(route('mitra.perpustakaan.destroy', item.id));
    }
};

const statusBadgeClass = (value) => {
    switch (value) {
        case 'verified':
            return 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300';
        case 'pending':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300';
        case 'revision':
            return 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300';
        case 'suspended':
            return 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300';
        default:
            return 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200';
    }
};
</script>

<template>
    <AppLayout title="Direktori Perpustakaan">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Direktori Perpustakaan
                </h2>
                <Link
                    v-if="$page.props.authRole?.can_create_perpustakaan !== false"
                    :href="route('mitra.perpustakaan.create')"
                    class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                >
                    + Tambah Perpustakaan
                </Link>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-md bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">
                    {{ $page.props.flash.success }}
                </div>

                <div v-if="$page.props.flash?.error" class="rounded-md bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-4 text-sm text-red-700 dark:text-red-300">
                    {{ $page.props.flash.error }}
                </div>

                <!-- Filter Bar -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4">
                    <form class="flex flex-col sm:flex-row gap-3" @submit.prevent="applyFilters">
                        <TextInput
                            v-model="search"
                            type="text"
                            placeholder="Cari NPP, nama, atau desa/kelurahan..."
                            class="w-full sm:flex-1"
                        />
                        <select
                            v-model="status"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Status</option>
                            <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                        <button
                            type="submit"
                            class="inline-flex justify-center items-center rounded-md bg-gray-800 dark:bg-gray-200 px-4 py-2 text-sm font-medium text-white dark:text-gray-800 hover:bg-gray-700 dark:hover:bg-white transition"
                        >
                            Cari
                        </button>
                        <button
                            v-if="search || status"
                            type="button"
                            class="inline-flex justify-center items-center rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <!-- Table -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-hidden">
                    <div v-if="perpustakaans.data.length === 0" class="p-10 text-center">
                        <template v-if="$page.props.authRole?.can_create_perpustakaan !== false">
                            <h3 class="text-base font-medium text-gray-900 dark:text-gray-100">
                                Belum ada data perpustakaan
                            </h3>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Mulai lengkapi profil perpustakaan berbasis NPP Anda di Kabupaten Magelang.
                            </p>
                            <div class="mt-5">
                                <Link
                                    :href="route('mitra.perpustakaan.create')"
                                    class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                                >
                                    Tambah Perpustakaan Pertama
                                </Link>
                            </div>
                        </template>
                        <template v-else>
                            <h3 class="text-base font-medium text-gray-900 dark:text-gray-100">
                                Menunggu persetujuan penghubungan perpustakaan
                            </h3>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Permohonan Anda untuk menghubungkan akun ke perpustakaan yang sudah ada sedang ditinjau oleh Admin Bidang Perpustakaan atau Superadmin.
                            </p>
                            <div class="mt-5">
                                <Link
                                    :href="route('mitra.dashboard')"
                                    class="inline-flex items-center rounded-md bg-[#1352B8] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#0B3B8C] transition"
                                >
                                    Kembali ke Dashboard
                                </Link>
                            </div>
                        </template>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">NPP</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nama, TPBIS &amp; Akreditasi</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Anggota</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rekap ({{ periodeBulanIni || 'Bulan Ini' }})</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="item in perpustakaans.data" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-mono text-gray-900 dark:text-gray-100">{{ item.npp }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">
                                        <div>{{ item.nama }}</div>
                                        <div class="mt-1 flex flex-wrap gap-1.5 text-[11px] font-normal text-gray-500">
                                            <span>{{ item.jenis_label }} &bull; {{ item.kecamatan || '-' }}</span>
                                            <span v-if="item.badge_tpbis" class="inline-flex rounded-full bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 px-2 py-0.5 font-semibold">
                                                SUDAH TPBIS<template v-if="item.tahun_tpbis"> ({{ item.tahun_tpbis }})</template>
                                            </span>
                                            <span v-if="item.badge_akreditasi" class="inline-flex rounded-full bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 px-2 py-0.5 font-semibold">
                                                SUDAH AKREDITASI<template v-if="item.tahun_akreditasi"> ({{ item.tahun_akreditasi }})</template>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">{{ item.jumlah_anggota ?? 0 }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs">
                                        <span v-if="item.sudah_rekap_bulan_ini" class="inline-flex rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 px-2.5 py-0.5 font-medium">
                                            Sudah Diisi
                                        </span>
                                        <span v-else class="inline-flex rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 px-2.5 py-0.5 font-medium">
                                            Belum Rekap
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(item.status)">
                                            {{ item.status_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right text-sm space-x-3">
                                        <Link :href="route('mitra.perpustakaan.show', item.id)" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                            Detail / Rekap
                                        </Link>
                                        <Link v-if="item.can_edit" :href="route('mitra.perpustakaan.edit', item.id)" class="text-amber-600 dark:text-amber-400 hover:underline">
                                            Edit
                                        </Link>
                                        <button v-if="item.can_delete" type="button" class="text-red-600 dark:text-red-400 hover:underline" @click="destroyItem(item)">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div v-if="perpustakaans.links && perpustakaans.links.length > 3" class="px-4 py-3 border-t border-gray-200 dark:border-gray-700 flex flex-wrap gap-1 justify-end">
                        <template v-for="(link, index) in perpustakaans.links" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="px-3 py-1 text-sm rounded border"
                                :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50'"
                            >
                                {{ formatPaginationLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                class="px-3 py-1 text-sm rounded border border-gray-200 dark:border-gray-700 text-gray-400"
                            >
                                {{ formatPaginationLabel(link.label) }}
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
