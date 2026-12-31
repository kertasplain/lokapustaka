<script setup>
import LibraryBadges from '@/Components/LibraryBadges.vue';

defineProps({
    library: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const normalizeWebsiteUrl = (url) => {
    if (!url || typeof url !== 'string') {
        return null;
    }

    const trimmed = url.trim();
    if (!trimmed || trimmed === '-' || trimmed === '0') {
        return null;
    }

    if (/^https?:\/\//i.test(trimmed)) {
        return trimmed;
    }

    return `https://${trimmed}`;
};
</script>

<template>
    <div
        v-if="library"
        class="fixed inset-0 z-[1100] flex items-center justify-center p-4 bg-slate-950/65 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        @click.self="emit('close')"
    >
        <div class="w-full max-w-2xl rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="bg-gradient-to-r from-[#082558] to-[#1352B8] px-6 py-5 text-white flex items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="font-mono text-xs text-blue-200">NPP: {{ library.npp || '-' }}</div>
                    <h3 class="mt-1 text-lg font-bold leading-snug break-words">{{ library.nama }}</h3>
                    <div class="mt-2">
                        <LibraryBadges
                            :tpbis="library.badge_tpbis"
                            :tahun-tpbis="library.tahun_tpbis"
                            :akreditasi="library.badge_akreditasi"
                            :tahun-akreditasi="library.tahun_akreditasi"
                            :status="library.status || 'verified'"
                            :status-label="library.status_label || 'Terverifikasi'"
                            size="xs"
                        />
                    </div>
                </div>
                <button
                    type="button"
                    class="rounded-lg bg-white/15 p-1.5 text-white hover:bg-white/25 transition shrink-0"
                    aria-label="Tutup profil"
                    @click="emit('close')"
                >
                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <div class="p-6 overflow-y-auto space-y-5 text-sm">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 p-3 text-center">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Judul Buku</div>
                        <div class="mt-0.5 font-extrabold text-[#082558] dark:text-white">{{ formatNumber(library.jumlah_judul_buku) }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 p-3 text-center">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Eksemplar</div>
                        <div class="mt-0.5 font-extrabold text-[#0E9F8B] dark:text-teal-400">{{ formatNumber(library.jumlah_eksemplar_buku) }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 p-3 text-center">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Anggota</div>
                        <div class="mt-0.5 font-extrabold text-amber-600 dark:text-amber-400">{{ formatNumber(library.jumlah_anggota) }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/60 dark:border-slate-700/60 p-3 text-center">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Kunjungan/Bln</div>
                        <div class="mt-0.5 font-extrabold text-[#1352B8] dark:text-blue-400">{{ formatNumber(library.jumlah_pengunjung_bulanan) }}</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <dl class="space-y-2">
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Jenis</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.jenis_label }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Sub Jenis</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.sub_jenis_perpustakaan || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Lembaga Induk</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.lembaga_induk || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Kelembagaan</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.status_kelembagaan || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Status TPBIS</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">
                                {{ library.badge_tpbis ? `Sudah TPBIS${library.tahun_tpbis ? ` (${library.tahun_tpbis})` : ''}` : 'Belum' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Status Akreditasi</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">
                                {{ library.badge_akreditasi ? `Sudah Akreditasi${library.tahun_akreditasi ? ` (${library.tahun_akreditasi})` : ''}` : 'Belum' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Peringkat Akreditasi</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.akreditasi_label || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Tahun Berdiri</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.tahun_berdiri || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Jam Layanan</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.jam_operasional || '-' }}</dd>
                        </div>
                    </dl>

                    <dl class="space-y-2">
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Pengelola</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.nama_pengelola || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Kontak</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.kontak_pengelola || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Email</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right break-all">{{ library.email_pengelola || '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Koleksi Digital</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ formatNumber(library.jumlah_koleksi_digital) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                            <dt class="text-slate-500 dark:text-slate-400">Luas Gedung</dt>
                            <dd class="font-medium text-slate-900 dark:text-white text-right">{{ library.luas_gedung ? `${library.luas_gedung} m²` : '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 p-4 space-y-1.5">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide">Alamat &amp; Wilayah</div>
                    <div class="text-slate-900 dark:text-white font-medium">{{ library.alamat }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        {{ [library.desa, library.kecamatan ? `KEC. ${library.kecamatan}` : null, library.kode_pos ? `KODE POS ${library.kode_pos}` : null, 'KABUPATEN MAGELANG, JAWA TENGAH'].filter(Boolean).join(', ') }}
                    </div>
                    <div class="flex flex-wrap items-center gap-4 pt-1">
                        <a
                            v-if="library.latitude && library.longitude"
                            :href="`https://www.google.com/maps?q=${library.latitude},${library.longitude}`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                        >
                            Buka Lokasi di Peta &rarr;
                        </a>
                        <a
                            v-if="normalizeWebsiteUrl(library.website)"
                            :href="normalizeWebsiteUrl(library.website)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-teal-700 dark:text-teal-400 hover:underline"
                        >
                            Kunjungi Website &nearr;
                        </a>
                    </div>
                </div>

                <div v-if="library.badge_catatan" class="text-xs text-slate-500 dark:text-slate-400">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Keterangan TPBIS &amp; Akreditasi:</span> {{ library.badge_catatan }}
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                <button
                    type="button"
                    class="rounded-lg bg-[#1352B8] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0B3B8C] transition"
                    @click="emit('close')"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
</template>
