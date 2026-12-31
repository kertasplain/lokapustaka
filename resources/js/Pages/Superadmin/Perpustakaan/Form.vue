<script setup>
import { computed, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    perpustakaan: {
        type: Object,
        default: null,
    },
    users: Array,
    kecamatans: Array,
    desasByKecamatan: {
        type: Object,
        default: () => ({}),
    },
    wilayah: {
        type: String,
        default: 'Kabupaten Magelang, Jawa Tengah',
    },
    jenisOptions: Array,
    akreditasiOptions: Array,
    statusOptions: Array,
});

const isEdit = computed(() => props.perpustakaan !== null);
const availableDesas = computed(() => props.desasByKecamatan?.[form.kecamatan] ?? []);

const form = useForm({
    user_id: props.perpustakaan?.user_id ?? (props.users?.[0]?.id ?? ''),
    npp: props.perpustakaan?.npp ?? '',
    nama: props.perpustakaan?.nama ?? '',
    jenis_perpustakaan: props.perpustakaan?.jenis_perpustakaan ?? 'umum',
    sub_jenis_perpustakaan: props.perpustakaan?.sub_jenis_perpustakaan ?? '',
    lembaga_induk: props.perpustakaan?.lembaga_induk ?? '',
    status_kelembagaan: props.perpustakaan?.status_kelembagaan ?? '',
    nama_pengelola: props.perpustakaan?.nama_pengelola ?? '',
    kontak_pengelola: props.perpustakaan?.kontak_pengelola ?? '',
    email_pengelola: props.perpustakaan?.email_pengelola ?? '',
    alamat: props.perpustakaan?.alamat ?? '',
    kecamatan: props.perpustakaan?.kecamatan ?? '',
    desa: props.perpustakaan?.desa ?? '',
    latitude: props.perpustakaan?.latitude ?? '',
    longitude: props.perpustakaan?.longitude ?? '',
    jumlah_pustakawan: props.perpustakaan?.jumlah_pustakawan ?? 0,
    jumlah_tenaga_teknis: props.perpustakaan?.jumlah_tenaga_teknis ?? 0,
    jumlah_judul_buku: props.perpustakaan?.jumlah_judul_buku ?? 0,
    jumlah_eksemplar_buku: props.perpustakaan?.jumlah_eksemplar_buku ?? 0,
    jumlah_koleksi_digital: props.perpustakaan?.jumlah_koleksi_digital ?? 0,
    jumlah_anggota: props.perpustakaan?.jumlah_anggota ?? 0,
    luas_gedung: props.perpustakaan?.luas_gedung ?? '',
    jumlah_pengunjung_bulanan: props.perpustakaan?.jumlah_pengunjung_bulanan ?? 0,
    status_akreditasi: props.perpustakaan?.status_akreditasi ?? 'belum',
    badge_tpbis: Boolean(props.perpustakaan?.badge_tpbis),
    tahun_tpbis: props.perpustakaan?.tahun_tpbis ?? '',
    badge_akreditasi: Boolean(props.perpustakaan?.badge_akreditasi),
    tahun_akreditasi: props.perpustakaan?.tahun_akreditasi ?? '',
    badge_catatan: props.perpustakaan?.badge_catatan ?? '',
    jam_operasional: props.perpustakaan?.jam_operasional ?? '',
    status: props.perpustakaan?.status ?? 'verified',
    catatan_verifikasi: props.perpustakaan?.catatan_verifikasi ?? '',
    dokumen_sk: null,
});

const handleFileChange = (event) => {
    form.dokumen_sk = event.target.files?.[0] ?? null;
};

watch(() => form.badge_tpbis, (val) => {
    if (!val) {
        form.tahun_tpbis = '';
    }
});

watch(() => form.badge_akreditasi, (val) => {
    if (!val) {
        form.tahun_akreditasi = '';
        form.status_akreditasi = 'belum';
    } else if (!form.status_akreditasi || form.status_akreditasi === 'belum') {
        form.status_akreditasi = '';
    }
});

watch(
    () => form.kecamatan,
    (newKecamatan) => {
        const list = props.desasByKecamatan?.[newKecamatan] ?? [];
        if (list.length > 0 && form.desa && !list.some((d) => d.nama === form.desa)) {
            form.desa = '';
        }
    },
);

