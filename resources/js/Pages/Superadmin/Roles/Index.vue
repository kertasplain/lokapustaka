<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    roles: {
        type: Array,
        default: () => [],
    },
    permissions: {
        type: Array,
        default: () => [],
    },
});

const showRoleModal = ref(false);
const editingRoleId = ref(null);
const editingIsCore = ref(false);
const deletingRole = ref(null);
const permissionSearch = ref('');
const expandedRoleIds = ref(new Set());

const form = useForm({
    name: '',
    permissions: [],
});

const totalRoles = computed(() => props.roles?.length ?? 0);
const coreRolesCount = computed(() => (props.roles ?? []).filter((r) => r.is_core).length);
const totalPermissions = computed(() => props.permissions?.length ?? 0);

const permissionCatalog = {
    'dashboard.view-global': {
        group: 'Dasbor',
        label: 'Lihat Dasbor Keseluruhan',
        description: 'Melihat ringkasan statistik dan pemantauan seluruh sistem.',
    },
    'dashboard.view-bidang': {
        group: 'Dasbor',
        label: 'Lihat Dasbor Bidang Perpustakaan',
        description: 'Melihat ringkasan antrean verifikasi dan data bidang perpustakaan.',
    },
    'perpustakaan.view-any': {
        group: 'Direktori Perpustakaan',
        label: 'Lihat Semua Perpustakaan',
        description: 'Melihat seluruh daftar dan detail perpustakaan se-Kabupaten Magelang.',
    },
    'perpustakaan.view-own': {
        group: 'Direktori Perpustakaan',
        label: 'Lihat Perpustakaan Sendiri',
        description: 'Melihat profil perpustakaan yang terhubung dengan akun sendiri.',
    },
    'perpustakaan.create': {
        group: 'Direktori Perpustakaan',
        label: 'Tambah Perpustakaan Baru',
        description: 'Mendaftarkan atau mengajukan data perpustakaan baru.',
    },
    'perpustakaan.update-own': {
        group: 'Direktori Perpustakaan',
        label: 'Ubah Perpustakaan Sendiri',
        description: 'Memperbarui profil, pengelola, koleksi, dan anggota perpustakaan sendiri.',
    },
    'perpustakaan.update-any': {
        group: 'Direktori Perpustakaan',
        label: 'Ubah Semua Perpustakaan',
        description: 'Mengubah data perpustakaan mana pun tanpa batas kepemilikan.',
    },
    'perpustakaan.delete': {
        group: 'Direktori Perpustakaan',
        label: 'Hapus Data Perpustakaan',
        description: 'Menghapus data perpustakaan dari direktori.',
    },
    'perpustakaan.verify': {
        group: 'Direktori Perpustakaan',
        label: 'Verifikasi Pengajuan Perpustakaan',
        description: 'Menyetujui, meminta revisi, atau menangguhkan pengajuan perpustakaan.',
    },
    'perpustakaan.badge': {
        group: 'Direktori Perpustakaan',
        label: 'Tetapkan Status TPBIS & Akreditasi',
        description: 'Menentukan status dan tahun TPBIS serta akreditasi perpustakaan.',
    },
    'perpustakaan.override': {
        group: 'Direktori Perpustakaan',
        label: 'Akses Khusus Status & NPP',
        description: 'Mengubah langsung status verifikasi atau data NPP secara khusus.',
    },
    'kunjungan.manage-any': {
        group: 'Rekap Kunjungan',
        label: 'Kelola Kunjungan Semua Perpustakaan',
        description: 'Melihat dan mengelola rekap kunjungan bulanan seluruh perpustakaan.',
    },
    'kunjungan.manage-own': {
        group: 'Rekap Kunjungan',
        label: 'Kelola Kunjungan Perpustakaan Sendiri',
        description: 'Mengisi dan memperbarui rekap kunjungan bulanan perpustakaan sendiri.',
    },
    'event.manage': {
        group: 'Calendar of Event',
        label: 'Kelola Calendar of Event',
        description: 'Menambah, mengubah, menghapus jadwal kegiatan, dan mengirim notifikasi event.',
    },
    'laporan.export': {
        group: 'Laporan & Ekspor',
        label: 'Unduh & Ekspor Laporan',
        description: 'Mengekspor data direktori dan rekapitulasi perpustakaan (CSV).',
    },
    'master.manage': {
        group: 'Data Master',
        label: 'Kelola Data Master',
        description: 'Mengelola master kecamatan, desa/kelurahan, dan jenis perpustakaan.',
    },
    'admin-bidang.manage': {
        group: 'Pengguna & Hak Akses',
        label: 'Kelola Admin Bidang Perpustakaan',
        description: 'Menambah dan mengatur akun verifikator Bidang Perpustakaan.',
    },
    'users.manage': {
        group: 'Pengguna & Hak Akses',
        label: 'Kelola Semua Pengguna',
        description: 'Menambah, mengubah, menghapus akun pengguna, dan mengatur perannya.',
    },
    'roles.manage': {
        group: 'Pengguna & Hak Akses',
        label: 'Kelola Role & Hak Akses',
        description: 'Membuat peran baru dan mengatur izin akses setiap peran.',
    },
    'settings.manage': {
        group: 'Pengaturan Sistem',
        label: 'Kelola Pengaturan Sistem',
        description: 'Mengatur profil website, Google OAuth, WhatsApp GOWA, dan INLISLite.',
    },
};

