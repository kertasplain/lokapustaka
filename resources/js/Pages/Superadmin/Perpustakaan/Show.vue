<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';

const props = defineProps({
    perpustakaan: Object,
    logs: Array,
});

const form = useForm({
    keputusan: 'verified',
    catatan: '',
});

const submitOverride = (keputusan) => {
    form.keputusan = keputusan;
    form.post(route('superadmin.perpustakaan.override', props.perpustakaan.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('catatan');
        },
    });
};

const destroyItem = () => {
    if (window.confirm(`Hapus data perpustakaan "${props.perpustakaan.nama}"?`)) {
        router.delete(route('superadmin.perpustakaan.destroy', props.perpustakaan.id));
    }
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
    <AppLayout :title="`Audit: ${perpustakaan.nama}`">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">{{ perpustakaan.nama }}</h2>
                    <p class="text-sm font-mono text-gray-500 dark:text-gray-400">NPP: {{ perpustakaan.npp }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" :class="statusBadgeClass(perpustakaan.status)">
                        {{ perpustakaan.status_label }}
                    </span>
                    <button type="button" class="rounded-md bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-500 transition" @click="destroyItem">
                        Hapus Data
                    </button>
                    <Link :href="route('superadmin.perpustakaan.index')" class="rounded-md border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 transition">
                        Kembali
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-md bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 p-4 text-sm text-green-700 dark:text-green-300">
                    {{ $page.props.flash.success }}
                </div>

                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">Identitas & Pengelola</h3>
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Jenis</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.jenis_label }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Status Kelembagaan</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.status_kelembagaan || '-' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Akreditasi</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.akreditasi_label }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Pengelola</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.pengelola_nama }} ({{ perpustakaan.pengelola_email }})</dd></div>
                        </dl>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">Lokasi & Dokumen</h3>
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Wilayah</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.kabupaten_nama }}, {{ perpustakaan.provinsi_nama }}</dd></div>
                            <div><dt class="text-gray-500">Alamat</dt><dd class="mt-1 text-gray-900 dark:text-gray-100">{{ perpustakaan.alamat }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Koleksi</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.jumlah_judul_buku }} judul / {{ perpustakaan.jumlah_eksemplar_buku }} eks</dd></div>
                            <div class="pt-2">
                                <a v-if="perpustakaan.has_dokumen" :href="perpustakaan.dokumen_url" target="_blank" class="inline-flex items-center rounded-md bg-indigo-50 dark:bg-indigo-900/40 px-3 py-2 text-sm font-medium text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition">
                                    Lihat / Unduh Dokumen SK
                                </a>
                                <span v-else class="text-gray-500 italic">Tidak ada dokumen SK terlampir.</span>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Override / Audit Status -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Override / Audit Status Superadmin</h3>
                    <div>
                        <InputLabel for="catatan" value="Catatan Audit / Alasan" />
                        <textarea id="catatan" v-model="form.catatan" rows="3" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" placeholder="Wajib diisi saat mengembalikan untuk revisi atau menangguhkan data." />
                        <InputError :message="form.errors.catatan" class="mt-1" />
                        <InputError :message="form.errors.keputusan" class="mt-1" />
                    </div>
                    <div class="flex flex-wrap justify-end gap-3">
                        <button type="button" :disabled="form.processing" class="rounded-md bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-500 disabled:opacity-50 transition" @click="submitOverride('suspended')">
                            Tangguhkan
                        </button>
                        <button type="button" :disabled="form.processing" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 disabled:opacity-50 transition" @click="submitOverride('revision')">
                            Kembalikan Revisi
                        </button>
                        <button type="button" :disabled="form.processing" class="rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-500 disabled:opacity-50 transition" @click="submitOverride('verified')">
                            Setujui (Terverifikasi)
                        </button>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Riwayat Verifikasi</h3>
                    <p v-if="logs.length === 0" class="text-sm text-gray-500">Belum ada riwayat verifikasi.</p>
                    <ul v-else class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        <li v-for="log in logs" :key="log.id" class="py-3 flex flex-col sm:flex-row sm:justify-between gap-1">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ log.status_sebelumnya_label }} &rarr; {{ log.status_sesudahnya_label }}</p>
                                <p v-if="log.catatan" class="text-gray-600 dark:text-gray-300">{{ log.catatan }}</p>
                                <p class="text-xs text-gray-400">Oleh: {{ log.verifikator_nama }}</p>
                            </div>
                            <span class="text-xs text-gray-500 whitespace-nowrap">{{ log.created_at }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
