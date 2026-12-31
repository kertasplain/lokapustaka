<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    perpustakaan: {
        type: Object,
        default: null,
    },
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
});

const isEdit = computed(() => props.perpustakaan !== null);
const isVerified = computed(() => props.perpustakaan?.status === 'verified');
const availableDesas = computed(() => props.desasByKecamatan?.[form.kecamatan] ?? []);

const form = useForm({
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
    jam_operasional: props.perpustakaan?.jam_operasional ?? '',
    dokumen_sk: null,
    submit_action: isVerified.value ? 'verified' : 'draft',
});

const sudahAkreditasi = ref(
    Boolean(props.perpustakaan?.status_akreditasi && props.perpustakaan.status_akreditasi !== 'belum'),
);

const handleFileChange = (event) => {
    form.dokumen_sk = event.target.files?.[0] ?? null;
};

watch(sudahAkreditasi, (checked) => {
    if (!checked) {
        form.status_akreditasi = 'belum';
    } else if (!form.status_akreditasi || form.status_akreditasi === 'belum') {
        form.status_akreditasi = 'a';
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

const submit = (action) => {
    form.submit_action = action;

    if (isEdit.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(route('mitra.perpustakaan.update', props.perpustakaan.id), {
            forceFormData: true,
        });
        return;
    }

    form.post(route('mitra.perpustakaan.store'), {
        forceFormData: true,
    });
};
</script>

<template>
    <AppLayout :title="isEdit ? 'Edit Direktori Perpustakaan' : 'Tambah Direktori Perpustakaan'">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ isEdit ? 'Edit Profil Direktori Perpustakaan' : 'Tambah Profil Direktori Perpustakaan' }}
                </h2>
                <Link
                    :href="isEdit ? route('mitra.perpustakaan.show', perpustakaan.id) : route('mitra.perpustakaan.index')"
                    class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline"
                >
                    &larr; Kembali
                </Link>
            </div>
        </template>

        <div class="py-10">
            <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <div
                    v-if="isEdit && isVerified"
                    class="rounded-md bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    <p class="font-semibold">Pembaruan Data Perpustakaan Terverifikasi</p>
                    <p class="mt-1">Anda dapat memperbarui data perpustakaan, pengelola, jumlah koleksi, dan jumlah anggota kapan saja. Status <strong>Terverifikasi</strong> dan NPP tetap terjaga.</p>
                </div>

                <div
                    v-if="isEdit && perpustakaan.status === 'revision' && perpustakaan.catatan_verifikasi"
                    class="rounded-md bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-4 text-sm text-red-700 dark:text-red-300"
                >
                    <p class="font-semibold">Catatan Perbaikan dari Verifikator:</p>
                    <p class="mt-1">{{ perpustakaan.catatan_verifikasi }}</p>
                </div>

                <form class="space-y-6" @submit.prevent="submit(isVerified ? 'verified' : 'draft')">
                    <!-- Identitas & Pengelola -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            1. Identitas &amp; Data Pengelola Perpustakaan
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="npp" value="NPP (16 Digit Angka) *" />
                                <TextInput id="npp" v-model="form.npp" type="text" maxlength="16" :readonly="isVerified" class="mt-1 block w-full font-mono" :class="{ 'opacity-70 bg-gray-100 dark:bg-gray-900': isVerified }" placeholder="Contoh: 3308081234567890" required />
                                <InputError :message="form.errors.npp" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="nama" value="Nama Perpustakaan *" />
                                <TextInput id="nama" v-model="form.nama" type="text" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.nama" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jenis_perpustakaan" value="Jenis Perpustakaan *" />
                                <select id="jenis_perpustakaan" v-model="form.jenis_perpustakaan" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option v-for="option in jenisOptions" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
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
                                <TextInput id="status_kelembagaan" v-model="form.status_kelembagaan" type="text" class="mt-1 block w-full" placeholder="Contoh: Negeri / Swasta / Komunitas" />
                                <InputError :message="form.errors.status_kelembagaan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="nama_pengelola" value="Nama Pengelola / Kepala Perpustakaan" />
                                <TextInput id="nama_pengelola" v-model="form.nama_pengelola" type="text" class="mt-1 block w-full" placeholder="Contoh: Budi Santoso" />
                                <InputError :message="form.errors.nama_pengelola" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="kontak_pengelola" value="No. HP / WhatsApp Pengelola" />
                                <TextInput id="kontak_pengelola" v-model="form.kontak_pengelola" type="text" class="mt-1 block w-full" placeholder="Contoh: 081234567890" />
                                <InputError :message="form.errors.kontak_pengelola" class="mt-1" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="email_pengelola" value="Email Pengelola" />
                                <TextInput id="email_pengelola" v-model="form.email_pengelola" type="email" class="mt-1 block w-full" placeholder="pengelola@perpustakaan.id" />
                                <InputError :message="form.errors.email_pengelola" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Lokasi -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 dark:border-gray-700 pb-2">
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                                2. Lokasi &amp; Wilayah
                            </h3>
                            <span class="inline-flex items-center rounded-full bg-indigo-50 dark:bg-indigo-900/50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 dark:text-indigo-200">
                                {{ wilayah }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="kecamatan" value="Kecamatan (Kabupaten Magelang) *" />
                                <select id="kecamatan" v-model="form.kecamatan" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                    <option value="">-- Pilih Kecamatan --</option>
                                    <option v-for="kec in kecamatans" :key="kec.id" :value="kec.nama">
                                        {{ kec.nama }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.kecamatan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="desa" value="Desa / Kelurahan" />
                                <select
                                    id="desa"
                                    v-model="form.desa"
                                    :disabled="!form.kecamatan"
                                    class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-slate-100 disabled:opacity-60 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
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
                                <TextareaInput id="alamat" v-model="form.alamat" rows="3" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.alamat" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="latitude" value="Latitude" />
                                <TextInput id="latitude" v-model="form.latitude" type="number" step="0.0000001" class="mt-1 block w-full" placeholder="-7.5892100" />
                                <InputError :message="form.errors.latitude" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="longitude" value="Longitude" />
                                <TextInput id="longitude" v-model="form.longitude" type="number" step="0.0000001" class="mt-1 block w-full" placeholder="110.2206500" />
                                <InputError :message="form.errors.longitude" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- SDM, Koleksi & Anggota -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            3. SDM, Koleksi &amp; Anggota
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <InputLabel for="jumlah_pustakawan" value="Jumlah Pustakawan *" />
                                <TextInput id="jumlah_pustakawan" v-model="form.jumlah_pustakawan" type="number" min="0" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.jumlah_pustakawan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jumlah_tenaga_teknis" value="Jumlah Tenaga Teknis *" />
                                <TextInput id="jumlah_tenaga_teknis" v-model="form.jumlah_tenaga_teknis" type="number" min="0" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.jumlah_tenaga_teknis" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jumlah_anggota" value="Jumlah Anggota Terdaftar *" />
                                <TextInput id="jumlah_anggota" v-model="form.jumlah_anggota" type="number" min="0" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.jumlah_anggota" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jumlah_judul_buku" value="Total Judul Buku *" />
                                <TextInput id="jumlah_judul_buku" v-model="form.jumlah_judul_buku" type="number" min="0" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.jumlah_judul_buku" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jumlah_eksemplar_buku" value="Total Eksemplar Buku *" />
                                <TextInput id="jumlah_eksemplar_buku" v-model="form.jumlah_eksemplar_buku" type="number" min="0" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.jumlah_eksemplar_buku" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jumlah_koleksi_digital" value="Total Koleksi Digital *" />
                                <TextInput id="jumlah_koleksi_digital" v-model="form.jumlah_koleksi_digital" type="number" min="0" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.jumlah_koleksi_digital" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Sarana & Layanan -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            4. Sarana &amp; Layanan
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="luas_gedung" value="Luas Gedung (m²)" />
                                <TextInput id="luas_gedung" v-model="form.luas_gedung" type="number" min="0" step="0.01" class="mt-1 block w-full" />
                                <InputError :message="form.errors.luas_gedung" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jumlah_pengunjung_bulanan" value="Rata-rata Pengunjung / Bulan *" />
                                <TextInput id="jumlah_pengunjung_bulanan" v-model="form.jumlah_pengunjung_bulanan" type="number" min="0" class="mt-1 block w-full" required />
                                <p class="mt-1 text-xs text-gray-500">Akan otomatis tersinkronisasi saat Anda mengisi Rekap Kunjungan Bulanan.</p>
                                <InputError :message="form.errors.jumlah_pengunjung_bulanan" class="mt-1" />
                            </div>
                            <div class="rounded-lg border border-sky-200 dark:border-sky-800 bg-sky-50/50 dark:bg-sky-900/20 p-3 space-y-2.5">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input v-model="sudahAkreditasi" type="checkbox" class="rounded border-gray-300 text-sky-600 focus:ring-sky-500">
                                    <span class="text-sm font-medium text-sky-900 dark:text-sky-200">Sudah Akreditasi</span>
                                </label>
                                <div v-if="sudahAkreditasi">
                                    <InputLabel for="status_akreditasi" value="Predikat Akreditasi *" />
                                    <select id="status_akreditasi" v-model="form.status_akreditasi" required class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                        <option v-for="option in akreditasiOptions" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                    <InputError :message="form.errors.status_akreditasi" class="mt-1" />
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Status <strong>Sudah TPBIS</strong> hanya ditetapkan oleh Admin Bidang Perpustakaan berdasarkan data.
                                </p>
                            </div>
                            <div>
                                <InputLabel for="jam_operasional" value="Jam Operasional" />
                                <TextInput id="jam_operasional" v-model="form.jam_operasional" type="text" class="mt-1 block w-full" placeholder="Contoh: Senin - Jumat, 08:00 - 16:00" />
                                <InputError :message="form.errors.jam_operasional" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Legalitas & Dokumen -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            5. Legalitas &amp; Dokumen Pendukung
                        </h3>
                        <div>
                            <InputLabel for="dokumen_sk" value="Upload SK Pendirian / Sertifikat NPP (PDF/JPG/PNG, maks. 5 MB)" />
                            <input
                                id="dokumen_sk"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                class="mt-2 block w-full text-sm text-gray-700 dark:text-gray-300 file:me-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                                @change="handleFileChange"
                            >
                            <p v-if="!isVerified" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Wajib diunggah saat menekan tombol "Ajukan Verifikasi".
                            </p>
                            <p v-if="isEdit && perpustakaan.has_dokumen" class="mt-2 text-xs text-gray-600 dark:text-gray-300">
                                Dokumen tersimpan:
                                <a :href="perpustakaan.dokumen_url" target="_blank" class="text-indigo-600 dark:text-indigo-400 underline">
                                    Lihat Dokumen SK Saat Ini
                                </a>
                            </p>
                            <InputError :message="form.errors.dokumen_sk" class="mt-1" />
                            <InputError :message="form.errors.submit_action" class="mt-1" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <template v-if="isVerified">
                            <PrimaryButton type="button" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="submit('verified')">
                                Simpan Perubahan Data
                            </PrimaryButton>
                        </template>
                        <template v-else>
                            <SecondaryButton type="button" :disabled="form.processing" @click="submit('draft')">
                                Simpan sebagai Draft
                            </SecondaryButton>
                            <PrimaryButton type="button" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="submit('pending')">
                                Ajukan Verifikasi
                            </PrimaryButton>
                        </template>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
