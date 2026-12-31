<script setup>
import { watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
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
    logs: Array,
});

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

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

const submitDecision = (keputusan) => {
    form.keputusan = keputusan;
    form.post(route('bidang.verifikasi.decide', props.perpustakaan.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('catatan');
        },
    });
};

const submitBadges = () => {
    badgeForm.patch(route('bidang.verifikasi.badges', props.perpustakaan.id), {
        preserveScroll: true,
    });
};

const statusBadgeClass = (value) => {
    switch (value) {
        case 'verified':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'pending':
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300';
        case 'revision':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';
        case 'suspended':
            return 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/20 dark:bg-purple-950/60 dark:text-purple-300';
        default:
            return 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300';
    }
};
</script>

<template>
    <AppLayout :title="`Verifikasi: ${perpustakaan.nama}`">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        {{ perpustakaan.nama }}
                    </h2>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2">
                        <p class="text-xs font-mono font-semibold text-[#1352B8] dark:text-blue-400">
                            NPP: {{ perpustakaan.npp }}
                        </p>
                        <span
                            v-if="perpustakaan.badge_tpbis"
                            class="inline-flex rounded-full bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300 px-2.5 py-0.5 text-[11px] font-bold"
                        >
                            SUDAH TPBIS<template v-if="perpustakaan.tahun_tpbis"> ({{ perpustakaan.tahun_tpbis }})</template>
                        </span>
                        <span
                            v-if="perpustakaan.badge_akreditasi"
                            class="inline-flex rounded-full bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300 px-2.5 py-0.5 text-[11px] font-bold"
                        >
                            SUDAH AKREDITASI<template v-if="perpustakaan.tahun_akreditasi"> ({{ perpustakaan.tahun_akreditasi }})</template>
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold" :class="statusBadgeClass(perpustakaan.status)">
                        {{ perpustakaan.status_label }}
                    </span>
                    <Link
                        :href="route('bidang.verifikasi.index')"
                        class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                    >
                        &larr; Kembali ke Antrean
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ $page.props.flash.success }}
                </div>

                <div
                    v-if="$page.props.flash?.error"
                    class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 px-4 py-3 text-sm text-rose-800 dark:text-rose-200"
                >
                    {{ $page.props.flash.error }}
                </div>

                <!-- Summary Detail Grid -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                    <div>
                        <h3 class="font-bold text-[#082558] dark:text-white mb-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                            Identitas &amp; Pengelola
                        </h3>
                        <dl class="space-y-2.5">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Jenis</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.jenis_label }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Sub Jenis Perpustakaan</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.sub_jenis_perpustakaan || '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Lembaga Induk</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.lembaga_induk || '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Status Kelembagaan</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.status_kelembagaan || '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Akreditasi</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.akreditasi_label }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Pengelola Unit</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.nama_pengelola || perpustakaan.pengelola_nama }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Kontak Pengelola</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.kontak_pengelola || '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Email Pengelola / Akun</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right break-all">{{ perpustakaan.email_pengelola || perpustakaan.pengelola_email }}</dd></div>
                        </dl>
                    </div>

                    <div>
                        <h3 class="font-bold text-[#082558] dark:text-white mb-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                            Lokasi (Kabupaten Magelang)
                        </h3>
                        <dl class="space-y-2.5">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Kecamatan</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.kecamatan || '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Desa / Kelurahan</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.desa || '-' }}</dd></div>
                            <div><dt class="text-slate-500 dark:text-slate-400">Alamat</dt><dd class="mt-1 font-medium text-slate-900 dark:text-slate-100">{{ perpustakaan.alamat }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Koordinat</dt><dd class="font-mono text-xs font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.latitude && perpustakaan.longitude ? `${perpustakaan.latitude}, ${perpustakaan.longitude}` : '-' }}</dd></div>
                        </dl>
                    </div>

                    <div>
                        <h3 class="font-bold text-[#082558] dark:text-white mb-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                            SDM, Koleksi &amp; Anggota
                        </h3>
                        <dl class="space-y-2.5">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Pustakawan</dt><dd class="font-semibold text-slate-900 dark:text-slate-100">{{ formatNumber(perpustakaan.jumlah_pustakawan) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Tenaga Teknis</dt><dd class="font-semibold text-slate-900 dark:text-slate-100">{{ formatNumber(perpustakaan.jumlah_tenaga_teknis) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Judul Buku</dt><dd class="font-semibold text-slate-900 dark:text-slate-100">{{ formatNumber(perpustakaan.jumlah_judul_buku) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Eksemplar Buku</dt><dd class="font-semibold text-slate-900 dark:text-slate-100">{{ formatNumber(perpustakaan.jumlah_eksemplar_buku) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Koleksi Digital</dt><dd class="font-semibold text-slate-900 dark:text-slate-100">{{ formatNumber(perpustakaan.jumlah_koleksi_digital) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Jumlah Anggota</dt><dd class="font-bold text-[#1352B8] dark:text-blue-400">{{ formatNumber(perpustakaan.jumlah_anggota) }}</dd></div>
                        </dl>
                    </div>

                    <div>
                        <h3 class="font-bold text-[#082558] dark:text-white mb-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                            Sarana &amp; Legalitas
                        </h3>
                        <dl class="space-y-2.5">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Luas Gedung</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.luas_gedung ? `${perpustakaan.luas_gedung} m²` : '-' }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Pengunjung / Bulan</dt><dd class="font-semibold text-slate-900 dark:text-slate-100 text-right">{{ formatNumber(perpustakaan.jumlah_pengunjung_bulanan) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500 dark:text-slate-400">Jam Operasional</dt><dd class="font-medium text-slate-900 dark:text-slate-100 text-right">{{ perpustakaan.jam_operasional || '-' }}</dd></div>
                            <div class="pt-2">
                                <a
                                    v-if="perpustakaan.has_dokumen"
                                    :href="perpustakaan.dokumen_url"
                                    target="_blank"
                                    class="inline-flex items-center rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-3.5 py-2 text-xs font-bold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition"
                                >
                                    Lihat / Unduh Dokumen SK
                                </a>
                                <span v-else class="text-xs text-slate-500 dark:text-slate-400 italic">Tidak ada dokumen SK terlampir.</span>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Status TPBIS & AKREDITASI -->
                <div
                    v-if="perpustakaan.can_manage_badges"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            Status TPBIS &amp; Akreditasi
                        </h3>
                        <span v-if="perpustakaan.badge_updated_at" class="text-xs text-slate-500 dark:text-slate-400">
                            Terakhir diubah: {{ perpustakaan.badge_updated_at }} ({{ perpustakaan.badge_updater_nama || '-' }})
                        </span>
                    </div>
                    <form class="space-y-4" @submit.prevent="submitBadges">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="rounded-xl border border-teal-200 dark:border-teal-800 bg-teal-50/50 dark:bg-teal-950/25 p-4 space-y-3">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input v-model="badgeForm.badge_tpbis" type="checkbox" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                    <span class="text-sm font-bold text-teal-900 dark:text-teal-200">Sudah TPBIS</span>
                                </label>
                                <div v-if="badgeForm.badge_tpbis">
                                    <InputLabel for="tahun_tpbis" value="Tahun TPBIS" />
                                    <input
                                        id="tahun_tpbis"
                                        v-model="badgeForm.tahun_tpbis"
                                        type="number"
                                        min="1990"
                                        max="2100"
                                        placeholder="Contoh: 2026"
                                        class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm"
                                    >
                                    <InputError :message="badgeForm.errors.tahun_tpbis" class="mt-1" />
                                </div>
                            </div>
                            <div class="rounded-xl border border-sky-200 dark:border-sky-800 bg-sky-50/50 dark:bg-sky-950/25 p-4 space-y-3">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input v-model="badgeForm.badge_akreditasi" type="checkbox" class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                    <span class="text-sm font-bold text-sky-900 dark:text-sky-200">Sudah Akreditasi</span>
                                </label>
                                <div v-if="badgeForm.badge_akreditasi" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <InputLabel for="tahun_akreditasi" value="Tahun Akreditasi" />
                                        <input
                                            id="tahun_akreditasi"
                                            v-model="badgeForm.tahun_akreditasi"
                                            type="number"
                                            min="1990"
                                            max="2100"
                                            placeholder="Contoh: 2026"
                                            class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm"
                                        >
                                        <InputError :message="badgeForm.errors.tahun_akreditasi" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="status_akreditasi" value="Predikat Akreditasi" />
                                        <select
                                            id="status_akreditasi"
                                            v-model="badgeForm.status_akreditasi"
                                            required
                                            class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm"
                                        >
                                            <option value="" disabled>-- Pilih Predikat (A / B / C) --</option>
                                            <option v-for="option in akreditasiOptions" :key="option.value" :value="option.value">
                                                {{ option.label }}
                                            </option>
                                        </select>
                                        <InputError :message="badgeForm.errors.status_akreditasi" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <InputLabel for="badge_catatan" value="Keterangan TPBIS & Akreditasi (Opsional)" />
                            <TextareaInput
                                id="badge_catatan"
                                v-model="badgeForm.badge_catatan"
                                rows="2"
                                class="mt-1 block w-full"
                                placeholder="Contoh: Nomor sertifikat akreditasi / keterangan penetapan TPBIS"
                            />
                            <InputError :message="badgeForm.errors.badge_catatan" class="mt-1" />
                        </div>
                        <div class="flex justify-end">
                            <PrimaryButton type="submit" :disabled="badgeForm.processing">
                                Simpan Status TPBIS &amp; Akreditasi
                            </PrimaryButton>
                        </div>
                    </form>
                </div>

                <!-- Keputusan Verifikasi -->
                <div
                    v-if="perpustakaan.can_verify"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4"
                >
                    <h3 class="text-base font-bold text-[#082558] dark:text-white">
                        Keputusan Verifikasi Bidang Perpustakaan
                    </h3>
                    <div>
                        <InputLabel for="catatan" value="Catatan Verifikasi / Perbaikan" />
                        <TextareaInput
                            id="catatan"
                            v-model="form.catatan"
                            rows="3"
                            class="mt-1 block w-full"
                            placeholder="Opsional saat menyetujui; wajib diisi jika mengembalikan data untuk revisi."
                        />
                        <InputError :message="form.errors.catatan" class="mt-1" />
                        <InputError :message="form.errors.keputusan" class="mt-1" />
                    </div>
                    <div class="flex flex-wrap justify-end gap-3">
                        <button
                            type="button"
                            :disabled="form.processing"
                            class="inline-flex items-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500 disabled:opacity-50 transition"
                            @click="submitDecision('revision')"
                        >
                            Kembalikan untuk Revisi
                        </button>
                        <button
                            type="button"
                            :disabled="form.processing"
                            class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500 disabled:opacity-50 transition"
                            @click="submitDecision('verified')"
                        >
                            Setujui (Terverifikasi)
                        </button>
                    </div>
                </div>

                <!-- Rekap Kunjungan Bulanan (Read-only) -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200/80 dark:border-slate-800">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">Rekap Kunjungan Bulanan</h3>
                    </div>
                    <p v-if="kunjunganBulanans.length === 0" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        Belum ada rekap kunjungan bulanan.
                    </p>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr class="text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    <th class="px-6 py-3">Periode</th>
                                    <th class="px-4 py-3">Kunjungan</th>
                                    <th class="px-4 py-3">Anggota Baru</th>
                                    <th class="px-6 py-3">Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                                <tr v-for="item in kunjunganBulanans" :key="item.id">
                                    <td class="px-6 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ item.periode_label }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-300">{{ formatNumber(item.jumlah_kunjungan) }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-300">{{ formatNumber(item.jumlah_anggota_baru) }}</td>
                                    <td class="px-6 py-3 text-slate-500 dark:text-slate-400">{{ item.catatan || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Riwayat Verifikasi -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6">
                    <h3 class="text-base font-bold text-[#082558] dark:text-white mb-4">Riwayat Verifikasi</h3>
                    <p v-if="logs.length === 0" class="text-sm text-slate-500 dark:text-slate-400">
                        Belum ada riwayat verifikasi.
                    </p>
                    <ul v-else class="divide-y divide-slate-200/70 dark:divide-slate-800 text-sm">
                        <li v-for="log in logs" :key="log.id" class="py-3 flex flex-col sm:flex-row sm:justify-between gap-1">
                            <div>
                                <p class="font-semibold text-slate-900 dark:text-slate-100">
                                    {{ log.status_sebelumnya_label }} &rarr; {{ log.status_sesudahnya_label }}
                                </p>
                                <p v-if="log.catatan" class="text-slate-600 dark:text-slate-300 mt-0.5">{{ log.catatan }}</p>
                                <p class="text-xs text-slate-400 mt-0.5">Oleh: {{ log.verifikator_nama }}</p>
                            </div>
                            <span class="text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ log.created_at }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
