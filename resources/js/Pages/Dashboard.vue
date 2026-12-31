<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    roleTitle: {
        type: String,
        default: 'Dashboard',
    },
    roleSubtitle: {
        type: String,
        default: '',
    },
    wilayah: {
        type: String,
        default: null,
    },
    mitraStats: {
        type: Object,
        default: null,
    },
    belumRekapList: {
        type: Array,
        default: () => [],
    },
    claimRequests: {
        type: Array,
        default: () => [],
    },
    canSubmitClaim: {
        type: Boolean,
        default: true,
    },
    latestRejectedClaim: {
        type: Object,
        default: null,
    },
    bidangStats: {
        type: Object,
        default: null,
    },
    invalidWhatsappStats: {
        type: Object,
        default: null,
    },
    globalStats: {
        type: Object,
        default: null,
    },
    inlisliteSummary: {
        type: Object,
        default: null,
    },
    rekapMagelang: {
        type: Object,
        default: null,
    },
    eventSummary: {
        type: Object,
        default: null,
    },
    isPustakawanDashboard: {
        type: Boolean,
        default: false,
    },
    canVerifyPerpustakaan: {
        type: Boolean,
        default: false,
    },
});

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const maxJenisTotal = computed(() => {
    const list = props.rekapMagelang?.per_jenis ?? props.globalStats?.per_jenis ?? [];
    return Math.max(1, ...list.map((item) => Number(item.total ?? 0)));
});

const maxKecamatanTotal = computed(() => {
    const list = props.rekapMagelang?.top_kecamatan ?? props.globalStats?.top_kecamatan ?? [];
    return Math.max(1, ...list.map((item) => Number(item.total ?? 0)));
});

const refreshCache = () => {
    router.post(route('superadmin.dashboard.refresh-cache'));
};

const showClaimForm = ref(false);
const claimQuery = ref('');
const claimResults = ref([]);
const claimSearching = ref(false);
const claimAttempted = ref(false);
const selectedClaimLibrary = ref(null);
let claimTimer = null;

const claimForm = useForm({
    perpustakaan_id: null,
    catatan_pemohon: '',
});

const runClaimSearch = async (query) => {
    const trimmed = query.trim();
    if (trimmed.length < 2) {
        claimResults.value = [];
        claimAttempted.value = false;
        claimSearching.value = false;
        return;
    }

    claimSearching.value = true;
    claimAttempted.value = true;

    try {
        const res = await fetch(`${route('register.perpustakaan.search')}?q=${encodeURIComponent(trimmed)}`, {
            headers: { Accept: 'application/json' },
        });
        claimResults.value = res.ok ? await res.json() : [];
    } catch {
        claimResults.value = [];
    } finally {
        claimSearching.value = false;
    }
};

watch(claimQuery, (val) => {
    if (claimTimer) {
        clearTimeout(claimTimer);
    }
    if (!showClaimForm.value || selectedClaimLibrary.value) {
        return;
    }
    claimTimer = setTimeout(() => runClaimSearch(val), 300);
});

onBeforeUnmount(() => {
    if (claimTimer) {
        clearTimeout(claimTimer);
    }
});

const selectClaimLibrary = (item) => {
    selectedClaimLibrary.value = item;
    claimForm.perpustakaan_id = item.id;
    claimResults.value = [];
    claimAttempted.value = false;
    claimForm.clearErrors('perpustakaan_id');
};

const clearClaimLibrary = () => {
    selectedClaimLibrary.value = null;
    claimForm.perpustakaan_id = null;
    claimQuery.value = '';
    claimResults.value = [];
    claimAttempted.value = false;
};

const submitClaim = () => {
    claimForm.post(route('mitra.klaim.store'), {
        preserveScroll: true,
        onSuccess: () => {
            clearClaimLibrary();
            claimForm.reset();
            showClaimForm.value = false;
        },
    });
};

const claimStatusClass = (status) => {
    switch (status) {
        case 'approved':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'rejected':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';
        default:
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300';
    }
};
</script>

