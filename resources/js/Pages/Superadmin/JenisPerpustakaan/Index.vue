<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    jenisList: {
        type: Array,
        default: () => [],
    },
});

const editingId = ref(null);
const editingIsCore = ref(false);

const form = useForm({
    kode: '',
    nama: '',
    deskripsi: '',
    urutan: 0,
    is_active: true,
});

const startEdit = (item) => {
    editingId.value = item.id;
    editingIsCore.value = Boolean(item.is_core);
    form.kode = item.kode;
    form.nama = item.nama;
    form.deskripsi = item.deskripsi ?? '';
    form.urutan = item.urutan ?? 0;
    form.is_active = Boolean(item.is_active);
    form.clearErrors();
};

const resetForm = () => {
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
            onSuccess: resetForm,
        });
        return;
    }

    form.post(route('superadmin.jenis-perpustakaan.store'), {
        preserveScroll: true,
        onSuccess: resetForm,
    });
};

const deleteItem = (item) => {
    if (window.confirm(`Hapus jenis perpustakaan "${item.nama}"?`)) {
        router.delete(route('superadmin.jenis-perpustakaan.destroy', item.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <AppLayout title="Master Jenis Perpustakaan">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Master Jenis Perpustakaan
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Kelola kategori jenis perpustakaan yang digunakan pada formulir pendataan, filter, dan statistik portal publik.
                    </p>
                </div>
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

                <!-- Form Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                    <h3 class="text-base font-bold text-[#082558] dark:text-white">
                        {{ editingId ? `Edit Jenis: ${form.nama}` : 'Tambah Jenis Perpustakaan Baru' }}
                    </h3>
                    <form class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start" @submit.prevent="submitForm">
                        <div class="md:col-span-3">
                            <InputLabel for="jenis_kode" value="Kode (huruf kecil, _) *" />
                            <TextInput
                                id="jenis_kode"
                                v-model="form.kode"
                                type="text"
                                :uppercase="false"
                                :readonly="editingIsCore"
                                class="mt-1 block w-full font-mono"
                                :class="{ 'opacity-70 bg-slate-100 dark:bg-slate-800': editingIsCore }"
                                placeholder="contoh: tbm_desa"
                                required
                            />
                            <InputError :message="form.errors.kode" class="mt-1" />
                        </div>
                        <div class="md:col-span-4">
                            <InputLabel for="jenis_nama" value="Nama Jenis *" />
                            <TextInput
                                id="jenis_nama"
                                v-model="form.nama"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="Taman Baca Masyarakat"
                                required
                            />
                            <InputError :message="form.errors.nama" class="mt-1" />
                        </div>
                        <div class="md:col-span-2">
                            <InputLabel for="jenis_urutan" value="Urutan" />
                            <TextInput id="jenis_urutan" v-model="form.urutan" type="number" min="0" max="999" class="mt-1 block w-full" />
                            <InputError :message="form.errors.urutan" class="mt-1" />
                        </div>
                        <div class="md:col-span-3 pt-6">
                            <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input v-model="form.is_active" type="checkbox" :disabled="editingIsCore" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                                <span>Aktif di formulir</span>
                            </label>
                        </div>
                        <div class="md:col-span-9">
                            <InputLabel for="jenis_deskripsi" value="Deskripsi (Opsional)" />
                            <TextInput id="jenis_deskripsi" v-model="form.deskripsi" type="text" class="mt-1 block w-full" placeholder="Penjelasan singkat kategori jenis perpustakaan..." />
                            <InputError :message="form.errors.deskripsi" class="mt-1" />
                        </div>
                        <div class="md:col-span-3 flex justify-end gap-2 md:pt-6">
                            <SecondaryButton v-if="editingId" type="button" @click="resetForm">Batal</SecondaryButton>
                            <PrimaryButton type="submit" :disabled="form.processing">
                                {{ editingId ? 'Simpan' : 'Tambah' }}
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Table Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Urutan</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Kode</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 uppercase">Nama &amp; Deskripsi</th>
                                    <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase">Status</th>
                                    <th class="px-5 py-3 text-center text-xs font-bold text-slate-500 uppercase">Perpustakaan</th>
                                    <th class="px-5 py-3 text-right text-xs font-bold text-slate-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="item in jenisList" :key="item.id" class="hover:bg-blue-50/30 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300 font-semibold">{{ item.urutan }}</td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-mono text-xs font-semibold text-[#0B3B8C] dark:text-blue-300">{{ item.kode }}</span>
                                        <span v-if="item.is_core" class="ms-2 inline-flex rounded-full bg-blue-50 text-[#1352B8] dark:bg-blue-950/60 dark:text-blue-300 px-2 py-0.5 text-[10px] font-bold">Inti</span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ item.nama }}</div>
                                        <div v-if="item.deskripsi" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ item.deskripsi }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                            :class="item.is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400'"
                                        >
                                            {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-semibold text-slate-700 dark:text-slate-300">{{ item.perpustakaans_count }}</td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-3">
                                        <button type="button" class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline" @click="startEdit(item)">Edit</button>
                                        <button v-if="!item.is_core" type="button" class="font-semibold text-rose-600 dark:text-rose-400 hover:underline" @click="deleteItem(item)">Hapus</button>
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
