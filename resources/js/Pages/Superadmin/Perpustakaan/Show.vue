<script setup>
import { watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    perpustakaan: Object,
    akreditasiOptions: {
        type: Array,
        default: () => [],
    },
    kunjunganBulanans: {
        type: Array,
        default: () => [],
    },
    rekapSummary: {
        type: Object,
        default: () => ({}),
    },
    logs: Array,
});

const form = useForm({
    keputusan: 'verified',
    catatan: '',
});

const badgeForm = useForm({
    badge_tpbis: Boolean(props.perpustakaan?.badge_tpbis),
    tahun_tpbis: props.perpustakaan?.tahun_tpbis ?? '',
    badge_akreditasi: Boolean(props.perpustakaan?.badge_akreditasi),
    tahun_akreditasi: props.perpustakaan?.tahun_akreditasi ?? '',
    status_akreditasi: props.perpustakaan?.status_akreditasi ?? 'belum',
    badge_catatan: props.perpustakaan?.badge_catatan ?? '',
});

watch(() => badgeForm.badge_tpbis, (val) => {
    if (!val) {
        badgeForm.tahun_tpbis = '';
    }
});

watch(() => badgeForm.badge_akreditasi, (val) => {
    if (!val) {
        badgeForm.tahun_akreditasi = '';
        badgeForm.status_akreditasi = 'belum';
    } else if (!badgeForm.status_akreditasi || badgeForm.status_akreditasi === 'belum') {
        badgeForm.status_akreditasi = '';
    }
});

