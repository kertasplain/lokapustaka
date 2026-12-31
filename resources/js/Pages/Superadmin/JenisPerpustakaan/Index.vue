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
    jenisList: {
        type: Array,
        default: () => [],
    },
});

const searchQuery = ref('');
const statusFilter = ref('semua'); // 'semua' | 'aktif' | 'nonaktif'
const showJenisModal = ref(false);
const editingId = ref(null);
const editingIsCore = ref(false);
const deletingItem = ref(null);

const form = useForm({
    kode: '',
    nama: '',
    deskripsi: '',
    urutan: 0,
    is_active: true,
});

const totalJenis = computed(() => props.jenisList?.length ?? 0);
const activeJenisCount = computed(() => (props.jenisList ?? []).filter((item) => item.is_active).length);
const totalPerpustakaan = computed(() =>
    (props.jenisList ?? []).reduce((sum, item) => sum + Number(item.perpustakaans_count ?? 0), 0),
);

const filteredJenisList = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return (props.jenisList ?? []).filter((item) => {
        if (statusFilter.value === 'aktif' && !item.is_active) {
            return false;
        }
        if (statusFilter.value === 'nonaktif' && item.is_active) {
            return false;
        }
        if (!q) {
            return true;
        }

        const haystack = [item.kode, item.nama, item.deskripsi].filter(Boolean).join(' ').toLowerCase();
        return haystack.includes(q);
    });
});

const openCreateModal = () => {
    editingId.value = null;
    editingIsCore.value = false;
    form.reset();
    form.urutan = 0;
    form.is_active = true;
    form.clearErrors();
    showJenisModal.value = true;
};

const openEditModal = (item) => {
    editingId.value = item.id;
    editingIsCore.value = Boolean(item.is_core);
    form.kode = item.kode;
    form.nama = item.nama;
    form.deskripsi = item.deskripsi ?? '';
    form.urutan = item.urutan ?? 0;
    form.is_active = Boolean(item.is_active);
    form.clearErrors();
    showJenisModal.value = true;
};

const closeJenisModal = () => {
    showJenisModal.value = false;
    editingId.value = null;
    editingIsCore.value = false;
    form.reset();
    form.urutan = 0;
    form.is_active = true;
    form.clearErrors();
};

const submitForm = () => {
    if (editingId.value) {
        form.put(route('superadmin.jenis-perpustakaan.update', editingId.value), {
            preserveScroll: true,
            onSuccess: closeJenisModal,
        });
        return;
    }

    form.post(route('superadmin.jenis-perpustakaan.store'), {
        preserveScroll: true,
        onSuccess: closeJenisModal,
    });
};

const confirmDelete = () => {
    if (!deletingItem.value) {
        return;
    }

    router.delete(route('superadmin.jenis-perpustakaan.destroy', deletingItem.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingItem.value = null;
        },
    });
};
</script>

