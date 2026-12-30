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
    users: Object,
    roles: Array,
    filters: Object,
});

const search = ref(props.filters?.search ?? '');
const roleFilter = ref(props.filters?.role ?? '');
const editingUserId = ref(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role_name: props.roles?.[0]?.name ?? 'mitra',
});

const applyFilters = () => {
    router.get(
        route('superadmin.users.index'),
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const startEdit = (user) => {
    editingUserId.value = user.id;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.password_confirmation = '';
    form.role_name = user.role_name;
    form.clearErrors();
};

const cancelEdit = () => {
    editingUserId.value = null;
    form.reset();
    form.role_name = props.roles?.[0]?.name ?? 'mitra';
    form.clearErrors();
};

const submit = () => {
    if (editingUserId.value) {
        form.put(route('superadmin.users.update', editingUserId.value), {
            preserveScroll: true,
            onSuccess: () => cancelEdit(),
        });
        return;
    }

    form.post(route('superadmin.users.store'), {
        preserveScroll: true,
        onSuccess: () => cancelEdit(),
    });
};

const destroyUser = (user) => {
    if (window.confirm(`Hapus pengguna "${user.name}"?`)) {
        router.delete(route('superadmin.users.destroy', user.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AppLayout title="Manajemen Pengguna">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Manajemen Semua Pengguna &amp; Role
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

                <!-- Form User -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                        {{ editingUserId ? `Edit Pengguna: ${form.name}` : 'Tambah Pengguna Baru' }}
                    </h3>
                    <form class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" @submit.prevent="submit">
                        <div>
                            <InputLabel for="user_name" value="Nama Lengkap *" />
                            <TextInput id="user_name" v-model="form.name" type="text" class="mt-1 block w-full" required />
                            <InputError :message="form.errors.name" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="user_email" value="Email *" />
                            <TextInput id="user_email" v-model="form.email" type="email" class="mt-1 block w-full" required />
                            <InputError :message="form.errors.email" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="user_role" value="Role *" />
                            <select id="user_role" v-model="form.role_name" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" required>
                                <option v-for="role in roles" :key="role.name" :value="role.name">{{ role.label }} ({{ role.name }})</option>
                            </select>
                            <InputError :message="form.errors.role_name" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="user_password" :value="editingUserId ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi *'" />
                            <TextInput id="user_password" v-model="form.password" type="password" class="mt-1 block w-full" :required="!editingUserId" />
                            <InputError :message="form.errors.password" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="user_password_confirmation" value="Konfirmasi Kata Sandi" />
                            <TextInput id="user_password_confirmation" v-model="form.password_confirmation" type="password" class="mt-1 block w-full" :required="!editingUserId && form.password !== ''" />
                        </div>
                        <div class="flex items-end justify-end gap-2">
                            <SecondaryButton v-if="editingUserId" type="button" @click="cancelEdit">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="form.processing">
                                {{ editingUserId ? 'Simpan Perubahan' : 'Tambah Pengguna' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Filter Bar -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-4">
                    <form class="flex flex-col sm:flex-row gap-3" @submit.prevent="applyFilters">
                        <TextInput v-model="search" type="text" placeholder="Cari nama atau email pengguna..." class="w-full sm:flex-1" />
                        <select v-model="roleFilter" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" @change="applyFilters">
                            <option value="">Semua Role</option>
                            <option v-for="role in roles" :key="role.name" :value="role.name">{{ role.label }}</option>
                        </select>
                        <button type="submit" class="rounded-md bg-gray-800 dark:bg-gray-200 px-4 py-2 text-sm font-medium text-white dark:text-gray-800">Filter</button>
                    </form>
                </div>

                <!-- Users Table -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Dibuat</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="user in users.data" :key="user.id">
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                                        {{ user.name }}
                                        <span v-if="user.is_google" class="ms-2 inline-flex rounded-full bg-blue-100 text-blue-800 px-2 py-0.5 text-[10px]">Google</span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ user.email }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="inline-flex rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-200 px-2.5 py-0.5 text-xs font-medium">
                                            {{ user.role_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500">{{ user.created_at }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right space-x-3">
                                        <button type="button" class="text-indigo-600 dark:text-indigo-400 hover:underline" @click="startEdit(user)">Edit</button>
                                        <button type="button" class="text-red-600 dark:text-red-400 hover:underline" @click="destroyUser(user)">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="users.links && users.links.length > 3" class="px-4 py-3 border-t border-gray-200 dark:border-gray-700 flex flex-wrap gap-1 justify-end">
                        <template v-for="(link, index) in users.links" :key="index">
                            <Link v-if="link.url" :href="link.url" class="px-3 py-1 text-sm rounded border" :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-300 dark:border-gray-600'" v-html="link.label" />
                            <span v-else class="px-3 py-1 text-sm rounded border border-gray-200 dark:border-gray-700 text-gray-400" v-html="link.label" />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
