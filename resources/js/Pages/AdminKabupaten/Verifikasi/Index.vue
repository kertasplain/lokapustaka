<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    perpustakaans: Object,
    filters: Object,
    statusOptions: Array,
    jenisOptions: Array,
    wilayah: {
        type: String,
        default: null,
    },
});

const search = ref(props.filters?.search ?? '');
const status = ref(props.filters?.status ?? 'pending');
const jenis = ref(props.filters?.jenis ?? '');

const applyFilters = () => {
    router.get(
        route('admin.verifikasi.index'),
        {
            search: search.value || undefined,
            status: status.value || 'pending',
            jenis: jenis.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    search.value = '';
    status.value = 'pending';
    jenis.value = '';
    applyFilters();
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
    <AppLayout title="Antrean Verifikasi Perpustakaan NPP">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Antrean Verifikasi Perpustakaan NPP
                </h2>
                <span
                    v-if="wilayah"
                    class="inline-flex items-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 px-3 py-1 text-xs font-medium text-indigo-800 dark:text-indigo-200"
                >
                    Wilayah: {{ wilayah }}
                </span>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-md bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">
                    {{ $page.props.flash.success }}
                </div>

                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4">
                    <form class="flex flex-col md:flex-row gap-3" @submit.prevent="applyFilters">
                        <TextInput
                            v-model="search"
                            type="text"
                            placeholder="Cari NPP atau nama perpustakaan..."
                            class="w-full md:flex-1"
                        />
                        <select
                            v-model="status"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            @change="applyFilters"
                        >
                            <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                            <option value="semua">Semua Pengajuan</option>
                        </select>
                        <select
                            v-model="jenis"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Jenis</option>
                            <option v-for="option in jenisOptions" :key="option.value" :value="option.value">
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
                            v-if="search || jenis || status !== 'pending'"
                            type="button"
                            class="inline-flex justify-center items-center rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-hidden">
                    <div v-if="perpustakaans.data.length === 0" class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada pengajuan perpustakaan yang sesuai filter di wilayah Anda.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">NPP</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Perpustakaan</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pengelola</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Jenis</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Diperbarui</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="item in perpustakaans.data" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-mono text-gray-900 dark:text-gray-100">{{ item.npp }}</td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">{{ item.nama }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">
                                        {{ item.pengelola_nama }}<br>
                                        <span class="text-xs text-gray-400">{{ item.pengelola_email }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">{{ item.jenis_label }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(item.status)">
                                            {{ item.status_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-gray-500 dark:text-gray-400">{{ item.updated_at }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right text-sm">
                                        <Link :href="route('admin.verifikasi.show', item.id)" class="text-indigo-600 dark:text-indigo-400 font-medium hover:underline">
                                            Periksa
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="perpustakaans.links && perpustakaans.links.length > 3" class="px-4 py-3 border-t border-gray-200 dark:border-gray-700 flex flex-wrap gap-1 justify-end">
                        <template v-for="(link, index) in perpustakaans.links" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="px-3 py-1 text-sm rounded border"
                                :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600 hover:bg-gray-50'"
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="px-3 py-1 text-sm rounded border border-gray-200 dark:border-gray-700 text-gray-400"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
