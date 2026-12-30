<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    perpustakaans: Object,
    filters: Object,
    kecamatans: Array,
    desasByKecamatan: {
        type: Object,
        default: () => ({}),
    },
    statusOptions: Array,
    jenisOptions: Array,
    exportUrl: String,
});

const search = ref(props.filters?.search ?? '');
const kecamatan = ref(props.filters?.kecamatan ?? '');
const desa = ref(props.filters?.desa ?? '');
const status = ref(props.filters?.status ?? '');
const jenis = ref(props.filters?.jenis ?? '');
const badge = ref(props.filters?.badge ?? '');

const availableDesas = computed(() => {
    if (!kecamatan.value) {
        return [];
    }

    return props.desasByKecamatan?.[kecamatan.value] ?? [];
});

watch(kecamatan, (newKec) => {
    if (!newKec) {
        return;
    }

    const list = props.desasByKecamatan?.[newKec] ?? [];
    if (desa.value && !list.some((item) => item.nama === desa.value)) {
        desa.value = '';
    }
});

const applyFilters = () => {
    router.get(
        route('superadmin.perpustakaan.index'),
        {
            search: search.value || undefined,
            kecamatan: kecamatan.value || undefined,
            desa: desa.value || undefined,
            status: status.value || undefined,
            jenis: jenis.value || undefined,
            badge: badge.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const resetFilters = () => {
    search.value = '';
    kecamatan.value = '';
    desa.value = '';
    status.value = '';
    jenis.value = '';
    badge.value = '';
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
    <AppLayout title="Direktori Perpustakaan Kabupaten Magelang">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Seluruh Direktori Perpustakaan — Kabupaten Magelang
                </h2>
                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('superadmin.perpustakaan.create')"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                    >
                        + Tambah Perpustakaan
                    </Link>
                    <a
                        :href="exportUrl"
                        class="inline-flex items-center rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-500 transition"
                    >
                        Export CSV
                    </a>
                </div>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-md bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">
                    {{ $page.props.flash.success }}
                </div>

                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4">
                    <form class="flex flex-wrap gap-3" @submit.prevent="applyFilters">
                        <TextInput
                            v-model="search"
                            type="text"
                            placeholder="Cari NPP, nama, atau desa/kelurahan..."
                            class="w-full md:flex-1 md:min-w-[220px]"
                        />
                        <select
                            v-model="kecamatan"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Kecamatan</option>
                            <option v-for="kec in kecamatans" :key="kec.id" :value="kec.nama">{{ kec.nama }}</option>
                        </select>
                        <select
                            v-model="desa"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Desa / Kel.</option>
                            <template v-if="kecamatan">
                                <option v-for="d in availableDesas" :key="d.id" :value="d.nama">
                                    {{ d.nama }}{{ d.tipe === 'kelurahan' ? ' (KEL)' : '' }}
                                </option>
                            </template>
                            <template v-else>
                                <optgroup v-for="kec in kecamatans" :key="kec.id" :label="kec.nama">
                                    <option v-for="d in (desasByKecamatan[kec.nama] ?? [])" :key="d.id" :value="d.nama">
                                        {{ d.nama }}{{ d.tipe === 'kelurahan' ? ' (KEL)' : '' }}
                                    </option>
                                </optgroup>
                            </template>
                        </select>
                        <select
                            v-model="status"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Status</option>
                            <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
                        <select
                            v-model="jenis"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Jenis</option>
                            <option v-for="option in jenisOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                        </select>
                        <select
                            v-model="badge"
                            class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm"
                            @change="applyFilters"
                        >
                            <option value="">Semua Status TPBIS/Akreditasi</option>
                            <option value="tpbis">Sudah TPBIS</option>
                            <option value="akreditasi">Sudah Akreditasi</option>
                        </select>
                        <button type="submit" class="rounded-md bg-gray-800 dark:bg-gray-200 px-4 py-2 text-sm font-medium text-white dark:text-gray-800 hover:bg-gray-700 transition">
                            Filter
                        </button>
                        <button v-if="search || kecamatan || desa || status || jenis || badge" type="button" class="rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 transition" @click="resetFilters">
                            Reset
                        </button>
                    </form>
                </div>

                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-hidden">
                    <div v-if="perpustakaans.data.length === 0" class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada data perpustakaan yang sesuai filter.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">NPP</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Perpustakaan</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kecamatan</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jenis</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="item in perpustakaans.data" :key="item.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-3 whitespace-nowrap text-sm font-mono text-gray-900 dark:text-gray-100">{{ item.npp }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100">
                                        <div class="font-medium">{{ item.nama }}</div>
                                        <div class="text-xs text-gray-400">{{ item.pengelola_nama }}</div>
                                        <div v-if="item.badge_tpbis || item.badge_akreditasi" class="mt-1 flex flex-wrap gap-1">
                                            <span v-if="item.badge_tpbis" class="inline-flex rounded-full bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 px-2 py-0.5 text-[10px] font-semibold">
                                                SUDAH TPBIS<template v-if="item.tahun_tpbis"> ({{ item.tahun_tpbis }})</template>
                                            </span>
                                            <span v-if="item.badge_akreditasi" class="inline-flex rounded-full bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 px-2 py-0.5 text-[10px] font-semibold">
                                                SUDAH AKREDITASI<template v-if="item.tahun_akreditasi"> ({{ item.tahun_akreditasi }})</template>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">
                                        {{ item.kecamatan || '-' }}<br>
                                        <span class="text-xs text-gray-400">{{ item.desa || '' }}</span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">{{ item.jenis_label }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium" :class="statusBadgeClass(item.status)">
                                            {{ item.status_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right text-sm space-x-3">
                                        <Link :href="route('superadmin.perpustakaan.show', item.id)" class="text-indigo-600 dark:text-indigo-400 font-medium hover:underline">
                                            Detail
                                        </Link>
                                        <Link :href="route('superadmin.perpustakaan.edit', item.id)" class="text-amber-600 dark:text-amber-400 font-medium hover:underline">
                                            Edit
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
                            <span v-else class="px-3 py-1 text-sm rounded border border-gray-200 dark:border-gray-700 text-gray-400" v-html="link.label" />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