<template>
    <AppLayout title="Master Jenis Perpustakaan">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Master Jenis Perpustakaan
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Kelola kategori jenis perpustakaan untuk formulir pendataan, filter direktori, dan statistik portal.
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
                    <span>Tambah Jenis</span>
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
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Jenis</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#082558] dark:text-white">{{ totalJenis }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Jenis Aktif</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#0E9F8B] dark:text-teal-400">{{ activeJenisCount }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-[#0E9F8B] dark:text-teal-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-5 shadow-sm flex items-center justify-between gap-4">
                        <div>
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Perpustakaan Tercatat</div>
                            <div class="mt-1 text-2xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ totalPerpustakaan.toLocaleString('id-ID') }}</div>
                        </div>
                        <div class="size-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Table Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <!-- Quick Filter Toolbar -->
                    <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="inline-flex flex-wrap gap-1 rounded-xl bg-slate-100/90 dark:bg-slate-800/80 p-1 border border-slate-200/70 dark:border-slate-700/70 self-start">
                            <button
                                v-for="opt in [
                                    { value: 'semua', label: 'Semua' },
                                    { value: 'aktif', label: 'Aktif' },
                                    { value: 'nonaktif', label: 'Nonaktif' },
                                ]"
                                :key="opt.value"
                                type="button"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
                                :class="statusFilter === opt.value
                                    ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm'
                                    : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                @click="statusFilter = opt.value"
                            >
                                {{ opt.label }}
                            </button>
                        </div>

                        <div class="w-full sm:w-72">
                            <TextInput
                                v-model="searchQuery"
                                type="text"
                                :uppercase="false"
                                placeholder="Cari kode, nama, atau deskripsi..."
                                class="block w-full rounded-xl"
                            />
                        </div>
                    </div>

                    <div v-if="filteredJenisList.length === 0" class="px-6 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Tidak ada jenis perpustakaan yang sesuai filter.</p>
                        <button
                            v-if="searchQuery || statusFilter !== 'semua'"
                            type="button"
                            class="mt-2 text-xs font-bold text-[#1352B8] dark:text-blue-400 hover:underline"
                            @click="searchQuery = ''; statusFilter = 'semua'"
                        >
                            Reset pencarian
                        </button>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50/90 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-20">Urutan</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kode</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nama &amp; Deskripsi</th>
                                    <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                                    <th class="px-4 py-3 text-center text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Perpustakaan</th>
                                    <th class="px-5 py-3 text-right text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="item in filteredJenisList" :key="item.id" class="hover:bg-blue-50/30 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-flex size-7 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200">
                                            {{ item.urutan }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <span class="rounded-md bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 font-mono text-xs font-bold text-[#1352B8] dark:text-blue-300">
                                                {{ item.kode }}
                                            </span>
                                            <span
                                                v-if="item.is_core"
                                                class="inline-flex rounded-full bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 px-2 py-0.5 text-[10px] font-bold"
                                            >
                                                Inti
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ item.nama }}</div>
                                        <div v-if="item.deskripsi" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ item.deskripsi }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                            :class="item.is_active
                                                ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                : 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-400'"
                                        >
                                            <span
                                                class="size-1.5 rounded-full"
                                                :class="item.is_active ? 'bg-emerald-500' : 'bg-slate-400'"
                                            />
                                            {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                                            {{ Number(item.perpustakaans_count ?? 0).toLocaleString('id-ID') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                                @click="openEditModal(item)"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                v-if="!item.is_core"
                                                type="button"
                                                class="rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50/70 dark:bg-rose-950/40 px-2.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition"
                                                @click="deletingItem = item"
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

        <!-- Create / Edit Jenis Modal -->
        <DialogModal :show="showJenisModal" max-width="lg" @close="closeJenisModal">
            <template #title>
                {{ editingId ? `Edit Jenis: ${form.nama}` : 'Tambah Jenis Perpustakaan Baru' }}
            </template>

            <template #content>
                <form id="jenis-form" class="space-y-4" @submit.prevent="submitForm">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <InputLabel for="jenis_kode" value="Kode (huruf kecil, _) *" />
                            <TextInput
                                id="jenis_kode"
                                v-model="form.kode"
                                type="text"
                                :uppercase="false"
                                :readonly="editingIsCore"
                                class="mt-1 block w-full rounded-xl font-mono"
                                :class="{ 'opacity-70 bg-slate-100 dark:bg-slate-800 cursor-not-allowed': editingIsCore }"
                                placeholder="contoh: tbm_desa"
                                required
                            />
                            <InputError :message="form.errors.kode" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="jenis_urutan" value="Urutan" />
                            <TextInput
                                id="jenis_urutan"
                                v-model="form.urutan"
                                type="number"
                                min="0"
                                max="999"
                                class="mt-1 block w-full rounded-xl"
                            />
                            <InputError :message="form.errors.urutan" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="jenis_nama" value="Nama Jenis *" />
                        <TextInput
                            id="jenis_nama"
                            v-model="form.nama"
                            type="text"
                            class="mt-1 block w-full rounded-xl"
                            placeholder="Taman Baca Masyarakat"
                            required
                        />
                        <InputError :message="form.errors.nama" class="mt-1" />
                    </div>

                    <div>
                        <InputLabel for="jenis_deskripsi" value="Deskripsi (Opsional)" />
                        <TextInput
                            id="jenis_deskripsi"
                            v-model="form.deskripsi"
                            type="text"
                            class="mt-1 block w-full rounded-xl"
                            placeholder="Penjelasan singkat kategori jenis perpustakaan..."
                        />
                        <InputError :message="form.errors.deskripsi" class="mt-1" />
                    </div>

                    <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/60 px-4 py-3 cursor-pointer">
                        <div>
                            <div class="text-sm font-semibold text-slate-800 dark:text-slate-100">Aktif di Formulir</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                {{ editingIsCore ? 'Jenis inti selalu aktif di sistem.' : 'Tampilkan opsi ini pada formulir pendataan dan filter publik.' }}
                            </div>
                        </div>
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            :disabled="editingIsCore"
                            class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                        >
                    </label>
                </form>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="closeJenisModal">Batal</SecondaryButton>
                <PrimaryButton
                    type="submit"
                    form="jenis-form"
                    class="ms-3"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    {{ editingId ? 'Simpan Perubahan' : 'Tambah Jenis' }}
                </PrimaryButton>
            </template>
        </DialogModal>

        <!-- Delete Confirmation Modal -->
        <ConfirmationModal :show="Boolean(deletingItem)" @close="deletingItem = null">
            <template #title>
                Hapus Jenis Perpustakaan
            </template>
            <template #content>
                Apakah Anda yakin ingin menghapus jenis perpustakaan <strong>{{ deletingItem?.nama }}</strong> (<span class="font-mono">{{ deletingItem?.kode }}</span>)?
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="deletingItem = null">Batal</SecondaryButton>
                <DangerButton type="button" class="ms-3" @click="confirmDelete">Hapus</DangerButton>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
