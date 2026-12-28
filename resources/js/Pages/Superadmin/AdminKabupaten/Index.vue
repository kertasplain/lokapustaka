<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    admins: Object,
    filters: Object,
    provinsis: Array,
    kabupatens: Array,
});

const search = ref(props.filters?.search ?? '');
const filterProvinsiId = ref(props.filters?.provinsi_id ?? '');
const editingId = ref(null);
const selectedProvinsiId = ref('');

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    kabupaten_id: '',
});

const formKabupatens = computed(() => {
    if (!selectedProvinsiId.value) {
        return props.kabupatens;
    }

    return props.kabupatens.filter(
        (item) => Number(item.provinsi_id) === Number(selectedProvinsiId.value),
    );
});

const applyFilters = () => {
    router.get(
        route('superadmin.admin-kabupaten.index'),
        {
            search: search.value || undefined,
            provinsi_id: filterProvinsiId.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const startEdit = (admin) => {
    editingId.value = admin.id;
    selectedProvinsiId.value = admin.provinsi_id ?? '';
    form.name = admin.name;
    form.email = admin.email;
    form.password = '';
    form.password_confirmation = '';
    form.kabupaten_id = admin.kabupaten_id ?? '';
    form.clearErrors();
};

const cancelEdit = () => {
    editingId.value = null;
    selectedProvinsiId.value = '';
    form.reset();
    form.clearErrors();
};

const submitForm = () => {
    if (editingId.value) {
        form.put(route('superadmin.admin-kabupaten.update', editingId.value), {
            onSuccess: cancelEdit,
        });
        return;
    }

    form.post(route('superadmin.admin-kabupaten.store'), {
        onSuccess: cancelEdit,
    });
};

const destroyAdmin = (admin) => {
    if (window.confirm(`Hapus akun Admin Kabupaten "${admin.name}"?`)) {
        router.delete(route('superadmin.admin-kabupaten.destroy', admin.id));
    }
};
</script>

<template>
    <AppLayout title="Manajemen Admin Kabupaten">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Manajemen Admin Kabupaten/Kota
            </h2>
        </template>

        <div class="py-10">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-md bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">
                    {{ $page.props.flash.success }}
                </div>

                <!-- Form -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">
                        {{ editingId ? 'Edit Akun Admin Kabupaten' : 'Tambah Akun Admin Kabupaten' }}
                    </h3>
                    <form class="grid grid-cols-1 md:grid-cols-2 gap-4" @submit.prevent="submitForm">
                        <div>
                            <InputLabel for="name" value="Nama Lengkap *" />
                            <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required />
                            <InputError :message="form.errors.name" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="email" value="Email *" />
                            <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required />
                            <InputError :message="form.errors.email" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="provinsi_select" value="Filter Provinsi" />
                            <select id="provinsi_select" v-model="selectedProvinsiId" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" @change="form.kabupaten_id = ''">
                                <option value="">Semua Provinsi</option>
                                <option v-for="prov in provinsis" :key="prov.id" :value="prov.id">{{ prov.nama }}</option>
                            </select>
                        </div>
                        <div>
                            <InputLabel for="kabupaten_id" value="Wilayah Kabupaten/Kota *" />
                            <select id="kabupaten_id" v-model="form.kabupaten_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" required>
                                <option value="">-- Pilih Kabupaten/Kota --</option>
                                <option v-for="kab in formKabupatens" :key="kab.id" :value="kab.id">{{ kab.nama }}</option>
                            </select>
                            <InputError :message="form.errors.kabupaten_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="password" :value="editingId ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi *'" />
                            <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" :required="!editingId" />
                            <InputError :message="form.errors.password" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="password_confirmation" value="Konfirmasi Kata Sandi" />
                            <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" class="mt-1 block w-full" :required="!editingId || form.password.length > 0" />
                        </div>
                        <div class="md:col-span-2 flex justify-end gap-2">
                            <SecondaryButton v-if="editingId" type="button" @click="cancelEdit">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="form.processing">
                                {{ editingId ? 'Simpan Perubahan' : 'Tambah Admin' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Filter & List -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-hidden">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row gap-3">
                        <TextInput v-model="search" type="text" placeholder="Cari nama atau email admin..." class="w-full sm:flex-1" @keyup.enter="applyFilters" />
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
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Wilayah Kerja</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="admin in admins.data" :key="admin.id">
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ admin.name }}</td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ admin.email }}</td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                        {{ admin.kabupaten_nama || '-' }}<br>
                                        <span class="text-xs text-gray-400">{{ admin.provinsi_nama }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                                        <button type="button" class="text-amber-600 hover:underline" @click="startEdit(admin)">Edit</button>
                                        <button type="button" class="text-red-600 hover:underline" @click="destroyAdmin(admin)">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="admins.links && admins.links.length > 3" class="px-4 py-3 border-t border-gray-200 dark:border-gray-700 flex flex-wrap gap-1 justify-end">
                        <template v-for="(link, index) in admins.links" :key="index">
                            <Link v-if="link.url" :href="link.url" class="px-3 py-1 text-sm rounded border" :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300'" v-html="link.label" />
                            <span v-else class="px-3 py-1 text-sm rounded border border-gray-200 dark:border-gray-700 text-gray-400" v-html="link.label" />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
