<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatPaginationLabel } from '@/utils/pagination';

const props = defineProps({
    users: Object,
    roles: Array,
    filters: Object,
});

const search = ref(props.filters?.search ?? '');
const roleFilter = ref(props.filters?.role ?? '');
const showUserModal = ref(false);
const editingUserId = ref(null);
const deletingUser = ref(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role_name: props.roles?.[0]?.name ?? 'mitra',
});

const hasActiveFilters = computed(() => Boolean(search.value || roleFilter.value));

const totalUsers = computed(() => props.users?.total ?? props.users?.data?.length ?? 0);
const visibleUsersCount = computed(() => props.users?.data?.length ?? 0);
const totalRoles = computed(() => props.roles?.length ?? 0);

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

const resetFilters = () => {
    search.value = '';
    roleFilter.value = '';
    applyFilters();
};

const openCreateModal = () => {
    editingUserId.value = null;
    form.reset();
    form.role_name = props.roles?.[0]?.name ?? 'mitra';
    form.clearErrors();
    showUserModal.value = true;
};

const openEditModal = (user) => {
    editingUserId.value = user.id;
    form.name = user.name;
    form.email = user.email;
    form.password = '';
    form.password_confirmation = '';
    form.role_name = user.role_name;
    form.clearErrors();
    showUserModal.value = true;
};

const closeUserModal = () => {
    showUserModal.value = false;
    editingUserId.value = null;
    form.reset();
    form.role_name = props.roles?.[0]?.name ?? 'mitra';
    form.clearErrors();
};

const submit = () => {
    if (editingUserId.value) {
        form.put(route('superadmin.users.update', editingUserId.value), {
            preserveScroll: true,
            onSuccess: () => closeUserModal(),
        });
        return;
    }

    form.post(route('superadmin.users.store'), {
        preserveScroll: true,
        onSuccess: () => closeUserModal(),
    });
};

const confirmDelete = () => {
    if (!deletingUser.value) {
        return;
    }

    router.delete(route('superadmin.users.destroy', deletingUser.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingUser.value = null;
        },
    });
};

const roleBadgeClass = (roleName) => {
    switch (roleName) {
        case 'superadmin':
            return 'bg-[#082558]/10 text-[#082558] ring-1 ring-inset ring-[#082558]/20 dark:bg-blue-950/70 dark:text-blue-200 dark:ring-blue-400/30';
        case 'admin_bidang_perpustakaan':
            return 'bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300 dark:ring-teal-500/30';
        case 'pustakawan':
            return 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-600/20 dark:bg-violet-950/60 dark:text-violet-300 dark:ring-violet-500/30';
        case 'mitra':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-600/30';
    }
};

const avatarInitials = (name) => {
    const parts = String(name ?? '').trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'U';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
};
</script>

