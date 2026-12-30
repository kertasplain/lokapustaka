<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    roles: Array,
    permissions: Array,
});

const editingRoleId = ref(null);
const editingIsCore = ref(false);

const form = useForm({
    name: '',
    permissions: [],
});

const startEdit = (role) => {
    editingRoleId.value = role.id;
    editingIsCore.value = role.is_core;
    form.name = role.name;
    form.permissions = [...role.permissions];
    form.clearErrors();
};

const cancelEdit = () => {
    editingRoleId.value = null;
    editingIsCore.value = false;
    form.reset();
    form.permissions = [];
    form.clearErrors();
};

const submit = () => {
    if (editingRoleId.value) {
        form.put(route('superadmin.roles.update', editingRoleId.value), {
            preserveScroll: true,
            onSuccess: () => cancelEdit(),
        });
        return;
    }

    form.post(route('superadmin.roles.store'), {
        preserveScroll: true,
        onSuccess: () => cancelEdit(),
    });
};

const destroyRole = (role) => {
    if (window.confirm(`Hapus role "${role.name}"?`)) {
        router.delete(route('superadmin.roles.destroy', role.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AppLayout title="Manajemen Role & Hak Akses">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Manajemen Role &amp; Hak Akses (RBAC)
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

                <!-- Form Role -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                        {{ editingRoleId ? `Edit Role: ${form.name}` : 'Tambah Role Baru' }}
                    </h3>
                    <form class="space-y-4" @submit.prevent="submit">
                        <div>
                            <InputLabel for="role_name" value="Nama Role (huruf kecil, angka, _) *" />
                            <TextInput
                                id="role_name"
                                v-model="form.name"
                                type="text"
                                :uppercase="false"
                                :readonly="editingIsCore"
                                class="mt-1 block w-full max-w-md font-mono"
                                :class="{ 'opacity-70 bg-gray-100 dark:bg-gray-900': editingIsCore }"
                                placeholder="Contoh: tim_akreditasi"
                                required
                            />
                            <InputError :message="form.errors.name" class="mt-1" />
                        </div>

                        <div>
                            <InputLabel value="Daftar Izin (Permissions)" />
                            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                <label
                                    v-for="permission in permissions"
                                    :key="permission.id"
                                    class="flex items-center gap-2 rounded border border-gray-200 dark:border-gray-700 px-3 py-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer"
                                >
                                    <input v-model="form.permissions" type="checkbox" :value="permission.name" class="rounded border-gray-300 text-indigo-600">
                                    <span class="font-mono">{{ permission.name }}</span>
                                </label>
                            </div>
                            <InputError :message="form.errors.permissions" class="mt-1" />
                        </div>

                        <div class="flex flex-wrap gap-2 justify-end">
                            <SecondaryButton v-if="editingRoleId" type="button" @click="cancelEdit">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="form.processing">
                                {{ editingRoleId ? 'Simpan Perubahan Role' : 'Tambah Role' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- List Roles -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Pengguna</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Permissions</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="role in roles" :key="role.id">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100">{{ role.label }}</div>
                                        <div class="text-xs font-mono text-gray-500 flex items-center gap-2">
                                            <span>{{ role.name }}</span>
                                            <span v-if="role.is_core" class="inline-flex rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 px-2 py-0.5 text-[10px]">Inti</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-gray-700 dark:text-gray-300">{{ role.users_count }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            <span v-for="perm in role.permissions" :key="perm" class="inline-flex rounded bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-[11px] font-mono text-gray-700 dark:text-gray-200">
                                                {{ perm }}
                                            </span>
                                            <span v-if="role.permissions.length === 0" class="text-xs text-gray-400">Belum ada izin</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right space-x-3">
                                        <button type="button" class="text-indigo-600 dark:text-indigo-400 hover:underline" @click="startEdit(role)">Edit</button>
                                        <button v-if="!role.is_core" type="button" class="text-red-600 dark:text-red-400 hover:underline" @click="destroyRole(role)">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