const groupOrder = [
    'Dasbor',
    'Direktori Perpustakaan',
    'Rekap Kunjungan',
    'Calendar of Event',
    'Laporan & Ekspor',
    'Data Master',
    'Pengguna & Hak Akses',
    'Pengaturan Sistem',
    'Lainnya',
];

const getPermissionMeta = (name) => {
    const key = String(name ?? '');
    if (permissionCatalog[key]) {
        return permissionCatalog[key];
    }

    const formatted = key
        .replace(/[._-]+/g, ' ')
        .trim()
        .replace(/\b\w/g, (c) => c.toUpperCase());

    return {
        group: 'Lainnya',
        label: formatted || key,
        description: '',
    };
};

const groupedFilteredPermissions = computed(() => {
    const q = permissionSearch.value.trim().toLowerCase();
    const list = (props.permissions ?? [])
        .map((perm) => ({
            ...perm,
            meta: getPermissionMeta(perm.name),
        }))
        .filter((perm) => {
            if (!q) {
                return true;
            }

            return [perm.name, perm.meta.label, perm.meta.description, perm.meta.group]
                .filter(Boolean)
                .join(' ')
                .toLowerCase()
                .includes(q);
        });

    const groups = new Map();
    list.forEach((perm) => {
        const key = perm.meta.group;
        if (!groups.has(key)) {
            groups.set(key, []);
        }
        groups.get(key).push(perm);
    });

    return Array.from(groups.entries())
        .sort(([a], [b]) => {
            const idxA = groupOrder.indexOf(a);
            const idxB = groupOrder.indexOf(b);
            return (idxA === -1 ? 999 : idxA) - (idxB === -1 ? 999 : idxB);
        })
        .map(([group, items]) => ({
            group,
            label: group,
            items,
        }));
});

const toggleRoleExpand = (roleId) => {
    const next = new Set(expandedRoleIds.value);
    if (next.has(roleId)) {
        next.delete(roleId);
    } else {
        next.add(roleId);
    }
    expandedRoleIds.value = next;
};

const selectAllPermissions = () => {
    form.permissions = (props.permissions ?? []).map((p) => p.name);
};

const clearAllPermissions = () => {
    form.permissions = [];
};

const openCreateModal = () => {
    editingRoleId.value = null;
    editingIsCore.value = false;
    permissionSearch.value = '';
    form.reset();
    form.permissions = [];
    form.clearErrors();
    showRoleModal.value = true;
};

const openEditModal = (role) => {
    editingRoleId.value = role.id;
    editingIsCore.value = Boolean(role.is_core);
    permissionSearch.value = '';
    form.name = role.name;
    form.permissions = [...(role.permissions ?? [])];
    form.clearErrors();
    showRoleModal.value = true;
};