const submit = () => {
    if (isEdit.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(route('superadmin.perpustakaan.update', props.perpustakaan.id), {
            forceFormData: true,
        });
        return;
    }

    form.post(route('superadmin.perpustakaan.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <AppLayout :title="isEdit ? 'Edit Perpustakaan (Superadmin)' : 'Tambah Perpustakaan (Superadmin)'">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ isEdit ? `Edit Semua Data: ${perpustakaan.nama}` : 'Tambah Direktori Perpustakaan Baru' }}
                </h2>
                <Link
                    :href="isEdit ? route('superadmin.perpustakaan.show', perpustakaan.id) : route('superadmin.perpustakaan.index')"
                    class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline"
                >
                    &larr; Kembali
                </Link>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <form class="space-y-6" @submit.prevent="submit">
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            1. Identitas, Akun Mitra &amp; Pengelola
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <InputLabel for="user_id" value="Akun Pemilik / Mitra *" />
                                <select id="user_id" v-model="form.user_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" required>
                                    <option v-for="user in users" :key="user.id" :value="user.id">{{ user.label }}</option>
                                </select>
                                <InputError :message="form.errors.user_id" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="npp" value="NPP (16 Digit) *" />
                                <TextInput id="npp" v-model="form.npp" type="text" maxlength="16" class="mt-1 block w-full font-mono" required />
                                <InputError :message="form.errors.npp" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="nama" value="Nama Perpustakaan *" />
                                <TextInput id="nama" v-model="form.nama" type="text" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.nama" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jenis_perpustakaan" value="Jenis Perpustakaan *" />
                                <select id="jenis_perpustakaan" v-model="form.jenis_perpustakaan" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                                    <option v-for="option in jenisOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                                <InputError :message="form.errors.jenis_perpustakaan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="sub_jenis_perpustakaan" value="Sub Jenis Perpustakaan" />
                                <TextInput id="sub_jenis_perpustakaan" v-model="form.sub_jenis_perpustakaan" type="text" class="mt-1 block w-full" placeholder="Contoh: SD / SMP / SMA / Kelurahan/Desa / TBM" />
                                <InputError :message="form.errors.sub_jenis_perpustakaan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="lembaga_induk" value="Lembaga Induk" />
                                <TextInput id="lembaga_induk" v-model="form.lembaga_induk" type="text" class="mt-1 block w-full" placeholder="Contoh: SDN 1 Muntilan / Pemerintah Desa" />
                                <InputError :message="form.errors.lembaga_induk" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="status_kelembagaan" value="Status Kelembagaan" />
                                <TextInput id="status_kelembagaan" v-model="form.status_kelembagaan" type="text" class="mt-1 block w-full" />
                                <InputError :message="form.errors.status_kelembagaan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="nama_pengelola" value="Nama Pengelola" />
                                <TextInput id="nama_pengelola" v-model="form.nama_pengelola" type="text" class="mt-1 block w-full" />
                                <InputError :message="form.errors.nama_pengelola" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="kontak_pengelola" value="Kontak Pengelola" />
                                <TextInput id="kontak_pengelola" v-model="form.kontak_pengelola" type="text" class="mt-1 block w-full" />
                                <InputError :message="form.errors.kontak_pengelola" class="mt-1" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="email_pengelola" value="Email Pengelola" />
                                <TextInput id="email_pengelola" v-model="form.email_pengelola" type="email" class="mt-1 block w-full" />
                                <InputError :message="form.errors.email_pengelola" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 dark:border-gray-700 pb-2">
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">2. Lokasi</h3>
                            <span class="text-xs font-medium text-indigo-600 dark:text-indigo-300">{{ wilayah }}</span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="kecamatan" value="Kecamatan *" />
                                <select id="kecamatan" v-model="form.kecamatan" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm" required>
                                    <option value="">-- Pilih Kecamatan --</option>
                                    <option v-for="kec in kecamatans" :key="kec.id" :value="kec.nama">{{ kec.nama }}</option>
                                </select>
                                <InputError :message="form.errors.kecamatan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="desa" value="Desa / Kelurahan" />
                                <select
                                    id="desa"
                                    v-model="form.desa"
                                    :disabled="!form.kecamatan"
                                    class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100 disabled:opacity-60"
                                >
                                    <option value="">{{ form.kecamatan ? '-- Pilih Desa / Kelurahan --' : '-- Pilih Kecamatan Dahulu --' }}</option>
                                    <option v-for="d in availableDesas" :key="d.id" :value="d.nama">
                                        {{ d.nama }}{{ d.tipe === 'kelurahan' ? ' (Kelurahan)' : '' }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.desa" class="mt-1" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="alamat" value="Alamat Lengkap *" />
                                <TextareaInput id="alamat" v-model="form.alamat" rows="2" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.alamat" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="latitude" value="Latitude" />
                                <TextInput id="latitude" v-model="form.latitude" type="number" step="0.0000001" class="mt-1 block w-full" />
                            </div>
                            <div>
                                <InputLabel for="longitude" value="Longitude" />
                                <TextInput id="longitude" v-model="form.longitude" type="number" step="0.0000001" class="mt-1 block w-full" />
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">3. SDM, Koleksi, Anggota &amp; Sarana</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div><InputLabel for="jumlah_pustakawan" value="Pustakawan *" /><TextInput id="jumlah_pustakawan" v-model="form.jumlah_pustakawan" type="number" min="0" class="mt-1 block w-full" required /></div>
                            <div><InputLabel for="jumlah_tenaga_teknis" value="Tenaga Teknis *" /><TextInput id="jumlah_tenaga_teknis" v-model="form.jumlah_tenaga_teknis" type="number" min="0" class="mt-1 block w-full" required /></div>
                            <div><InputLabel for="jumlah_anggota" value="Jumlah Anggota" /><TextInput id="jumlah_anggota" v-model="form.jumlah_anggota" type="number" min="0" class="mt-1 block w-full" /></div>
                            <div><InputLabel for="jumlah_judul_buku" value="Judul Buku *" /><TextInput id="jumlah_judul_buku" v-model="form.jumlah_judul_buku" type="number" min="0" class="mt-1 block w-full" required /></div>
                            <div><InputLabel for="jumlah_eksemplar_buku" value="Eksemplar Buku *" /><TextInput id="jumlah_eksemplar_buku" v-model="form.jumlah_eksemplar_buku" type="number" min="0" class="mt-1 block w-full" required /></div>
                            <div><InputLabel for="jumlah_koleksi_digital" value="Koleksi Digital *" /><TextInput id="jumlah_koleksi_digital" v-model="form.jumlah_koleksi_digital" type="number" min="0" class="mt-1 block w-full" required /></div>
                            <div><InputLabel for="luas_gedung" value="Luas Gedung (m²)" /><TextInput id="luas_gedung" v-model="form.luas_gedung" type="number" min="0" step="0.01" class="mt-1 block w-full" /></div>
                            <div><InputLabel for="jumlah_pengunjung_bulanan" value="Pengunjung / Bulan *" /><TextInput id="jumlah_pengunjung_bulanan" v-model="form.jumlah_pengunjung_bulanan" type="number" min="0" class="mt-1 block w-full" required /></div>
                            <div><InputLabel for="jam_operasional" value="Jam Operasional" /><TextInput id="jam_operasional" v-model="form.jam_operasional" type="text" class="mt-1 block w-full" /></div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">4. Status, TPBIS, Akreditasi &amp; Dokumen</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <InputLabel for="status" value="Status Verifikasi *" />
                                <select id="status" v-model="form.status" class="mt-1 block w-full md:w-1/2 rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                                    <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                            </div>
                            <div class="rounded-lg border border-teal-200 dark:border-teal-800 bg-teal-50/50 dark:bg-teal-900/20 p-3 space-y-2.5">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input v-model="form.badge_tpbis" type="checkbox" class="rounded border-gray-300 text-teal-600">
                                    <span class="text-sm font-medium text-teal-900 dark:text-teal-200">Sudah TPBIS</span>
                                </label>
                                <div v-if="form.badge_tpbis">
                                    <InputLabel for="form_tahun_tpbis" value="Tahun TPBIS" />
                                    <input
                                        id="form_tahun_tpbis"
                                        v-model="form.tahun_tpbis"
                                        type="number"
                                        min="1990"
                                        max="2100"
                                        placeholder="Contoh: 2026"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm"
                                    >
                                    <InputError :message="form.errors.tahun_tpbis" class="mt-1" />
                                </div>
                            </div>
                            <div class="rounded-lg border border-sky-200 dark:border-sky-800 bg-sky-50/50 dark:bg-sky-900/20 p-3 space-y-2.5">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input v-model="form.badge_akreditasi" type="checkbox" class="rounded border-gray-300 text-sky-600">
                                    <span class="text-sm font-medium text-sky-900 dark:text-sky-200">Sudah Akreditasi</span>
                                </label>
                                <div v-if="form.badge_akreditasi" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <InputLabel for="form_tahun_akreditasi" value="Tahun Akreditasi" />
                                        <input
                                            id="form_tahun_akreditasi"
                                            v-model="form.tahun_akreditasi"
                                            type="number"
                                            min="1990"
                                            max="2100"
                                            placeholder="Contoh: 2026"
                                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm"
                                        >
                                        <InputError :message="form.errors.tahun_akreditasi" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="status_akreditasi" value="Predikat Akreditasi" />
                                        <select id="status_akreditasi" v-model="form.status_akreditasi" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 text-sm">
                                            <option value="" disabled>-- Pilih Predikat (A / B / C) --</option>
                                            <option v-for="option in akreditasiOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                        </select>
                                        <InputError :message="form.errors.status_akreditasi" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="badge_catatan" value="Keterangan TPBIS & Akreditasi" />
                                <TextInput id="badge_catatan" v-model="form.badge_catatan" type="text" class="mt-1 block w-full" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="catatan_verifikasi" value="Catatan Verifikasi / Audit" />
                                <TextareaInput id="catatan_verifikasi" v-model="form.catatan_verifikasi" rows="2" class="mt-1 block w-full" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="dokumen_sk" value="Dokumen SK Pendirian / NPP (PDF/JPG/PNG, maks. 5 MB)" />
                                <input id="dokumen_sk" type="file" accept=".pdf,.jpg,.jpeg,.png" class="mt-2 block w-full text-sm text-gray-700 dark:text-gray-300" @change="handleFileChange">
                                <InputError :message="form.errors.dokumen_sk" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3">
                        <PrimaryButton type="submit" :disabled="form.processing">
                            {{ isEdit ? 'Simpan Semua Perubahan' : 'Simpan Perpustakaan Baru' }}
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
