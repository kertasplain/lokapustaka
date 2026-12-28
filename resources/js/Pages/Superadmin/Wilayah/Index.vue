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
    provinsis: Array,
    kabupatens: Object,
    filters: Object,
});

const search = ref(props.filters?.search ?? '');
const filterProvinsiId = ref(props.filters?.provinsi_id ?? '');

const editingProvinsiId = ref(null);
const provinsiForm = useForm({
    kode: '',
    nama: '',
});

const editingKabupatenId = ref(null);
const kabupatenForm = useForm({
    provinsi_id: '',
    kode: '',
    nama: '',
    tipe: 'kabupaten',
});

const applyFilters = () => {
    router.get(
        route('superadmin.wilayah.index'),
        {
            search: search.value || undefined,
            provinsi_id: filterProvinsiId.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const editProvinsi = (prov) => {
    editingProvinsiId.value = prov.id;
    provinsiForm.kode = prov.kode;
    provinsiForm.nama = prov.nama;
    provinsiForm.clearErrors();
};

const resetProvinsi = () => {
    editingProvinsiId.value = null;
    provinsiForm.reset();
    provinsiForm.clearErrors();
};

const submitProvinsi = () => {
    if (editingProvinsiId.value) {
        provinsiForm.put(route('superadmin.wilayah.provinsi.update', editingProvinsiId.value), { onSuccess: resetProvinsi });
        return;
    }

    provinsiForm.post(route('superadmin.wilayah.provinsi.store'), { onSuccess: resetProvinsi });
};

const deleteProvinsi = (prov) => {
    if (window.confirm(`Hapus provinsi "${prov.nama}"?`)) {
        router.delete(route('superadmin.wilayah.provinsi.destroy', prov.id));
    }
};

const editKabupaten = (kab) => {
    editingKabupatenId.value = kab.id;
    kabupatenForm.provinsi_id = kab.provinsi_id;
    kabupatenForm.kode = kab.kode;
    kabupatenForm.nama = kab.nama;
    kabupatenForm.tipe = kab.tipe;
    kabupatenForm.clearErrors();
};

const resetKabupaten = () => {
    editingKabupatenId.value = null;
    kabupatenForm.reset();
    kabupatenForm.tipe = 'kabupaten';
    kabupatenForm.clearErrors();
};

const submitKabupaten = () => {
    if (editingKabupatenId.value) {
        kabupatenForm.put(route('superadmin.wilayah.kabupaten.update', editingKabupatenId.value), { onSuccess: resetKabupaten });
        return;
    }

    kabupatenForm.post(route('superadmin.wilayah.kabupaten.store'), { onSuccess: resetKabupaten });
};

const deleteKabupaten = (kab) => {
    if (window.confirm(`Hapus wilayah "${kab.nama}"?`)) {
        router.delete(route('superadmin.wilayah.kabupaten.destroy', kab.id));
    }
};
</script>

<template>
    <AppLayout title="Master Data Wilayah">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Master Data Wilayah (Provinsi & Kabupaten/Kota)
            </h2>
        </template>

        <div class="py-10">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-md bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">
                    {{ $page.props.flash.success }}
                </div>

                <div v-if="$page.props.flash?.error" class="rounded-md bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-4 text-sm text-red-700 dark:text-red-300">
                    {{ $page.props.flash.error }}
                </div>

                <!-- Master Provinsi -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Master Provinsi</h3>
                    <form class="flex flex-col md:flex-row gap-3 items-start" @submit.prevent="submitProvinsi">
                        <div class="w-full md:w-36">
                            <InputLabel for="prov_kode" value="Kode" />
                            <TextInput id="prov_kode" v-model="provinsiForm.kode" type="text" class="mt-1 block w-full font-mono" placeholder="97" required />
                            <InputError :message="provinsiForm.errors.kode" class="mt-1" />
                        </div>
                        <div class="w-full md:flex-1">
                            <InputLabel for="prov_nama" value="Nama Provinsi" />
                            <TextInput id="prov_nama" v-model="provinsiForm.nama" type="text" class="mt-1 block w-full" required />
                            <InputError :message="provinsiForm.errors.nama" class="mt-1" />
                        </div>
                        <div class="flex gap-2 md:mt-6">
                            <SecondaryButton v-if="editingProvinsiId" type="button" @click="resetProvinsi">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="provinsiForm.processing">
                                {{ editingProvinsiId ? 'Update' : 'Tambah' }}
                            </PrimaryButton>
                        </div>
                    </form>

                    <div class="max-h-72 overflow-y-auto border border-gray-200 dark:border-gray-700 rounded-md">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50 sticky top-0">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama Provinsi</th>
                                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Kab/Kota</th>
                                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Perpus</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="prov in provinsis" :key="prov.id">
                                    <td class="px-4 py-2 font-mono">{{ prov.kode }}</td>
                                    <td class="px-4 py-2 text-gray-900 dark:text-gray-100">{{ prov.nama }}</td>
                                    <td class="px-4 py-2 text-center">{{ prov.kabupatens_count }}</td>
                                    <td class="px-4 py-2 text-center">{{ prov.perpustakaans_count }}</td>
                                    <td class="px-4 py-2 text-right space-x-3 whitespace-nowrap">
                                        <button type="button" class="text-amber-600 hover:underline" @click="editProvinsi(prov)">Edit</button>
                                        <button type="button" class="text-red-600 hover:underline" @click="deleteProvinsi(prov)">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Master Kabupaten/Kota -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Master Kabupaten / Kota</h3>
                    <form class="grid grid-cols-1 md:grid-cols-5 gap-3 items-start" @submit.prevent="submitKabupaten">
                        <div>
                            <InputLabel for="kab_provinsi" value="Provinsi" />
                            <select id="kab_provinsi" v-model="kabupatenForm.provinsi_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" required>
                                <option value="">-- Pilih --</option>
                                <option v-for="prov in provinsis" :key="prov.id" :value="prov.id">{{ prov.nama }}</option>
                            </select>
                            <InputError :message="kabupatenForm.errors.provinsi_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="kab_kode" value="Kode" />
                            <TextInput id="kab_kode" v-model="kabupatenForm.kode" type="text" class="mt-1 block w-full font-mono" placeholder="3279" required />
                            <InputError :message="kabupatenForm.errors.kode" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="kab_nama" value="Nama Wilayah" />
                            <TextInput id="kab_nama" v-model="kabupatenForm.nama" type="text" class="mt-1 block w-full" required />
                            <InputError :message="kabupatenForm.errors.nama" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="kab_tipe" value="Tipe" />
                            <select id="kab_tipe" v-model="kabupatenForm.tipe" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                                <option value="kabupaten">Kabupaten</option>
                                <option value="kota">Kota</option>
                            </select>
                            <InputError :message="kabupatenForm.errors.tipe" class="mt-1" />
                        </div>
                        <div class="flex gap-2 md:mt-6">
                            <SecondaryButton v-if="editingKabupatenId" type="button" @click="resetKabupaten">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="kabupatenForm.processing">
                                {{ editingKabupatenId ? 'Update' : 'Tambah' }}
                            </PrimaryButton>
                        </div>
                    </form>

                    <div class="flex flex-col sm:flex-row gap-3 pt-2 border-t border-gray-200 dark:border-gray-700">
                        <TextInput v-model="search" type="text" placeholder="Cari kode atau nama kab/kota..." class="w-full sm:flex-1" @keyup.enter="applyFilters" />
                        <select v-model="filterProvinsiId" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" @change="applyFilters">
                            <option value="">Semua Provinsi</option>
                            <option v-for="prov in provinsis" :key="prov.id" :value="prov.id">{{ prov.nama }}</option>
                        </select>
                        <button type="button" class="rounded-md bg-gray-800 dark:bg-gray-200 px-4 py-2 text-sm text-white dark:text-gray-800" @click="applyFilters">Cari</button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Provinsi</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tipe</th>
                                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Perpus / Admin</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="kab in kabupatens.data" :key="kab.id">
                                    <td class="px-4 py-2 font-mono">{{ kab.kode }}</td>
                                    <td class="px-4 py-2 font-medium text-gray-900 dark:text-gray-100">{{ kab.nama }}</td>
                                    <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ kab.provinsi_nama }}</td>
                                    <td class="px-4 py-2 capitalize text-gray-600 dark:text-gray-300">{{ kab.tipe }}</td>
                                    <td class="px-4 py-2 text-center text-xs text-gray-500">{{ kab.perpustakaans_count }} / {{ kab.users_count }}</td>
                                    <td class="px-4 py-2 text-right space-x-3 whitespace-nowrap">
                                        <button type="button" class="text-amber-600 hover:underline" @click="editKabupaten(kab)">Edit</button>
                                        <button type="button" class="text-red-600 hover:underline" @click="deleteKabupaten(kab)">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="kabupatens.links && kabupatens.links.length > 3" class="pt-3 border-t border-gray-200 dark:border-gray-700 flex flex-wrap gap-1 justify-end">
                        <template v-for="(link, index) in kabupatens.links" :key="index">
                            <Link v-if="link.url" :href="link.url" class="px-3 py-1 text-sm rounded border" :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300'" v-html="link.label" />
                            <span v-else class="px-3 py-1 text-sm rounded border border-gray-200 dark:border-gray-700 text-gray-400" v-html="link.label" />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