<template>
    <AppLayout title="Manajemen Pengguna">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Manajemen Pengguna
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Kelola akun pengguna, penetapan role, dan hak akses sistem secara terpusat.
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                    @click="openCreateModal"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Pengguna</span>
                </button>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Messages -->
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200"
                >
                    {{ $page.props.flash.error }}
                </div>

                <!-- Summary KPI Strip -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Pengguna</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#082558] dark:text-white">{{ totalUsers.toLocaleString('id-ID') }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Role Tersedia</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#0E9F8B] dark:text-teal-400">{{ totalRoles }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-[#0E9F8B] dark:text-teal-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Ditampilkan di Halaman</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ visibleUsersCount }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Filter Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4 sm:p-5">
                    <form class="flex flex-col md:flex-row md:items-end gap-3" @submit.prevent="applyFilters">
                        <div class="flex-1">
                            <label for="filter_search" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                Pencarian
                            </label>
                            <TextInput
                                id="filter_search"
                                v-model="search"
                                type="text"
                                :uppercase="false"
                                placeholder="Cari nama atau email pengguna..."
                                class="block w-full rounded-xl"
                            />
                        </div>
                        <div class="w-full md:w-64">
                            <label for="filter_role" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                Filter Role
                            </label>
                            <select
                                id="filter_role"
                                v-model="roleFilter"
                                class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                @change="applyFilters"
                            >
                                <option value="">Semua Role</option>
                                <option v-for="role in roles" :key="role.name" :value="role.name">{{ role.label }}</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="submit"
                                class="rounded-xl bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                            >
                                Filter
                            </button>
                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Users Table Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div v-if="!users.data || users.data.length === 0" class="px-6 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Belum ada pengguna yang sesuai filter.</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Ubah kata kunci pencarian atau tambahkan pengguna baru.</p>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50/90 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pengguna</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Email</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Role</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Dibuat</th>
                                    <th class="px-5 py-3 text-right text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="user in users.data" :key="user.id" class="hover:bg-blue-50/30 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="size-9 rounded-full bg-gradient-to-br from-[#082558] to-[#1352B8] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                                {{ avatarInitials(user.name) }}
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                                    <span>{{ user.name }}</span>
                                                    <span
                                                        v-if="user.is_google"
                                                        class="inline-flex items-center rounded-full bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300 px-2 py-0.5 text-[10px] font-bold"
                                                    >
                                                        Google
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                        {{ user.email }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="roleBadgeClass(user.role_name)">
                                            {{ user.role_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                        {{ user.created_at }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                                @click="openEditModal(user)"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50/70 dark:bg-rose-950/40 px-2.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition"
                                                @click="deletingUser = user"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="users.links && users.links.length > 3"
                        class="px-5 py-3.5 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs"
                    >
                        <div class="text-slate-500 dark:text-slate-400">
                            Menampilkan <span class="font-semibold text-slate-700 dark:text-slate-200">{{ users.from ?? 0 }}&ndash;{{ users.to ?? 0 }}</span> dari <span class="font-semibold text-slate-700 dark:text-slate-200">{{ users.total ?? 0 }}</span> pengguna
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, index) in users.links" :key="index">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-scroll
                                    class="px-3 py-1.5 rounded-lg border font-semibold transition"
                                    :class="link.active
                                        ? 'bg-[#1352B8] text-white border-[#1352B8]'
                                        : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                >
                                    {{ formatPaginationLabel(link.label) }}
                                </Link>
                                <span
                                    v-else
                                    class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                >
                                    {{ formatPaginationLabel(link.label) }}
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create / Edit User Modal -->
        <DialogModal :show="showUserModal" max-width="xl" @close="closeUserModal">
            <template #title>
                {{ editingUserId ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}
            </template>

            <template #content>
                <form id="user-form" class="grid grid-cols-1 sm:grid-cols-2 gap-4" @submit.prevent="submit">
                    <div class="sm:col-span-2">
                        <InputLabel for="user_name" value="Nama Lengkap *" />
                        <TextInput id="user_name" v-model="form.name" type="text" class="mt-1 block w-full rounded-xl" required />
                        <InputError :message="form.errors.name" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="user_email" value="Email *" />
                        <TextInput
                            id="user_email"
                            v-model="form.email"
                            type="email"
                            :uppercase="false"
                            class="mt-1 block w-full rounded-xl"
                            placeholder="nama@domain.go.id"
                            required
                        />
                        <InputError :message="form.errors.email" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="user_role" value="Role *" />
                        <select
                            id="user_role"
                            v-model="form.role_name"
                            class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                            required
                        >
                            <option v-for="role in roles" :key="role.name" :value="role.name">
                                {{ role.label }} ({{ role.name }})
                            </option>
                        </select>
                        <InputError :message="form.errors.role_name" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="user_password" :value="editingUserId ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi *'" />
                        <TextInput
                            id="user_password"
                            v-model="form.password"
                            type="password"
                            :uppercase="false"
                            class="mt-1 block w-full rounded-xl"
                            :required="!editingUserId"
                        />
                        <InputError :message="form.errors.password" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel for="user_password_confirmation" value="Konfirmasi Kata Sandi" />
                        <TextInput
                            id="user_password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            :uppercase="false"
                            class="mt-1 block w-full rounded-xl"
                            :required="!editingUserId && form.password !== ''"
                        />
                    </div>
                    <p v-if="editingUserId" class="sm:col-span-2 text-xs text-slate-500 dark:text-slate-400">
                        Biarkan kolom kata sandi kosong jika tidak ingin mengganti kata sandi pengguna ini.
                    </p>
                </form>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="closeUserModal">Batal</SecondaryButton>
                <PrimaryButton
                    type="submit"
                    form="user-form"
                    class="ms-3"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    {{ editingUserId ? 'Simpan Perubahan' : 'Tambah Pengguna' }}
                </PrimaryButton>
            </template>
        </DialogModal>

        <!-- Delete Confirmation Modal -->
        <ConfirmationModal :show="Boolean(deletingUser)" @close="deletingUser = null">
            <template #title>
                Hapus Pengguna
            </template>
            <template #content>
                Apakah Anda yakin ingin menghapus pengguna <strong>{{ deletingUser?.name }}</strong> ({{ deletingUser?.email }})? Tindakan ini tidak dapat dibatalkan.
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="deletingUser = null">Batal</SecondaryButton>
                <DangerButton type="button" class="ms-3" @click="confirmDelete">Hapus</DangerButton>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