const closeRoleModal = () => {
    showRoleModal.value = false;
    editingRoleId.value = null;
    editingIsCore.value = false;
    permissionSearch.value = '';
    form.reset();
    form.permissions = [];
    form.clearErrors();
};

const submit = () => {
    if (editingRoleId.value) {
        form.put(route('superadmin.roles.update', editingRoleId.value), {
            preserveScroll: true,
            onSuccess: () => closeRoleModal(),
        });
        return;
    }

    form.post(route('superadmin.roles.store'), {
        preserveScroll: true,
        onSuccess: () => closeRoleModal(),
    });
};

const confirmDelete = () => {
    if (!deletingRole.value) {
        return;
    }

    router.delete(route('superadmin.roles.destroy', deletingRole.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingRole.value = null;
        },
    });
};
</script>

<template>
    <AppLayout title="Role & Hak Akses">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Role &amp; Hak Akses (RBAC)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Atur peran pengguna dan izin akses fitur pada seluruh modul aplikasi.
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
                    <span>Tambah Role</span>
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
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Role</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#082558] dark:text-white">{{ totalRoles }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Role Inti</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#0E9F8B] dark:text-teal-400">{{ coreRolesCount }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-[#0E9F8B] dark:text-teal-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Izin Sistem</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ totalPermissions }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Roles Table Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50/90 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Role</th>
                                    <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pengguna</th>
                                    <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Cakupan Izin</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Daftar Hak Akses</th>
                                    <th class="px-5 py-3 text-right text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="role in roles" :key="role.id" class="align-top hover:bg-blue-50/30 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ role.label }}</div>
                                        <div class="mt-1 flex items-center gap-2">
                                            <span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ role.name }}</span>
                                            <span
                                                v-if="role.is_core"
                                                class="inline-flex rounded-full bg-blue-50 text-[#1352B8] ring-1 ring-inset ring-blue-600/20 dark:bg-blue-950/60 dark:text-blue-300 px-2 py-0.5 text-[10px] font-bold"
                                            >
                                                Inti
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                                            {{ role.users_count }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300 px-2.5 py-0.5 text-xs font-bold">
                                            {{ role.permissions.length }} / {{ totalPermissions }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div v-if="role.permissions.length === 0" class="text-xs text-slate-400 italic">
                                            Belum ada izin
                                        </div>
                                        <div v-else class="flex flex-wrap gap-1.5">
                                            <span
                                                v-for="perm in (expandedRoleIds.has(role.id) ? role.permissions : role.permissions.slice(0, 6))"
                                                :key="perm"
                                                :title="getPermissionMeta(perm).description"
                                                class="inline-flex rounded-md bg-slate-100 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 px-2.5 py-0.5 text-[11px] font-medium text-slate-700 dark:text-slate-200"
                                            >
                                                {{ getPermissionMeta(perm).label }}
                                            </span>
                                            <button
                                                v-if="role.permissions.length > 6"
                                                type="button"
                                                class="inline-flex rounded-md bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 text-[11px] font-bold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition"
                                                @click="toggleRoleExpand(role.id)"
                                            >
                                                {{ expandedRoleIds.has(role.id) ? 'Ringkas' : `+${role.permissions.length - 6} lainnya` }}
                                            </button>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                                @click="openEditModal(role)"
                                            >
                                                Atur Izin
                                            </button>
                                            <button
                                                v-if="!role.is_core"
                                                type="button"
                                                class="rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50/70 dark:bg-rose-950/40 px-2.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition"
                                                @click="deletingRole = role"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create / Edit Role Modal -->
        <DialogModal :show="showRoleModal" max-width="2xl" @close="closeRoleModal">
            <template #title>
                {{ editingRoleId ? `Atur Role & Izin: ${form.name}` : 'Tambah Role Baru' }}
            </template>

            <template #content>
                <form id="role-form" class="space-y-5" @submit.prevent="submit">
                    <div>
                        <InputLabel for="role_name" value="Nama Role (huruf kecil, angka, _) *" />
                        <TextInput
                            id="role_name"
                            v-model="form.name"
                            type="text"
                            :uppercase="false"
                            :readonly="editingIsCore"
                            class="mt-1 block w-full rounded-xl font-mono"
                            :class="{ 'opacity-70 bg-slate-100 dark:bg-slate-800 cursor-not-allowed': editingIsCore }"
                            placeholder="contoh: tim_akreditasi"
                            required
                        />
                        <p v-if="editingIsCore" class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Slug role inti tidak dapat diubah, namun daftar izinnya tetap dapat disesuaikan.
                        </p>
                        <InputError :message="form.errors.name" class="mt-1" />
                    </div>

                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <InputLabel :value="`Daftar Izin (${form.permissions.length} / ${totalPermissions} dipilih)`" />
                            <div class="flex items-center gap-2 text-xs">
                                <button
                                    type="button"
                                    class="font-bold text-[#1352B8] dark:text-blue-400 hover:underline"
                                    @click="selectAllPermissions"
                                >
                                    Pilih Semua
                                </button>
                                <span class="text-slate-300 dark:text-slate-700">|</span>
                                <button
                                    type="button"
                                    class="font-semibold text-slate-500 dark:text-slate-400 hover:underline"
                                    @click="clearAllPermissions"
                                >
                                    Kosongkan
                                </button>
                            </div>
                        </div>

                        <TextInput
                            v-model="permissionSearch"
                            type="text"
                            :uppercase="false"
                            placeholder="Cari hak akses (contoh: perpustakaan, kunjungan, pengguna)..."
                            class="block w-full rounded-xl"
                        />

                        <div class="max-h-72 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/40 p-3 space-y-4">
                            <div v-if="groupedFilteredPermissions.length === 0" class="py-6 text-center text-xs text-slate-500 dark:text-slate-400">
                                Tidak ada hak akses yang cocok dengan filter "{{ permissionSearch }}".
                            </div>

                            <div v-for="section in groupedFilteredPermissions" :key="section.group" class="space-y-2">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#082558] dark:text-blue-300">
                                    {{ section.label }}
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <label
                                        v-for="permission in section.items"
                                        :key="permission.id"
                                        class="flex items-start gap-2.5 rounded-xl border px-3 py-2.5 text-xs cursor-pointer transition"
                                        :class="form.permissions.includes(permission.name)
                                            ? 'border-[#1352B8]/50 bg-blue-50/70 text-[#082558] dark:border-blue-500/50 dark:bg-blue-950/50 dark:text-blue-100'
                                            : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                    >
                                        <input
                                            v-model="form.permissions"
                                            type="checkbox"
                                            :value="permission.name"
                                            class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                        >
                                        <div class="min-w-0">
                                            <div class="font-semibold leading-snug">{{ permission.meta.label }}</div>
                                            <div
                                                v-if="permission.meta.description"
                                                class="mt-0.5 text-[11px] leading-snug text-slate-500 dark:text-slate-400"
                                            >
                                                {{ permission.meta.description }}
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <InputError :message="form.errors.permissions" class="mt-1" />
                    </div>
                </form>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="closeRoleModal">Batal</SecondaryButton>
                <PrimaryButton
                    type="submit"
                    form="role-form"
                    class="ms-3"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    {{ editingRoleId ? 'Simpan Perubahan Role' : 'Tambah Role' }}
                </PrimaryButton>
            </template>
        </DialogModal>

        <!-- Delete Confirmation Modal -->
        <ConfirmationModal :show="Boolean(deletingRole)" @close="deletingRole = null">
            <template #title>
                Hapus Role
            </template>
            <template #content>
                Apakah Anda yakin ingin menghapus role <strong class="font-mono">{{ deletingRole?.name }}</strong>? Pastikan tidak ada pengguna aktif yang bergantung pada role ini.
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="deletingRole = null">Batal</SecondaryButton>
                <DangerButton type="button" class="ms-3" @click="confirmDelete">Hapus</DangerButton>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
