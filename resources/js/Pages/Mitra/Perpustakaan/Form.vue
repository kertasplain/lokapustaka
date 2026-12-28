<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    perpustakaan: {
        type: Object,
        default: null,
    },
    provinsis: Array,
    kabupatens: Array,
    jenisOptions: Array,
    akreditasiOptions: Array,
});

const isEdit = computed(() => props.perpustakaan !== null);

const form = useForm({
    npp: props.perpustakaan?.npp ?? '',
    nama: props.perpustakaan?.nama ?? '',
    jenis_perpustakaan: props.perpustakaan?.jenis_perpustakaan ?? 'umum',
    status_kelembagaan: props.perpustakaan?.status_kelembagaan ?? '',
    provinsi_id: props.perpustakaan?.provinsi_id ?? '',
    kabupaten_id: props.perpustakaan?.kabupaten_id ?? '',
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
    luas_gedung: props.perpustakaan?.luas_gedung ?? '',
    jumlah_pengunjung_bulanan: props.perpustakaan?.jumlah_pengunjung_bulanan ?? 0,
    status_akreditasi: props.perpustakaan?.status_akreditasi ?? 'belum',
    jam_operasional: props.perpustakaan?.jam_operasional ?? '',
    dokumen_sk: null,
    submit_action: 'draft',
});

const filteredKabupatens = computed(() => {
    if (!form.provinsi_id) {
        return [];
    }

    return props.kabupatens.filter(
        (item) => Number(item.provinsi_id) === Number(form.provinsi_id),
    );
});

const handleProvinsiChange = () => {
    const stillValid = filteredKabupatens.value.some(
        (item) => Number(item.id) === Number(form.kabupaten_id),
    );
    if (!stillValid) {
        form.kabupaten_id = '';
    }
};

const handleFileChange = (event) => {
    form.dokumen_sk = event.target.files?.[0] ?? null;
};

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
    <AppLayout :title="isEdit ? 'Edit Perpustakaan NPP' : 'Tambah Perpustakaan NPP'">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ isEdit ? 'Edit Profil Perpustakaan NPP' : 'Tambah Profil Perpustakaan NPP' }}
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
                    v-if="isEdit && perpustakaan.status === 'revision' && perpustakaan.catatan_verifikasi"
                    class="rounded-md bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-4 text-sm text-red-700 dark:text-red-300"
                >
                    <p class="font-semibold">Catatan Perbaikan dari Verifikator:</p>
                    <p class="mt-1">{{ perpustakaan.catatan_verifikasi }}</p>
                </div>

                <form class="space-y-6" @submit.prevent="submit('draft')">
                    <!-- Identitas -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            1. Identitas Perpustakaan
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="npp" value="NPP (16 Digit Angka) *" />
                                <TextInput id="npp" v-model="form.npp" type="text" maxlength="16" class="mt-1 block w-full font-mono" placeholder="Contoh: 3273011234567890" required />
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
                                <InputLabel for="status_kelembagaan" value="Status Kelembagaan" />
                                <TextInput id="status_kelembagaan" v-model="form.status_kelembagaan" type="text" class="mt-1 block w-full" placeholder="Contoh: Negeri / Swasta / Komunitas" />
                                <InputError :message="form.errors.status_kelembagaan" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- Lokasi -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            2. Lokasi & Wilayah
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="provinsi_id" value="Provinsi *" />
                                <select id="provinsi_id" v-model="form.provinsi_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" @change="handleProvinsiChange">
                                    <option value="">-- Pilih Provinsi --</option>
                                    <option v-for="prov in provinsis" :key="prov.id" :value="prov.id">
                                        {{ prov.nama }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.provinsi_id" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="kabupaten_id" value="Kabupaten / Kota *" />
                                <select id="kabupaten_id" v-model="form.kabupaten_id" :disabled="!form.provinsi_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:opacity-50">
                                    <option value="">-- Pilih Kabupaten/Kota --</option>
                                    <option v-for="kab in filteredKabupatens" :key="kab.id" :value="kab.id">
                                        {{ kab.nama }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.kabupaten_id" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="kecamatan" value="Kecamatan" />
                                <TextInput id="kecamatan" v-model="form.kecamatan" type="text" class="mt-1 block w-full" />
                                <InputError :message="form.errors.kecamatan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="desa" value="Desa / Kelurahan" />
                                <TextInput id="desa" v-model="form.desa" type="text" class="mt-1 block w-full" />
                                <InputError :message="form.errors.desa" class="mt-1" />
                            </div>
                            <div class="md:col-span-2">
                                <InputLabel for="alamat" value="Alamat Lengkap *" />
                                <textarea id="alamat" v-model="form.alamat" rows="3" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required />
                                <InputError :message="form.errors.alamat" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="latitude" value="Latitude" />
                                <TextInput id="latitude" v-model="form.latitude" type="number" step="0.0000001" class="mt-1 block w-full" placeholder="-6.9174639" />
                                <InputError :message="form.errors.latitude" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="longitude" value="Longitude" />
                                <TextInput id="longitude" v-model="form.longitude" type="number" step="0.0000001" class="mt-1 block w-full" placeholder="107.6191228" />
                                <InputError :message="form.errors.longitude" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- SDM & Koleksi -->
                    <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-200 dark:border-gray-700 pb-2">
                            3. SDM & Koleksi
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
                            4. Sarana & Layanan
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="luas_gedung" value="Luas Gedung (m²)" />
                                <TextInput id="luas_gedung" v-model="form.luas_gedung" type="number" min="0" step="0.01" class="mt-1 block w-full" />
                                <InputError :message="form.errors.luas_gedung" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="jumlah_pengunjung_bulanan" value="Jumlah Pengunjung / Bulan *" />
                                <TextInput id="jumlah_pengunjung_bulanan" v-model="form.jumlah_pengunjung_bulanan" type="number" min="0" class="mt-1 block w-full" required />
                                <InputError :message="form.errors.jumlah_pengunjung_bulanan" class="mt-1" />
                            </div>
                            <div>
                                <InputLabel for="status_akreditasi" value="Status Akreditasi *" />
                                <select id="status_akreditasi" v-model="form.status_akreditasi" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option v-for="option in akreditasiOptions" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.status_akreditasi" class="mt-1" />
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
                            5. Legalitas & Dokumen Pendukung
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
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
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
                        <SecondaryButton type="button" :disabled="form.processing" @click="submit('draft')">
                            Simpan sebagai Draft
                        </SecondaryButton>
                        <PrimaryButton type="button" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="submit('pending')">
                            Ajukan Verifikasi
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
