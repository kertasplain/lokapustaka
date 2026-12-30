<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    kecamatans: Object,
    kecamatanOptions: {
        type: Array,
        default: () => [],
    },
    groupedDesas: {
        type: Array,
        default: () => [],
    },
    summary: {
        type: Object,
        default: () => ({
            total_kecamatan: 0,
            total_desa: 0,
            total_kelurahan: 0,
        }),
    },
    filters: Object,
    wilayah: {
        type: String,
        default: 'Kabupaten Magelang, Jawa Tengah',
    },
});

const activeTab = ref(props.filters?.tab === 'kecamatan' ? 'kecamatan' : 'desa');
const search = ref(props.filters?.search ?? '');
const desaSearch = ref(props.filters?.desa_search ?? '');
const filterKecamatanId = ref(props.filters?.kecamatan_id ?? '');

const expandedKecamatanIds = ref(
    new Set(
        props.filters?.kecamatan_id
            ? [Number(props.filters.kecamatan_id)]
            : props.groupedDesas.slice(0, 3).map((g) => g.id),
    ),
);

const toggleGroup = (id) => {
    const next = new Set(expandedKecamatanIds.value);
    if (next.has(id)) {
        next.delete(id);
    } else {
        next.add(id);
    }
    expandedKecamatanIds.value = next;
};

const expandAll = () => {
    expandedKecamatanIds.value = new Set(props.groupedDesas.map((g) => g.id));
};

const collapseAll = () => {
    expandedKecamatanIds.value = new Set();
};

const editingKecId = ref(null);
const kecForm = useForm({
    kode: '',
    nama: '',
});

const editingDesaId = ref(null);
const desaForm = useForm({
    kecamatan_id: props.filters?.kecamatan_id ?? (props.kecamatanOptions?.[0]?.id ?? ''),
    kode: '',
    nama: '',
    tipe: 'desa',
});