<template>
    <AppLayout :title="roleTitle">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        {{ roleTitle }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Ringkasan pendataan dan aktivitas terkini.
                    </p>
                </div>
                <span
                    v-if="wilayah"
                    class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-3 py-1 text-xs font-semibold text-[#1352B8] dark:text-blue-300"
                >
                    <span class="size-1.5 rounded-full bg-[#0E9F8B]" />
                    {{ wilayah }}
                </span>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.success }}
                </div>

                <div v-if="$page.props.flash?.error" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200">
                    {{ $page.props.flash.error }}
                </div>

                <!-- Welcome Institutional Hero Card -->
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#061B40] via-[#0B3B8C] to-[#0D6E8A] text-white shadow-lg p-6 sm:p-7">
                    <div class="absolute inset-0 perpusnas-grid-bg opacity-50 pointer-events-none" />
                    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                        <div class="space-y-1.5 max-w-2xl">
                            <div class="text-xs font-semibold uppercase tracking-wider text-teal-200">
                                {{ $page.props.authRole?.label ?? 'Pengguna' }}
                            </div>
                            <h3 class="text-2xl font-extrabold tracking-tight">
                                Selamat datang, {{ $page.props.auth?.user?.name }}
                            </h3>
                            <p v-if="roleSubtitle" class="text-sm text-blue-100 leading-relaxed">
                                {{ roleSubtitle }}
                            </p>
                        </div>

                        <div v-if="mitraStats" class="flex flex-wrap gap-2.5 shrink-0">
                            <Link
                                v-if="$page.props.authRole?.can_create_perpustakaan !== false"
                                :href="route('mitra.perpustakaan.create')"
                                class="inline-flex items-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#082558] shadow hover:bg-blue-50 transition"
                            >
                                + Tambah Perpustakaan
                            </Link>
                            <Link
                                :href="route('mitra.perpustakaan.index')"
                                class="inline-flex items-center rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/25 hover:bg-white/25 transition"
                            >
                                Kelola Data ({{ mitraStats.total }})
                            </Link>
                        </div>

                        <div v-if="bidangStats" class="flex flex-wrap gap-2.5 shrink-0">
                            <Link
                                :href="route('bidang.verifikasi.index')"
                                class="inline-flex items-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#082558] shadow hover:bg-blue-50 transition"
                            >
                                Buka Antrean Verifikasi ({{ bidangStats.pending }})
                            </Link>
                            <Link
                                :href="route('invalid-whatsapp.index')"
                                class="inline-flex items-center rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/25 hover:bg-white/25 transition"
                            >
                                Pembaruan Nomor WA ({{ formatNumber(invalidWhatsappStats?.pending ?? 0) }})
                            </Link>
                        </div>

                        <div v-if="isPustakawanDashboard" class="flex flex-wrap gap-2.5 shrink-0">
                            <Link
                                :href="route('events.index')"
                                class="inline-flex items-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#082558] shadow hover:bg-blue-50 transition"
                            >
                                Kelola Calendar of Event ({{ formatNumber(eventSummary?.upcoming ?? 0) }})
                            </Link>
                            <Link
                                v-if="canVerifyPerpustakaan"
                                :href="route('bidang.verifikasi.index')"
                                class="inline-flex items-center rounded-xl bg-white/15 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/25 hover:bg-white/25 transition"
                            >
                                Antrean Verifikasi
                            </Link>
                        </div>

                        <div v-if="globalStats" class="flex flex-wrap gap-2 shrink-0">
                            <Link
                                :href="route('superadmin.perpustakaan.create')"
                                class="inline-flex items-center rounded-xl bg-white px-4 py-2 text-xs sm:text-sm font-semibold text-[#082558] shadow hover:bg-blue-50 transition"
                            >
                                + Perpustakaan
                            </Link>
                            <Link
                                :href="route('events.index')"
                                class="inline-flex items-center rounded-xl bg-sky-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow hover:bg-sky-400 transition"
                            >
                                Kelola Event
                            </Link>
                            <a
                                :href="route('superadmin.perpustakaan.export')"
                                class="inline-flex items-center rounded-xl bg-emerald-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow hover:bg-emerald-400 transition"
                            >
                                Export CSV
                            </a>
                            <button
                                type="button"
                                class="inline-flex items-center rounded-xl bg-white/15 px-4 py-2 text-xs sm:text-sm font-semibold text-white ring-1 ring-white/25 hover:bg-white/25 transition"
                                @click="refreshCache"
                            >
                                Segarkan Cache
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Mitra Announcement & Monthly Reminder -->
                <template v-if="mitraStats">
                    <div
                        v-if="$page.props.siteSettings?.pengumuman_mitra"
                        class="rounded-2xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/70 p-4 text-sm text-[#082558] dark:text-blue-200"
                    >
                        <p class="font-bold">Pengumuman {{ $page.props.siteSettings?.instansi_nama ?? 'DISPUSPA Kabupaten Magelang' }}</p>
                        <p class="mt-1 text-slate-700 dark:text-blue-100">{{ $page.props.siteSettings.pengumuman_mitra }}</p>
                    </div>

                    <div
                        v-if="latestRejectedClaim"
                        class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-5 text-sm text-rose-900 dark:text-rose-200 space-y-1.5"
                    >
                        <p class="font-bold">Permohonan Hubungkan Akun Ditolak</p>
                        <p>
                            Permohonan Anda untuk menghubungkan akun ke
                            <strong>{{ latestRejectedClaim.perpustakaan_nama }}</strong>
                            (<span class="font-mono text-xs">{{ latestRejectedClaim.perpustakaan_npp }}</span>)
                            telah ditolak.
                        </p>
                        <p class="rounded-lg bg-white/80 dark:bg-slate-900/70 border border-rose-200/80 dark:border-rose-800/60 px-3 py-2 text-xs">
                            <span class="font-bold">Alasan Penolakan:</span>
                            {{ latestRejectedClaim.catatan_reviewer || 'Tidak ada alasan yang dicantumkan.' }}
                        </p>
                        <p class="text-xs text-rose-800/90 dark:text-rose-300">
                            Anda dapat mengajukan ulang permohonan atau melengkapi keterangan pengelola yang sesuai di bawah ini.
                        </p>
                    </div>

                    <div
                        v-if="mitraStats.belum_rekap_bulan_ini > 0"
                        class="rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 p-5 text-sm text-amber-900 dark:text-amber-200"
                    >
                        <p class="font-bold">
                            Pengingat Rekap Bulanan ({{ mitraStats.periode_bulan_ini }})
                        </p>
                        <p class="mt-1">
                            Terdapat <strong>{{ mitraStats.belum_rekap_bulan_ini }}</strong> perpustakaan yang belum mengisi rekap jumlah kunjungan bulan ini. Mohon perbarui setiap 1 bulan sekali.
                        </p>
                        <ul v-if="belumRekapList.length" class="mt-3 space-y-2">
                            <li v-for="item in belumRekapList" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 bg-white dark:bg-slate-900 rounded-xl border border-amber-200/70 dark:border-amber-800/50 px-4 py-2.5">
                                <span>
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ item.nama }}</span>
                                    <span class="ms-2 font-mono text-xs text-slate-500">{{ item.npp }}</span>
                                </span>
                                <Link
                                    :href="route('mitra.perpustakaan.show', item.id)"
                                    class="text-xs font-bold text-[#1352B8] dark:text-blue-400 hover:underline"
                                >
                                    Isi Rekap &rarr;
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Draft</div>
                            <div class="mt-2 text-3xl font-extrabold text-slate-700 dark:text-slate-200">{{ formatNumber(mitraStats.draft) }}</div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">Menunggu Verifikasi</div>
                            <div class="mt-2 text-3xl font-extrabold text-amber-600 dark:text-amber-400">{{ formatNumber(mitraStats.pending) }}</div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-rose-600 dark:text-rose-400">Perlu Revisi</div>
                            <div class="mt-2 text-3xl font-extrabold text-rose-600 dark:text-rose-400">{{ formatNumber(mitraStats.revision) }}</div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-600 dark:text-emerald-400">Terverifikasi</div>
                            <div class="mt-2 text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ formatNumber(mitraStats.verified) }}</div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#0E9F8B] dark:text-teal-400">Kunjungan Bulan Ini</div>
                            <div class="mt-2 text-3xl font-extrabold text-[#0E9F8B] dark:text-teal-400">{{ formatNumber(mitraStats.total_kunjungan_bulan_ini) }}</div>
                        </div>
                    </div>

                    <!-- Hubungkan Akun dengan Perpustakaan yang Sudah Ada -->
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h4 class="text-base font-bold text-[#082558] dark:text-white">
                                    Hubungkan Akun dengan Perpustakaan yang Sudah Ada
                                </h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Cari perpustakaan Anda yang sudah terdaftar di direktori untuk mengajukan akses pengelolaan. Persetujuan diberikan oleh Admin Bidang Perpustakaan atau Superadmin.
                                </p>
                            </div>
                            <button
                                v-if="canSubmitClaim"
                                type="button"
                                class="rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-3.5 py-2 text-xs font-semibold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition"
                                @click="showClaimForm = !showClaimForm"
                            >
                                {{ showClaimForm ? 'Tutup Formulir' : '+ Ajukan Hubungkan Akun' }}
                            </button>
                        </div>

                        <form v-if="showClaimForm && canSubmitClaim" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-4 space-y-3" @submit.prevent="submitClaim">
                            <div v-if="selectedClaimLibrary" class="rounded-lg border border-emerald-300 dark:border-emerald-700 bg-white dark:bg-slate-900 p-3 flex items-start justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-mono text-[11px] font-bold text-[#1352B8] dark:text-blue-400">{{ selectedClaimLibrary.npp }}</div>
                                    <div class="font-bold text-slate-900 dark:text-white">{{ selectedClaimLibrary.nama }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">{{ [selectedClaimLibrary.desa, selectedClaimLibrary.kecamatan].filter(Boolean).join(', ') }}</div>
                                </div>
                                <button type="button" class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:underline" @click="clearClaimLibrary">Ganti</button>
                            </div>
                            <div v-else class="space-y-2">
                                <InputLabel for="dash_claim_search" value="Cari Nama Perpustakaan / NPP / Desa *" />
                                <TextInput id="dash_claim_search" v-model="claimQuery" type="text" class="mt-1 block w-full" placeholder="Ketik minimal 2 huruf..." />
                                <div v-if="claimSearching" class="text-xs text-slate-500">Mencari data perpustakaan...</div>
                                <div v-else-if="claimResults.length > 0" class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                    <button
                                        v-for="item in claimResults"
                                        :key="item.id"
                                        type="button"
                                        class="w-full text-left px-3 py-2 hover:bg-blue-50 dark:hover:bg-slate-800 transition text-xs"
                                        @click="selectClaimLibrary(item)"
                                    >
                                        <div class="font-bold text-slate-900 dark:text-white">{{ item.nama }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            <span class="font-mono text-[#1352B8] dark:text-blue-400 me-2">{{ item.npp }}</span>
                                            <span>{{ [item.desa, item.kecamatan].filter(Boolean).join(', ') }}</span>
                                        </div>
                                    </button>
                                </div>
                                <div v-else-if="claimAttempted && claimQuery.trim().length >= 2" class="text-xs text-amber-700 dark:text-amber-300">
                                    Tidak ditemukan perpustakaan yang cocok dengan "{{ claimQuery }}".
                                </div>
                            </div>
                            <InputError :message="claimForm.errors.perpustakaan_id" class="mt-1" />

                            <div>
                                <InputLabel for="dash_catatan_pemohon" value="Keterangan / Jabatan Pengelola (Opsional)" />
                                <TextareaInput id="dash_catatan_pemohon" v-model="claimForm.catatan_pemohon" rows="2" class="mt-1 block w-full" placeholder="Contoh: Kepala Perpustakaan / Pustakawan" />
                            </div>
                            <div class="flex justify-end">
                                <PrimaryButton type="submit" :disabled="claimForm.processing">Kirim Permohonan</PrimaryButton>
                            </div>
                        </form>

                        <div v-if="claimRequests.length > 0" class="space-y-2 pt-1">
                            <div class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wide">Riwayat Permohonan Hubungkan Akun</div>
                            <div
                                v-for="claim in claimRequests"
                                :key="claim.id"
                                class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 px-4 py-3 flex flex-wrap items-start justify-between gap-2 text-xs"
                            >
                                <div>
                                    <div class="font-bold text-slate-900 dark:text-white">{{ claim.perpustakaan_nama }}</div>
                                    <div class="text-slate-500 dark:text-slate-400">
                                        <span class="font-mono me-2">{{ claim.perpustakaan_npp }}</span>
                                        <span>{{ claim.perpustakaan_wilayah }}</span>
                                    </div>
                                    <div v-if="claim.status === 'rejected'" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                                        Alasan Penolakan: <strong>{{ claim.catatan_reviewer || 'Tidak ada alasan yang dicantumkan.' }}</strong>
                                    </div>
                                    <div v-else-if="claim.catatan_reviewer" class="mt-1 text-[11px] text-slate-600 dark:text-slate-300">
                                        Catatan Verifikator: <strong>{{ claim.catatan_reviewer }}</strong>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold" :class="claimStatusClass(claim.status)">
                                        {{ claim.status_label }}
                                    </span>
                                    <div class="text-[11px] text-slate-400 mt-1">{{ claim.created_at }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Admin Bidang Perpustakaan Stats -->
                <template v-if="bidangStats">
                    <div
                        v-if="(invalidWhatsappStats?.pending ?? 0) > 0"
                        class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-5 flex flex-wrap items-center justify-between gap-4 text-sm text-rose-900 dark:text-rose-200"
                    >
                        <div class="space-y-1">
                            <p class="font-bold">
                                Pengingat: {{ formatNumber(invalidWhatsappStats.pending) }} Pemustaka Perlu Memperbarui Nomor WhatsApp
                            </p>
                            <p class="text-xs text-rose-800/90 dark:text-rose-300">
                                Mohon bantu menginformasikan pemustaka tersebut untuk memperbarui nomor WhatsApp aktif di data anggota INLISLite (Belum terdaftar WA: {{ formatNumber(invalidWhatsappStats.not_on_whatsapp) }}, Nomor kosong/salah format: {{ formatNumber(invalidWhatsappStats.invalid_format) }}).
                            </p>
                        </div>
                        <Link
                            :href="route('invalid-whatsapp.index')"
                            class="shrink-0 inline-flex items-center rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow hover:bg-rose-700 transition"
                        >
                            Lihat Daftar Pemustaka &rarr;
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">Menunggu Verifikasi</div>
                            <div class="mt-2 text-3xl font-extrabold text-amber-600 dark:text-amber-400">{{ formatNumber(bidangStats.pending) }}</div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-rose-600 dark:text-rose-400">Perlu Revisi</div>
                            <div class="mt-2 text-3xl font-extrabold text-rose-600 dark:text-rose-400">{{ formatNumber(bidangStats.revision) }}</div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-600 dark:text-emerald-400">Terverifikasi</div>
                            <div class="mt-2 text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ formatNumber(bidangStats.verified) }}</div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#1352B8] dark:text-blue-400">Total Pengajuan</div>
                            <div class="mt-2 text-3xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(bidangStats.total_pengajuan) }}</div>
                        </div>
                    </div>
                </template>

                <!-- INLISLite v3.3 Summary (Pustakawan & Superadmin) -->
                <section v-if="inlisliteSummary" class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h3 class="text-base font-extrabold text-[#082558] dark:text-white tracking-tight">
                                Ringkasan Data INLISLite v3.3
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ inlisliteSummary.perpustakaan_nama }}
                                <span v-if="inlisliteSummary.perpustakaan_npp" class="font-mono">({{ inlisliteSummary.perpustakaan_npp }})</span>
                                <template v-if="inlisliteSummary.last_synced_at">
                                    &middot; Sinkron terakhir: <strong>{{ inlisliteSummary.last_synced_at }} WIB</strong>
                                </template>
                                <template v-else>
                                    &middot; Belum pernah disinkronkan
                                </template>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold"
                                :class="inlisliteSummary.is_configured
                                    ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300'
                                    : 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300'"
                            >
                                <span class="size-1.5 rounded-full" :class="inlisliteSummary.is_configured ? 'bg-emerald-500' : 'bg-amber-500'" />
                                {{ inlisliteSummary.is_configured ? 'INLISLite Terhubung' : 'Belum Dikonfigurasi' }}
                            </span>
                            <Link
                                v-if="$page.props.authRole?.is_superadmin && (inlisliteSummary.invalid_whatsapp_pending ?? 0) > 0"
                                :href="route('invalid-whatsapp.index')"
                                class="inline-flex items-center rounded-lg border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/50 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition"
                            >
                                Perlu Update WA: {{ formatNumber(inlisliteSummary.invalid_whatsapp_pending) }} &rarr;
                            </Link>
                            <Link
                                v-if="$page.props.authRole?.is_superadmin"
                                :href="route('superadmin.inlislite.edit')"
                                class="inline-flex items-center rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-3 py-1.5 text-xs font-semibold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition"
                            >
                                Kelola INLISLite &rarr;
                            </Link>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Kunjungan Hari Ini</div>
                            <div class="mt-1.5 text-2xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(inlisliteSummary.kunjungan_hari_ini) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                Anggota: {{ formatNumber(inlisliteSummary.kunjungan_anggota_hari_ini) }} &middot; Non Anggota: {{ formatNumber(inlisliteSummary.kunjungan_non_anggota_hari_ini) }} &middot; Rombongan: {{ formatNumber(inlisliteSummary.kunjungan_rombongan_hari_ini) }}
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#0E9F8B] dark:text-teal-400">Kunjungan Bulan Ini</div>
                            <div class="mt-1.5 text-2xl font-extrabold text-[#0E9F8B] dark:text-teal-300">{{ formatNumber(inlisliteSummary.kunjungan_bulan_ini) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                Anggota: {{ formatNumber(inlisliteSummary.kunjungan_anggota_bulan_ini) }} &middot; Non Anggota: {{ formatNumber(inlisliteSummary.kunjungan_non_anggota_bulan_ini) }} &middot; Rombongan: {{ formatNumber(inlisliteSummary.kunjungan_rombongan_bulan_ini) }} ({{ formatNumber(inlisliteSummary.jumlah_rombongan_bulan_ini) }} grup)
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-[#1352B8] dark:text-blue-400">Koleksi INLISLite</div>
                            <div class="mt-1.5 text-2xl font-extrabold text-[#1352B8] dark:text-blue-300">{{ formatNumber(inlisliteSummary.eksemplar_buku) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ formatNumber(inlisliteSummary.judul_buku) }} judul &middot; {{ formatNumber(inlisliteSummary.koleksi_digital) }} digital
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">Anggota INLISLite</div>
                            <div class="mt-1.5 text-2xl font-extrabold text-indigo-600 dark:text-indigo-300">{{ formatNumber(inlisliteSummary.total_anggota) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                Baru bulan ini: +{{ formatNumber(inlisliteSummary.anggota_baru_bulan_ini) }}
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-sky-600 dark:text-sky-400">Peminjaman Aktif</div>
                            <div class="mt-1.5 text-2xl font-extrabold text-sky-600 dark:text-sky-300">{{ formatNumber(inlisliteSummary.peminjaman_aktif) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                Sirkulasi bulan ini: {{ formatNumber(inlisliteSummary.sirkulasi_bulan_ini) }}
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">Jatuh Tempo &amp; Reminder</div>
                            <div class="mt-1.5 text-2xl font-extrabold text-amber-600 dark:text-amber-300">{{ formatNumber(inlisliteSummary.jatuh_tempo_h1) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                Terlambat: {{ formatNumber(inlisliteSummary.terlambat) }} &middot; WA: {{ formatNumber(inlisliteSummary.reminder_sent_today) }}
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Rekap Perpustakaan Kabupaten Magelang (Pustakawan & Superadmin) -->
                <section v-if="rekapMagelang" class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h3 class="text-base font-extrabold text-[#082558] dark:text-white tracking-tight">
                                Rekap Perpustakaan Kabupaten Magelang
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ formatNumber(rekapMagelang.total_kecamatan) }} kecamatan &middot; {{ formatNumber(rekapMagelang.total_desa) }} desa/kelurahan &middot; Periode {{ rekapMagelang.periode_bulan_ini }}
                            </p>
                        </div>
                        <Link
                            v-if="$page.props.authRole?.is_superadmin"
                            :href="route('superadmin.perpustakaan.index')"
                            class="inline-flex items-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                        >
                            Direktori Perpustakaan &rarr;
                        </Link>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Perpustakaan</div>
                            <div class="mt-2 text-3xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(rekapMagelang.total) }}</div>
                            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Terverifikasi: <strong class="text-emerald-600 dark:text-emerald-400">{{ formatNumber(rekapMagelang.verified) }}</strong> &middot; Menunggu: <strong class="text-amber-600 dark:text-amber-400">{{ formatNumber(rekapMagelang.pending) }}</strong>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#1352B8] dark:text-blue-400">Total Koleksi</div>
                            <div class="mt-2 text-3xl font-extrabold text-[#1352B8] dark:text-blue-300">{{ formatNumber(rekapMagelang.total_eksemplar_buku) }}</div>
                            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                {{ formatNumber(rekapMagelang.total_judul_buku) }} judul &middot; {{ formatNumber(rekapMagelang.total_koleksi_digital) }} digital
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-[#0E9F8B] dark:text-teal-400">Anggota &amp; Kunjungan</div>
                            <div class="mt-2 text-3xl font-extrabold text-[#0E9F8B] dark:text-teal-300">{{ formatNumber(rekapMagelang.total_anggota) }}</div>
                            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Kunjungan bulan ini: <strong>{{ formatNumber(rekapMagelang.total_kunjungan_bulan_ini) }}</strong>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                            <div class="text-xs font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-300">TPBIS &amp; Akreditasi</div>
                            <div class="mt-2 text-3xl font-extrabold text-amber-700 dark:text-amber-300">{{ formatNumber(rekapMagelang.total_akreditasi) }}</div>
                            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                A: {{ formatNumber(rekapMagelang.akreditasi_a) }} &middot; B: {{ formatNumber(rekapMagelang.akreditasi_b) }} &middot; C: {{ formatNumber(rekapMagelang.akreditasi_c) }} &middot; TPBIS: {{ formatNumber(rekapMagelang.total_tpbis) }}
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                            <h4 class="text-sm font-bold text-[#082558] dark:text-white">Sebaran Berdasarkan Jenis</h4>
                            <div class="space-y-3 text-xs">
                                <div v-for="item in rekapMagelang.per_jenis" :key="item.value">
                                    <div class="flex justify-between mb-1">
                                        <span class="font-medium text-slate-600 dark:text-slate-300">{{ item.label }}</span>
                                        <span class="font-bold text-slate-900 dark:text-white">{{ formatNumber(item.total) }}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-[#0B3B8C] to-[#1D63D8]"
                                            :style="{ width: `${Math.max(6, Math.round((item.total / maxJenisTotal) * 100))}%` }"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                            <h4 class="text-sm font-bold text-[#082558] dark:text-white">Top 5 Kecamatan</h4>
                            <div class="space-y-3 text-xs">
                                <div v-for="kec in rekapMagelang.top_kecamatan" :key="kec.nama">
                                    <div class="flex justify-between mb-1">
                                        <span class="font-medium text-slate-600 dark:text-slate-300">{{ kec.nama }}</span>
                                        <span class="font-bold text-slate-900 dark:text-white">{{ formatNumber(kec.total) }}</span>
                                    </div>
                                    <div class="h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-[#0E9F8B] to-teal-400"
                                            :style="{ width: `${Math.max(8, Math.round((kec.total / maxKecamatanTotal) * 100))}%` }"
                                        />
                                    </div>
                                </div>
                                <div v-if="!rekapMagelang.top_kecamatan?.length" class="text-slate-400 py-4 text-center">
                                    Belum ada data kecamatan.
                                </div>
                            </div>
                        </div>

                        <!-- Calendar of Event Mendatang (Pustakawan & Superadmin) -->
                        <div v-if="eventSummary" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-sm font-bold text-[#082558] dark:text-white">Event Mendatang</h4>
                                <Link
                                    :href="route('events.index')"
                                    class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                >
                                    Kelola ({{ formatNumber(eventSummary.upcoming) }}) &rarr;
                                </Link>
                            </div>
                            <div v-if="eventSummary.next_events?.length" class="space-y-2.5">
                                <div
                                    v-for="ev in eventSummary.next_events"
                                    :key="ev.id"
                                    class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3 text-xs space-y-1"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900 dark:text-white truncate">{{ ev.judul }}</span>
                                        <span class="shrink-0 rounded-full bg-blue-100 dark:bg-blue-900/50 px-2 py-0.5 text-[10px] font-bold text-[#1352B8] dark:text-blue-300">
                                            {{ ev.kategori }}
                                        </span>
                                    </div>
                                    <div class="text-slate-600 dark:text-slate-300">{{ ev.tanggal_label }} &middot; {{ ev.waktu_label }}</div>
                                    <div class="text-slate-500 dark:text-slate-400 truncate">{{ ev.lokasi }}</div>
                                </div>
                            </div>
                            <div v-else class="text-xs text-slate-400 py-6 text-center">
                                Belum ada agenda mendatang. Klik <strong>Kelola</strong> untuk menambah event baru.
                            </div>
                        </div>
                    </div>

                    <!-- Superadmin: Dedicated Ringkasan Master & RBAC Card -->
                    <div
                        v-if="globalStats"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-6 space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-base font-extrabold text-[#082558] dark:text-white tracking-tight">
                                    Ringkasan Master &amp; RBAC
                                </h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Data master wilayah, jenis perpustakaan, pengguna, dan hak akses sistem.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <Link
                                    :href="route('superadmin.users.index')"
                                    class="inline-flex items-center rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                >
                                    Manajemen Pengguna &rarr;
                                </Link>
                                <Link
                                    :href="route('superadmin.roles.index')"
                                    class="inline-flex items-center rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-3 py-1.5 text-xs font-semibold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition"
                                >
                                    Role &amp; Hak Akses &rarr;
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Kecamatan</div>
                                <div class="mt-1 text-xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(globalStats.total_kecamatan) }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Desa / Kel.</div>
                                <div class="mt-1 text-xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(globalStats.total_desa ?? 0) }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Jenis Perpus</div>
                                <div class="mt-1 text-xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(globalStats.total_jenis ?? 4) }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Pengguna</div>
                                <div class="mt-1 text-xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ formatNumber(globalStats.total_users ?? 0) }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Role RBAC</div>
                                <div class="mt-1 text-xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ formatNumber(globalStats.total_roles ?? 4) }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Admin Bidang</div>
                                <div class="mt-1 text-xl font-extrabold text-amber-600 dark:text-amber-400">{{ formatNumber(globalStats.total_admin_bidang) }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Pustakawan</div>
                                <div class="mt-1 text-xl font-extrabold text-[#0E9F8B] dark:text-teal-400">{{ formatNumber(globalStats.total_pustakawan ?? 0) }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 p-3">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Mitra</div>
                                <div class="mt-1 text-xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ formatNumber(globalStats.total_mitra) }}</div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