const rekapForm = useForm({
    tahun: props.rekapSummary?.tahun_ini ?? new Date().getFullYear(),
    bulan: props.rekapSummary?.bulan_ini ?? new Date().getMonth() + 1,
    jumlah_kunjungan: 0,
    jumlah_anggota_baru: 0,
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

const submitBadges = () => {
    badgeForm.patch(route('superadmin.perpustakaan.badges', props.perpustakaan.id), {
        preserveScroll: true,
    });
};

const submitRekap = () => {
    rekapForm.post(route('superadmin.perpustakaan.kunjungan.store', props.perpustakaan.id), {
        preserveScroll: true,
        onSuccess: () => {
            rekapForm.reset('catatan');
        },
    });
};

const editRekap = (item) => {
    rekapForm.tahun = item.tahun;
    rekapForm.bulan = item.bulan;
    rekapForm.jumlah_kunjungan = item.jumlah_kunjungan;
    rekapForm.jumlah_anggota_baru = item.jumlah_anggota_baru;
    rekapForm.catatan = item.catatan ?? '';
};

const destroyRekap = (item) => {
    if (window.confirm(`Hapus rekap kunjungan periode ${item.periode_label}?`)) {
        router.delete(route('superadmin.perpustakaan.kunjungan.destroy', [props.perpustakaan.id, item.id]), {
            preserveScroll: true,
        });
    }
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
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <p class="text-sm font-mono text-gray-500 dark:text-gray-400">NPP: {{ perpustakaan.npp }}</p>
                        <span v-if="perpustakaan.sumber_data === 'perpusnas'" class="inline-flex rounded-full bg-blue-100 text-[#0B3B8C] dark:bg-blue-950/60 dark:text-blue-300 px-2.5 py-0.5 text-xs font-semibold">
                            Tersinkron Perpusnas
                        </span>
                        <span v-if="perpustakaan.badge_tpbis" class="inline-flex rounded-full bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 px-2.5 py-0.5 text-xs font-semibold">
                            SUDAH TPBIS<template v-if="perpustakaan.tahun_tpbis"> ({{ perpustakaan.tahun_tpbis }})</template>
                        </span>
                        <span v-if="perpustakaan.badge_akreditasi" class="inline-flex rounded-full bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 px-2.5 py-0.5 text-xs font-semibold">
                            SUDAH AKREDITASI<template v-if="perpustakaan.tahun_akreditasi"> ({{ perpustakaan.tahun_akreditasi }})</template>
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" :class="statusBadgeClass(perpustakaan.status)">
                        {{ perpustakaan.status_label }}
                    </span>
                    <Link :href="route('superadmin.perpustakaan.edit', perpustakaan.id)" class="rounded-md bg-amber-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-amber-500 transition">
                        Edit Semua Data
                    </Link>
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
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">Identitas &amp; Pengelola</h3>
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Jenis</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.jenis_label }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Sub Jenis Perpustakaan</dt><dd class="text-gray-900 dark:text-gray-100 text-right">{{ perpustakaan.sub_jenis_perpustakaan || '-' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Lembaga Induk</dt><dd class="text-gray-900 dark:text-gray-100 text-right">{{ perpustakaan.lembaga_induk || '-' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Status Kelembagaan</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.status_kelembagaan || '-' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Akreditasi</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.akreditasi_label }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Pengelola Unit</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.nama_pengelola || '-' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Kontak / Email</dt><dd class="text-gray-900 dark:text-gray-100">{{ [perpustakaan.kontak_pengelola, perpustakaan.email_pengelola].filter(Boolean).join(' • ') || '-' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Akun Mitra</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.pengelola_nama }} ({{ perpustakaan.pengelola_email }})</dd></div>
                        </dl>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100 mb-3 border-b border-gray-200 dark:border-gray-700 pb-2">Lokasi, Koleksi &amp; Anggota</h3>
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Kecamatan / Desa</dt><dd class="text-gray-900 dark:text-gray-100">{{ [perpustakaan.kecamatan, perpustakaan.desa].filter(Boolean).join(' / ') || '-' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Wilayah</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.kabupaten_nama }}, {{ perpustakaan.provinsi_nama }}</dd></div>
                            <div><dt class="text-gray-500">Alamat</dt><dd class="mt-1 text-gray-900 dark:text-gray-100">{{ perpustakaan.alamat }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Koleksi</dt><dd class="text-gray-900 dark:text-gray-100">{{ perpustakaan.jumlah_judul_buku }} judul / {{ perpustakaan.jumlah_eksemplar_buku }} eks</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-gray-500">Jumlah Anggota</dt><dd class="font-semibold text-gray-900 dark:text-gray-100">{{ perpustakaan.jumlah_anggota ?? 0 }}</dd></div>
                            <div class="pt-2">
                                <a v-if="perpustakaan.has_dokumen" :href="perpustakaan.dokumen_url" target="_blank" class="inline-flex items-center rounded-md bg-indigo-50 dark:bg-indigo-900/40 px-3 py-2 text-sm font-medium text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition">
                                    Lihat / Unduh Dokumen SK
                                </a>
                                <span v-else class="text-gray-500 italic">Tidak ada dokumen SK terlampir.</span>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Status TPBIS & AKREDITASI -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Status TPBIS &amp; Akreditasi</h3>
                    <form class="space-y-4" @submit.prevent="submitBadges">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="rounded-lg border border-teal-200 dark:border-teal-800 bg-teal-50/50 dark:bg-teal-900/20 p-3 space-y-2.5">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input v-model="badgeForm.badge_tpbis" type="checkbox" class="rounded border-gray-300 text-teal-600">
                                    <span class="text-sm font-medium text-teal-900 dark:text-teal-200">Sudah TPBIS</span>
                                </label>
                                <div v-if="badgeForm.badge_tpbis">
                                    <InputLabel for="sa_tahun_tpbis" value="Tahun TPBIS" />
                                    <input
                                        id="sa_tahun_tpbis"
                                        v-model="badgeForm.tahun_tpbis"
                                        type="number"
                                        min="1990"
                                        max="2100"
                                        placeholder="Contoh: 2026"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm"
                                    >
                                    <InputError :message="badgeForm.errors.tahun_tpbis" class="mt-1" />
                                </div>
                            </div>
                            <div class="rounded-lg border border-sky-200 dark:border-sky-800 bg-sky-50/50 dark:bg-sky-900/20 p-3 space-y-2.5">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input v-model="badgeForm.badge_akreditasi" type="checkbox" class="rounded border-gray-300 text-sky-600">
                                    <span class="text-sm font-medium text-sky-900 dark:text-sky-200">Sudah Akreditasi</span>
                                </label>
                                <div v-if="badgeForm.badge_akreditasi" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <InputLabel for="sa_tahun_akreditasi" value="Tahun Akreditasi" />
                                        <input
                                            id="sa_tahun_akreditasi"
                                            v-model="badgeForm.tahun_akreditasi"
                                            type="number"
                                            min="1990"
                                            max="2100"
                                            placeholder="Contoh: 2026"
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm"
                                        >
                                        <InputError :message="badgeForm.errors.tahun_akreditasi" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="status_akreditasi" value="Predikat Akreditasi" />
                                        <select id="status_akreditasi" v-model="badgeForm.status_akreditasi" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                                            <option value="" disabled>-- Pilih Predikat (A / B / C) --</option>
                                            <option v-for="option in akreditasiOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                        </select>
                                        <InputError :message="badgeForm.errors.status_akreditasi" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <InputLabel for="badge_catatan" value="Keterangan TPBIS & Akreditasi" />
                            <TextInput id="badge_catatan" v-model="badgeForm.badge_catatan" type="text" class="mt-1 block w-full" />
                        </div>
                        <div class="flex justify-end">
                            <PrimaryButton type="submit" :disabled="badgeForm.processing">Simpan Status TPBIS &amp; Akreditasi</PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Rekap Kunjungan Bulanan -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Rekap Kunjungan Bulanan</h3>
                    <form class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end bg-gray-50 dark:bg-gray-900/40 rounded-lg p-4" @submit.prevent="submitRekap">
                        <div>
                            <InputLabel for="sa_bulan" value="Bulan *" />
                            <select id="sa_bulan" v-model="rekapForm.bulan" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                                <option v-for="option in rekapSummary.bulan_options" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </div>
                        <div><InputLabel for="sa_tahun" value="Tahun *" /><TextInput id="sa_tahun" v-model="rekapForm.tahun" type="number" min="2020" max="2100" class="mt-1 block w-full text-sm" required /></div>
                        <div><InputLabel for="sa_kunjungan" value="Jumlah Kunjungan *" /><TextInput id="sa_kunjungan" v-model="rekapForm.jumlah_kunjungan" type="number" min="0" class="mt-1 block w-full text-sm" required /></div>
                        <div><InputLabel for="sa_anggota_baru" value="Anggota Baru" /><TextInput id="sa_anggota_baru" v-model="rekapForm.jumlah_anggota_baru" type="number" min="0" class="mt-1 block w-full text-sm" /></div>
                        <div class="md:col-span-3"><InputLabel for="sa_catatan" value="Catatan" /><TextInput id="sa_catatan" v-model="rekapForm.catatan" type="text" class="mt-1 block w-full text-sm" /></div>
                        <div><PrimaryButton type="submit" class="w-full justify-center" :disabled="rekapForm.processing">Simpan Rekap</PrimaryButton></div>
                    </form>
                    <p v-if="kunjunganBulanans.length === 0" class="text-sm text-gray-500">Belum ada rekap kunjungan bulanan.</p>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Periode</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Kunjungan</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Anggota Baru</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Catatan</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="item in kunjunganBulanans" :key="item.id">
                                    <td class="px-4 py-2 font-medium text-gray-900 dark:text-gray-100">{{ item.periode_label }}</td>
                                    <td class="px-4 py-2 text-gray-700 dark:text-gray-300">{{ item.jumlah_kunjungan }}</td>
                                    <td class="px-4 py-2 text-gray-700 dark:text-gray-300">{{ item.jumlah_anggota_baru }}</td>
                                    <td class="px-4 py-2 text-gray-500">{{ item.catatan || '-' }}</td>
                                    <td class="px-4 py-2 text-right space-x-2">
                                        <button type="button" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline" @click="editRekap(item)">Edit</button>
                                        <button type="button" class="text-xs text-red-600 dark:text-red-400 hover:underline" @click="destroyRekap(item)">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Override / Audit Status -->
                <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Override / Audit Status Superadmin</h3>
                    <div>
                        <InputLabel for="catatan" value="Catatan Audit / Alasan" />
                        <TextareaInput id="catatan" v-model="form.catatan" rows="3" class="mt-1 block w-full" placeholder="Wajib diisi saat mengembalikan untuk revisi atau menangguhkan data." />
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