const applyKecFilters = () => {
    router.get(
        route('superadmin.wilayah.index'),
        {
            tab: 'kecamatan',
            search: search.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const applyDesaFilters = () => {
    router.get(
        route('superadmin.wilayah.index'),
        {
            tab: 'desa',
            kecamatan_id: filterKecamatanId.value || undefined,
            desa_search: desaSearch.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
            onSuccess: () => {
                if (filterKecamatanId.value || desaSearch.value) {
                    expandAll();
                }
            },
        },
    );
};

const startEditKec = (kec) => {
    editingKecId.value = kec.id;
    kecForm.kode = kec.kode;
    kecForm.nama = kec.nama;
    kecForm.clearErrors();
};

const resetKecForm = () => {
    editingKecId.value = null;
    kecForm.reset();
    kecForm.clearErrors();
};

const submitKecForm = () => {
    if (editingKecId.value) {
        kecForm.put(route('superadmin.wilayah.kecamatan.update', editingKecId.value), {
            preserveScroll: true,
            onSuccess: resetKecForm,
        });
        return;
    }

    kecForm.post(route('superadmin.wilayah.kecamatan.store'), {
        preserveScroll: true,
        onSuccess: resetKecForm,
    });
};

const deleteKecamatan = (kec) => {
    if (window.confirm(`Hapus kecamatan "${kec.nama}"?`)) {
        router.delete(route('superadmin.wilayah.kecamatan.destroy', kec.id), {
            preserveScroll: true,
        });
    }
};

const startEditDesa = (desa) => {
    editingDesaId.value = desa.id;
    desaForm.kecamatan_id = desa.kecamatan_id;
    desaForm.kode = desa.kode;
    desaForm.nama = desa.nama;
    desaForm.tipe = desa.tipe;
    desaForm.clearErrors();
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const resetDesaForm = () => {
    editingDesaId.value = null;
    desaForm.reset('kode', 'nama');
    desaForm.tipe = 'desa';
    desaForm.clearErrors();
};

const submitDesaForm = () => {
    if (editingDesaId.value) {
        desaForm.put(route('superadmin.wilayah.desa.update', editingDesaId.value), {
            preserveScroll: true,
            onSuccess: resetDesaForm,
        });
        return;
    }

    desaForm.post(route('superadmin.wilayah.desa.store'), {
        preserveScroll: true,
        onSuccess: () => {
            expandedKecamatanIds.value = new Set([...expandedKecamatanIds.value, Number(desaForm.kecamatan_id)]);
            resetDesaForm();
        },
    });
};

const deleteDesa = (desa) => {
    if (window.confirm(`Hapus ${desa.tipe === 'kelurahan' ? 'kelurahan' : 'desa'} "${desa.nama}"?`)) {
        router.delete(route('superadmin.wilayah.desa.destroy', desa.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AppLayout title="Master Wilayah & Desa Kabupaten Magelang">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Master Wilayah &amp; Desa
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ summary.total_kecamatan }} Kecamatan &middot; {{ summary.total_desa }} Desa &middot; {{ summary.total_kelurahan }} Kelurahan
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-3 py-1 text-xs font-semibold text-[#1352B8] dark:text-blue-300">
                    {{ wilayah }}
                </span>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200">
                    {{ $page.props.flash.error }}
                </div>

                <!-- Tab Switcher -->
                <div class="flex gap-2 border-b border-slate-200 dark:border-slate-800">
                    <button
                        type="button"
                        class="px-4 py-2.5 text-sm font-bold border-b-2 transition"
                        :class="activeTab === 'desa' ? 'border-[#1352B8] text-[#1352B8] dark:text-blue-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
                        @click="activeTab = 'desa'"
                    >
                        Master Desa / Kelurahan ({{ summary.total_desa + summary.total_kelurahan }})
                    </button>
                    <button
                        type="button"
                        class="px-4 py-2.5 text-sm font-bold border-b-2 transition"
                        :class="activeTab === 'kecamatan' ? 'border-[#1352B8] text-[#1352B8] dark:text-blue-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
                        @click="activeTab = 'kecamatan'"
                    >
                        Master Kecamatan ({{ summary.total_kecamatan }})
                    </button>
                </div>

                <!-- TAB: MASTER DESA GROUPED PER KECAMATAN -->
                <template v-if="activeTab === 'desa'">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            {{ editingDesaId ? `Edit Desa/Kelurahan: ${desaForm.nama}` : 'Tambah Desa / Kelurahan Baru' }}
                        </h3>
                        <form class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start" @submit.prevent="submitDesaForm">
                            <div class="md:col-span-3">
                                <InputLabel for="desa_kecamatan" value="Kecamatan *" />
                                <select id="desa_kecamatan" v-model="desaForm.kecamatan_id" class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100" required>
                                    <option v-for="kec in kecamatanOptions" :key="kec.id" :value="kec.id">{{ kec.nama }}</option>
                                </select>
                                <InputError :message="desaForm.errors.kecamatan_id" class="mt-1" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="desa_kode" value="Kode *" />
                                <TextInput id="desa_kode" v-model="desaForm.kode" type="text" class="mt-1 block w-full font-mono" placeholder="3308082099" required />
                                <InputError :message="desaForm.errors.kode" class="mt-1" />
                            </div>
                            <div class="md:col-span-3">
                                <InputLabel for="desa_nama" value="Nama Desa / Kelurahan *" />
                                <TextInput id="desa_nama" v-model="desaForm.nama" type="text" class="mt-1 block w-full" placeholder="Contoh: Sawitan" required />
                                <InputError :message="desaForm.errors.nama" class="mt-1" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="desa_tipe" value="Tipe *" />
                                <select id="desa_tipe" v-model="desaForm.tipe" class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100">
                                    <option value="desa">Desa</option>
                                    <option value="kelurahan">Kelurahan</option>
                                </select>
                                <InputError :message="desaForm.errors.tipe" class="mt-1" />
                            </div>
                            <div class="md:col-span-2 flex justify-end gap-2 md:pt-6">
                                <SecondaryButton v-if="editingDesaId" type="button" @click="resetDesaForm">Batal</SecondaryButton>
                                <PrimaryButton type="submit" :disabled="desaForm.processing">
                                    {{ editingDesaId ? 'Simpan' : 'Tambah' }}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>

                    <!-- Filter Desa -->
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                        <form class="flex flex-col sm:flex-row gap-3 w-full md:flex-1" @submit.prevent="applyDesaFilters">
                            <select v-model="filterKecamatanId" class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100" @change="applyDesaFilters">
                                <option value="">Semua Kecamatan (21)</option>
                                <option v-for="kec in kecamatanOptions" :key="kec.id" :value="kec.id">{{ kec.nama }}</option>
                            </select>
                            <TextInput v-model="desaSearch" type="text" placeholder="Cari nama atau kode desa/kelurahan..." class="w-full sm:flex-1" />
                            <button type="submit" class="rounded-lg bg-[#1352B8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B3B8C] transition">
                                Cari
                            </button>
                        </form>
                        <div class="flex gap-2 text-xs shrink-0">
                            <button type="button" class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline" @click="expandAll">Buka Semua</button>
                            <span class="text-slate-300">|</span>
                            <button type="button" class="font-semibold text-slate-500 hover:underline" @click="collapseAll">Tutup Semua</button>
                        </div>
                    </div>

                    <!-- Grouped Cards per Kecamatan -->
                    <div v-if="groupedDesas.length === 0" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-10 text-center text-sm text-slate-500">
                        Tidak ada desa/kelurahan yang sesuai pencarian.
                    </div>
                    <div v-else class="space-y-4">
                        <div
                            v-for="group in groupedDesas"
                            :key="group.id"
                            class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                        >
                            <button
                                type="button"
                                class="w-full px-5 py-4 flex flex-wrap items-center justify-between gap-2 bg-slate-50/80 dark:bg-slate-800/60 hover:bg-blue-50/50 dark:hover:bg-slate-800 transition text-left"
                                @click="toggleGroup(group.id)"
                            >
                                <div class="flex items-center gap-3">
                                    <span class="font-mono text-xs font-bold rounded-md bg-[#0B3B8C]/10 text-[#0B3B8C] dark:bg-blue-950 dark:text-blue-300 px-2 py-0.5">
                                        {{ group.kode }}
                                    </span>
                                    <span class="font-bold text-slate-900 dark:text-white">Kecamatan {{ group.nama }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="rounded-full bg-blue-50 text-[#1352B8] dark:bg-blue-950/60 dark:text-blue-300 px-2.5 py-0.5 font-semibold">
                                        {{ group.total_desa }} Desa
                                    </span>
                                    <span v-if="group.total_kelurahan > 0" class="rounded-full bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300 px-2.5 py-0.5 font-semibold">
                                        {{ group.total_kelurahan }} Kelurahan
                                    </span>
                                    <span class="text-slate-400 ms-1">{{ expandedKecamatanIds.has(group.id) ? '▲' : '▼' }}</span>
                                </div>
                            </button>

                            <div v-if="expandedKecamatanIds.has(group.id)" class="overflow-x-auto border-t border-slate-200 dark:border-slate-800">
                                <table class="min-w-full divide-y divide-slate-100 dark:divide-slate-800 text-sm">
                                    <thead class="bg-white dark:bg-slate-900">
                                        <tr>
                                            <th class="px-5 py-2.5 text-left text-xs font-bold text-slate-500 uppercase">Kode</th>
                                            <th class="px-5 py-2.5 text-left text-xs font-bold text-slate-500 uppercase">Nama Desa / Kelurahan</th>
                                            <th class="px-5 py-2.5 text-left text-xs font-bold text-slate-500 uppercase">Tipe</th>
                                            <th class="px-5 py-2.5 text-center text-xs font-bold text-slate-500 uppercase">Perpustakaan</th>
                                            <th class="px-5 py-2.5 text-right text-xs font-bold text-slate-500 uppercase">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="desa in group.desas" :key="desa.id" class="hover:bg-blue-50/30 dark:hover:bg-slate-800/30">
                                            <td class="px-5 py-2.5 font-mono text-xs text-slate-600 dark:text-slate-400">{{ desa.kode }}</td>
                                            <td class="px-5 py-2.5 font-medium text-slate-900 dark:text-white">{{ desa.nama }}</td>
                                            <td class="px-5 py-2.5 whitespace-nowrap">
                                                <span
                                                    class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                                    :class="desa.tipe === 'kelurahan' ? 'bg-teal-50 text-teal-700 dark:bg-teal-950/60 dark:text-teal-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'"
                                                >
                                                    {{ desa.tipe === 'kelurahan' ? 'Kelurahan' : 'Desa' }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-2.5 text-center text-slate-600 dark:text-slate-300">{{ desa.perpustakaans_count }}</td>
                                            <td class="px-5 py-2.5 text-right space-x-3 whitespace-nowrap text-xs">
                                                <button type="button" class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline" @click="startEditDesa(desa)">Edit</button>
                                                <button type="button" class="font-semibold text-rose-600 dark:text-rose-400 hover:underline" @click="deleteDesa(desa)">Hapus</button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- TAB: MASTER KECAMATAN -->
                <template v-else>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            {{ editingKecId ? 'Edit Kecamatan' : 'Tambah Kecamatan Baru' }}
                        </h3>
                        <form class="flex flex-col md:flex-row gap-3 items-start" @submit.prevent="submitKecForm">
                            <div class="w-full md:w-40">
                                <InputLabel for="kec_kode" value="Kode *" />
                                <TextInput id="kec_kode" v-model="kecForm.kode" type="text" class="mt-1 block w-full font-mono" placeholder="330822" required />
                                <InputError :message="kecForm.errors.kode" class="mt-1" />
                            </div>
                            <div class="w-full md:flex-1">
                                <InputLabel for="kec_nama" value="Nama Kecamatan *" />
                                <TextInput id="kec_nama" v-model="kecForm.nama" type="text" class="mt-1 block w-full" placeholder="Contoh: Mungkid" required />
                                <InputError :message="kecForm.errors.nama" class="mt-1" />
                            </div>
                            <div class="flex gap-2 md:mt-6">
                                <SecondaryButton v-if="editingKecId" type="button" @click="resetKecForm">Batal</SecondaryButton>
                                <PrimaryButton type="submit" :disabled="kecForm.processing">
                                    {{ editingKecId ? 'Simpan' : 'Tambah' }}
                                </PrimaryButton>
                            </div>
                        </form>

                        <div class="flex flex-col sm:flex-row gap-3 pt-3 border-t border-slate-200 dark:border-slate-800">
                            <TextInput v-model="search" type="text" placeholder="Cari kode atau nama kecamatan..." class="w-full sm:flex-1" @keyup.enter="applyKecFilters" />
                            <button type="button" class="rounded-lg bg-[#1352B8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B3B8C]" @click="applyKecFilters">Cari</button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                                <thead class="bg-slate-50 dark:bg-slate-800/70">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left text-xs font-bold text-slate-500 uppercase">Kode</th>
                                        <th class="px-4 py-2.5 text-left text-xs font-bold text-slate-500 uppercase">Nama Kecamatan</th>
                                        <th class="px-4 py-2.5 text-center text-xs font-bold text-slate-500 uppercase">Desa / Kel.</th>
                                        <th class="px-4 py-2.5 text-center text-xs font-bold text-slate-500 uppercase">Perpustakaan</th>
                                        <th class="px-4 py-2.5 text-right text-xs font-bold text-slate-500 uppercase">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <tr v-for="kec in kecamatans.data" :key="kec.id">
                                        <td class="px-4 py-2.5 font-mono text-xs">{{ kec.kode }}</td>
                                        <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-white">{{ kec.nama }}</td>
                                        <td class="px-4 py-2.5 text-center">{{ kec.desas_count ?? 0 }}</td>
                                        <td class="px-4 py-2.5 text-center">{{ kec.perpustakaans_count }}</td>
                                        <td class="px-4 py-2.5 text-right space-x-3 whitespace-nowrap">
                                            <button type="button" class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline" @click="startEditKec(kec)">Edit</button>
                                            <button type="button" class="font-semibold text-rose-600 dark:text-rose-400 hover:underline" @click="deleteKecamatan(kec)">Hapus</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div v-if="kecamatans.links && kecamatans.links.length > 3" class="pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-wrap gap-1 justify-end">
                            <template v-for="(link, index) in kecamatans.links" :key="index">
                                <Link v-if="link.url" :href="link.url" class="px-3 py-1 text-sm rounded-lg border" :class="link.active ? 'bg-[#1352B8] text-white border-[#1352B8]' : 'border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300'" v-html="link.label" />
                                <span v-else class="px-3 py-1 text-sm rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400" v-html="link.label" />
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </AppLayout>
</template>
