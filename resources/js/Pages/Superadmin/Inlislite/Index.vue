<script setup>
import { computed, nextTick, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    inlislite: {
        type: Object,
        default: () => ({}),
    },
    schedulerStatus: {
        type: Object,
        default: () => ({ active: false, last_heartbeat_at: '' }),
    },
    gowaReady: {
        type: Boolean,
        default: false,
    },
    gowaPhone: {
        type: String,
        default: '',
    },
    adminBidangRecipientsCount: {
        type: Number,
        default: 0,
    },
    defaultDueDate: {
        type: String,
        default: '',
    },
    targetPerpustakaan: {
        type: Object,
        default: null,
    },
    logs: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('pengaturan');

const tabs = computed(() => [
    { id: 'pengaturan', label: 'Pengaturan & Koneksi' },
    { id: 'sinkronisasi', label: 'Sinkronisasi Data' },
    { id: 'reminder', label: 'Pratinjau & Reminder H-1' },
    { id: 'laporan', label: 'Laporan Harian' },
    { id: 'riwayat', label: 'Riwayat Pengiriman', badge: props.logs?.length ?? 0 },
]);

const tabButtonClass = (id) =>
    activeTab.value === id
        ? 'bg-[#082558] text-white dark:bg-blue-600 shadow-sm'
        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800';

const placeholders = [
    { key: '{nama_instansi}', desc: 'Nama instansi perpustakaan' },
    { key: '{salam_waktu}', desc: 'Sapaan otomatis WIB (Selamat pagi/siang/sore/malam)' },
    { key: '{nama_anggota}', desc: 'Nama lengkap peminjam' },
    { key: '{nomor_anggota}', desc: 'Nomor anggota INLISLite' },
    { key: '{sisa_hari}', desc: 'Keterangan waktu relatif (hari ini/besok/lusa/dll.)' },
    { key: '{hari_jatuh_tempo}', desc: 'Hari & tanggal lengkap (contoh: Jumat, 1 Januari 2027)' },
    { key: '{tanggal_jatuh_tempo}', desc: 'Tanggal jatuh tempo ringkas (dd/mm/yyyy)' },
    { key: '{tanggal_pinjam}', desc: 'Tanggal peminjaman buku (dd/mm/yyyy)' },
    { key: '{jumlah_buku}', desc: 'Jumlah buku jatuh tempo' },
    { key: '{daftar_buku}', desc: 'Daftar judul buku & barcode' },
    { key: '{alamat_perpustakaan}', desc: 'Alamat perpustakaan dari Pengaturan Website' },
    { key: '{telepon_perpustakaan}', desc: 'Nomor telepon perpustakaan' },
    { key: '{email_perpustakaan}', desc: 'Alamat email perpustakaan' },
    { key: '{website}', desc: 'Alamat URL website portal' },
];

const whatsappEmojis = [
    { char: '📚', label: 'Buku' },
    { char: '📖', label: 'Buku terbuka' },
    { char: '👋', label: 'Sapaan' },
    { char: '😊', label: 'Senyum ramah' },
    { char: '✨', label: 'Semangat' },
    { char: '🙌', label: 'Apresiasi' },
    { char: '🌟', label: 'Bintang' },
    { char: '📅', label: 'Kalender' },
    { char: '⏰', label: 'Pengingat' },
    { char: '🔔', label: 'Lonceng' },
    { char: '✅', label: 'Selesai' },
    { char: '📍', label: 'Lokasi' },
    { char: '📞', label: 'Telepon' },
    { char: '💡', label: 'Tips' },
    { char: '🎉', label: 'Ceria' },
    { char: '🙏', label: 'Terima kasih' },
];

const dailyReportPlaceholders = [
    { key: '{nama_instansi}', desc: 'Nama instansi' },
    { key: '{tanggal}', desc: 'Tanggal laporan (dd/mm/yyyy)' },
    { key: '{jam_laporan}', desc: 'Jam kirim laporan (WIB)' },
    { key: '{kunjungan_hari_ini}', desc: 'Total kunjungan anggota + non anggota + rombongan' },
    { key: '{kunjungan_anggota_hari_ini}', desc: 'Kunjungan anggota' },
    { key: '{kunjungan_non_anggota_hari_ini}', desc: 'Kunjungan non anggota' },
    { key: '{kunjungan_perorangan_hari_ini}', desc: 'Kunjungan perorangan (anggota + non anggota)' },
    { key: '{kunjungan_rombongan_hari_ini}', desc: 'Total orang rombongan' },
    { key: '{jumlah_rombongan_hari_ini}', desc: 'Jumlah grup rombongan' },
    { key: '{peminjaman_hari_ini}', desc: 'Jumlah buku dipinjam hari ini' },
    { key: '{peminjam_hari_ini}', desc: 'Jumlah peminjam unik hari ini' },
    { key: '{pendaftar_hari_ini}', desc: 'Anggota baru INLISLite hari ini' },
    { key: '{pendaftar_mitra_hari_ini}', desc: 'Pendaftar akun Mitra SITEMO hari ini' },
];

const form = useForm({
    inlislite_enabled: Boolean(props.inlislite?.inlislite_enabled),
    inlislite_send_time: props.inlislite?.inlislite_send_time ?? '07:30',
    inlislite_days_before: props.inlislite?.inlislite_days_before ?? 1,
    inlislite_message_template: props.inlislite?.inlislite_message_template ?? props.inlislite?.default_template ?? '',
    inlislite_sync_enabled: Boolean(props.inlislite?.inlislite_sync_enabled),
    inlislite_target_perpustakaan_id: props.targetPerpustakaan?.id ?? props.inlislite?.inlislite_target_perpustakaan_id ?? '',
    inlislite_sync_months: props.inlislite?.inlislite_sync_months ?? 12,
    inlislite_daily_report_enabled: Boolean(props.inlislite?.inlislite_daily_report_enabled ?? true),
    inlislite_daily_report_time: props.inlislite?.inlislite_daily_report_time ?? '15:30',
    inlislite_daily_report_template: props.inlislite?.inlislite_daily_report_template ?? props.inlislite?.default_daily_report_template ?? '',
});

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');
const syncSummary = computed(() => props.inlislite?.last_sync_summary ?? null);
const syncingData = ref(false);
const sendingDailyReport = ref(false);
const copiedDailyKey = ref('');

const insertDailyPlaceholder = (key) => {
    const current = form.inlislite_daily_report_template || '';
    form.inlislite_daily_report_template = current ? `${current} ${key}` : key;
    copiedDailyKey.value = key;
    setTimeout(() => {
        if (copiedDailyKey.value === key) {
            copiedDailyKey.value = '';
        }
    }, 1500);
};

const resetDailyReportTemplate = () => {
    form.inlislite_daily_report_template = props.inlislite?.default_daily_report_template ?? '';
};

const sendDailyReportNow = () => {
    if (!window.confirm('Kirim laporan harian hari ini ke nomor WhatsApp / grup Admin Bidang sekarang?')) {
        return;
    }

    router.post(route('superadmin.inlislite.send-daily-report'), {}, {
        preserveScroll: true,
        onStart: () => {
            sendingDailyReport.value = true;
        },
        onFinish: () => {
            sendingDailyReport.value = false;
        },
    });
};

const runSyncData = () => {
    router.post(route('superadmin.inlislite.sync-data'), {}, {
        preserveScroll: true,
        onStart: () => {
            syncingData.value = true;
        },
        onFinish: () => {
            syncingData.value = false;
        },
    });
};

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const copiedKey = ref('');
const reminderTemplateEl = ref(null);
const testingConnection = ref(false);
const testResult = ref(null);

const previewDate = ref(props.defaultDueDate ?? '');
const loadingPreview = ref(false);
const previewData = ref(null);
const previewError = ref('');
const sendingReminder = ref(false);
const forceResend = ref(false);

const insertAtReminderCursor = async (snippet, confirmKey = null) => {
    const el = reminderTemplateEl.value;
    const current = form.inlislite_message_template || '';

    if (el && typeof el.selectionStart === 'number' && typeof el.selectionEnd === 'number') {
        const start = el.selectionStart;
        const end = el.selectionEnd;
        form.inlislite_message_template = current.slice(0, start) + snippet + current.slice(end);
        await nextTick();
        el.focus();
        const nextPos = start + snippet.length;
        el.setSelectionRange(nextPos, nextPos);
    } else {
        form.inlislite_message_template = current ? `${current}${snippet}` : snippet;
    }

    if (confirmKey) {
        copiedKey.value = confirmKey;
        setTimeout(() => {
            if (copiedKey.value === confirmKey) {
                copiedKey.value = '';
            }
        }, 1200);
    }
};

const insertPlaceholder = (key) => insertAtReminderCursor(key, key);
const insertEmoji = (emoji) => insertAtReminderCursor(emoji);

const escapeHtml = (str) =>
    String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

const previewMessageHtml = computed(() => {
    const sample = {
        '{nama_instansi}': 'DISPUSPA KABUPATEN MAGELANG',
        '{salam_waktu}': 'Selamat pagi',
        '{nama_anggota}': 'Budi Santoso',
        '{nomor_anggota}': '23041500012',
        '{sisa_hari}': 'besok',
        '{hari_jatuh_tempo}': 'Jumat, 1 Januari 2027',
        '{tanggal_jatuh_tempo}': '01/01/2027',
        '{tanggal_pinjam}': '25/12/2026',
        '{jumlah_buku}': '2',
        '{daftar_buku}': '1. Laskar Pelangi (Barcode: 0001234, Tgl Pinjam: 25/12/2026)\n2. Negeri 5 Menara (Barcode: 0005678, Tgl Pinjam: 25/12/2026)',
        '{alamat_perpustakaan}': 'Jl. Letnan Tukiyat No. 2, Kota Mungkid, Kab. Magelang',
        '{telepon_perpustakaan}': '(0293) 788240',
        '{email_perpustakaan}': 'dispuspa@magelangkab.go.id',
        '{website}': 'https://lokapustaka.dispuspa.my.id',
    };

    let text = form.inlislite_message_template || '';
    for (const [token, value] of Object.entries(sample)) {
        text = text.split(token).join(value);
    }

    let safe = escapeHtml(text);
    safe = safe.replace(/\*([^*\n]+)\*/g, '<strong class="font-bold text-slate-900 dark:text-white">$1</strong>');
    safe = safe.replace(/_([^_\n]+)_/g, '<em class="italic">$1</em>');
    return safe.replace(/\n/g, '<br>');
});

const previewSummary = computed(() => {
    const items = previewData.value?.items ?? [];
    return {
        ready: items.filter((i) => !i.already_sent && i.has_valid_phone).length,
        alreadySent: items.filter((i) => i.already_sent).length,
        invalidPhone: items.filter((i) => !i.has_valid_phone).length,
    };
});

const resetTemplate = () => {
    form.inlislite_message_template = props.inlislite?.default_template ?? '';
};

const submitSettings = () => {
    form.put(route('superadmin.inlislite.update'), {
        preserveScroll: true,
        onError: (errors) => {
            const keys = Object.keys(errors);
            if (keys.length === 0) {
                return;
            }
            if (keys.some((k) => k.startsWith('inlislite_daily_report_'))) {
                activeTab.value = 'laporan';
            } else if (keys.includes('inlislite_message_template')) {
                activeTab.value = 'reminder';
            } else {
                activeTab.value = 'pengaturan';
            }
        },
    });
};

const runTestConnection = async () => {
    testingConnection.value = true;
    testResult.value = null;

    try {
        const res = await fetch(route('superadmin.inlislite.test-connection'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });
        testResult.value = await res.json();
    } catch {
        testResult.value = {
            ok: false,
            message: 'Gagal memanggil endpoint uji koneksi INLISLite.',
        };
    } finally {
        testingConnection.value = false;
    }
};

const loadPreview = async () => {
    loadingPreview.value = true;
    previewError.value = '';
    previewData.value = null;

    try {
        const res = await fetch(route('superadmin.inlislite.preview'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ due_date: previewDate.value || null }),
        });
        const data = await res.json();
        if (!res.ok || data.ok === false) {
            previewError.value = data.message ?? 'Gagal mengambil data peminjaman dari INLISLite.';
        } else {
            previewData.value = data;
        }
    } catch {
        previewError.value = 'Tidak dapat terhubung ke server untuk memuat pratinjau.';
    } finally {
        loadingPreview.value = false;
    }
};

const sendNow = () => {
    const confirmText = forceResend.value
        ? `Kirim ulang reminder WhatsApp ke SEMUA peminjam jatuh tempo ${previewDate.value || props.defaultDueDate} (termasuk yang sudah terkirim)?`
        : `Kirim reminder WhatsApp ke peminjam jatuh tempo ${previewDate.value || props.defaultDueDate} melalui GOWA?`;

    if (!window.confirm(confirmText)) {
        return;
    }

    router.post(
        route('superadmin.inlislite.send'),
        {
            due_date: previewDate.value || null,
            force: forceResend.value,
        },
        {
            preserveScroll: true,
            onStart: () => {
                sendingReminder.value = true;
            },
            onFinish: () => {
                sendingReminder.value = false;
            },
        },
    );
};
</script>

<template>
    <AppLayout title="Reminder INLISLite v3.3 (SSH)">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Reminder Peminjaman H-1 (INLISLite v3.3 via SSH)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Sinkronisasi data, pratinjau sirkulasi jatuh tempo, pengingat H-1, dan laporan harian via GOWA.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="inlislite.inlislite_enabled
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                    >
                        <span class="size-2 rounded-full" :class="inlislite.inlislite_enabled ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ inlislite.inlislite_enabled ? `Jadwal Aktif (${inlislite.inlislite_send_time} WIB)` : 'Jadwal Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="inlislite.is_configured
                            ? 'bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 ring-blue-600/20'
                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20'"
                    >
                        {{ inlislite.is_configured ? 'SSH Siap' : 'Konfigurasi Belum Lengkap' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :title="schedulerStatus.active ? `Detak terakhir: ${schedulerStatus.last_heartbeat_at} WIB` : 'Jalankan php artisan schedule:work atau cron schedule:run'"
                        :class="schedulerStatus.active
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 ring-rose-600/20'"
                    >
                        <span class="size-2 rounded-full" :class="schedulerStatus.active ? 'bg-emerald-500' : 'bg-rose-500'" />
                        {{ schedulerStatus.active ? 'Scheduler Aktif' : 'Scheduler Belum Jalan' }}
                    </span>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <div v-if="$page.props.flash?.success" class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.success }}
                </div>

                <div v-if="$page.props.flash?.error" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200">
                    {{ $page.props.flash.error }}
                </div>

                <div
                    v-if="!schedulerStatus.active && (inlislite.inlislite_sync_enabled || inlislite.inlislite_enabled || inlislite.inlislite_daily_report_enabled)"
                    class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200"
                >
                    <strong>Scheduler Laravel belum berjalan.</strong> Sinkronisasi otomatis 30 menit, pengingat H-1, dan laporan harian tidak akan dieksekusi otomatis sampai <code>php artisan schedule:work</code> (atau cron <code>php artisan schedule:run</code> tiap menit) dijalankan di server.
                </div>

                <div
                    v-if="!gowaReady"
                    class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-200"
                >
                    Server GOWA belum dikonfigurasi. Atur Base URL dan nomor pengirim terlebih dahulu di menu <strong>Notifikasi WhatsApp (GOWA)</strong> agar reminder dapat terkirim.
                </div>

                <!-- Tab Bar -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-1.5 overflow-x-auto">
                    <nav class="flex items-center gap-1 min-w-max" aria-label="Tab Reminder INLISLite">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold whitespace-nowrap transition"
                            :class="tabButtonClass(tab.id)"
                            @click="activeTab = tab.id"
                        >
                            <span>{{ tab.label }}</span>
                            <span
                                v-if="tab.badge !== undefined"
                                class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                :class="activeTab === tab.id
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200'"
                            >
                                {{ tab.badge }}
                            </span>
                        </button>
                    </nav>
                </div>

                <!-- Form-backed tabs -->
                <form v-show="activeTab === 'pengaturan' || activeTab === 'reminder' || activeTab === 'laporan'" class="space-y-6" @submit.prevent="submitSettings">
                    <!-- TAB 1: Pengaturan & Koneksi -->
                    <section
                        v-show="activeTab === 'pengaturan'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Koneksi &amp; Jadwal INLISLite v3.3
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Status koneksi server INLISLite, jadwal pengingat H-1, dan sinkronisasi otomatis.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                Dikelola di .env
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            <!-- Kartu Status Koneksi Server INLISLite (selaras dengan kartu GOWA) -->
                            <div
                                class="rounded-xl border p-4"
                                :class="inlislite.is_configured
                                    ? 'border-emerald-200 dark:border-emerald-800/80 bg-gradient-to-r from-emerald-50/90 to-teal-50/60 dark:from-emerald-950/40 dark:to-teal-950/30'
                                    : 'border-amber-200 dark:border-amber-800/80 bg-gradient-to-r from-amber-50/90 to-orange-50/50 dark:from-amber-950/40 dark:to-orange-950/20'"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div
                                            class="size-11 rounded-xl text-white flex items-center justify-center shrink-0 shadow-sm"
                                            :class="inlislite.is_configured ? 'bg-emerald-500' : 'bg-amber-500'"
                                        >
                                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Zm-3 6h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span
                                                    class="text-base font-extrabold leading-tight"
                                                    :class="inlislite.is_configured ? 'text-emerald-900 dark:text-emerald-200' : 'text-amber-900 dark:text-amber-200'"
                                                >
                                                    Server INLISLite v3.3
                                                </span>
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                                    :class="inlislite.is_configured
                                                        ? 'bg-emerald-100 dark:bg-emerald-900/70 text-emerald-800 dark:text-emerald-200'
                                                        : 'bg-amber-100 dark:bg-amber-900/70 text-amber-800 dark:text-amber-200'"
                                                >
                                                    <span class="size-1.5 rounded-full" :class="inlislite.is_configured ? 'bg-emerald-500' : 'bg-amber-500'" />
                                                    {{ inlislite.is_configured ? 'Siap Digunakan' : 'Belum Lengkap' }}
                                                </span>
                                            </div>
                                            <div class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                                                SSH ({{ inlislite.ssh_auth_type_label || 'Password SSH' }}):
                                                <strong :class="(inlislite.ssh_ready ?? (inlislite.has_ssh_host && inlislite.has_ssh_username && inlislite.has_ssh_auth)) ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-400'">
                                                    {{ (inlislite.ssh_ready ?? (inlislite.has_ssh_host && inlislite.has_ssh_username && inlislite.has_ssh_auth)) ? 'Tersimpan' : 'Belum' }}
                                                </strong>
                                                <span class="mx-1.5 text-slate-400">&middot;</span>
                                                Database MySQL:
                                                <strong :class="(inlislite.db_ready ?? (inlislite.has_db_host && inlislite.has_db_database && inlislite.has_db_username)) ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-400'">
                                                    {{ (inlislite.db_ready ?? (inlislite.has_db_host && inlislite.has_db_database && inlislite.has_db_username)) ? 'Tersimpan' : 'Belum' }}
                                                </strong>
                                                <span class="mx-1.5 text-slate-400">&middot;</span>
                                                <span class="text-[11px] text-slate-500 dark:text-slate-400">Dikelola melalui file .env server</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0 sm:justify-end">
                                        <SecondaryButton
                                            v-if="inlislite.is_configured"
                                            type="button"
                                            class="!py-1.5 !px-3 !text-xs"
                                            :disabled="testingConnection"
                                            @click="runTestConnection"
                                        >
                                            {{ testingConnection ? 'Menguji...' : 'Uji Koneksi' }}
                                        </SecondaryButton>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="testResult"
                                class="rounded-xl border p-3.5 text-xs"
                                :class="testResult.ok
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'
                                    : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200'"
                            >
                                {{ testResult.message }}
                            </div>

                            <!-- Toggle Switches -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <label for="inlislite_enabled" class="text-sm font-bold text-[#082558] dark:text-white cursor-pointer">
                                            Pengiriman Reminder Otomatis Harian
                                        </label>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            Kirim pengingat jatuh tempo via WhatsApp setiap hari. Pengirim: <strong>{{ gowaPhone || (gowaReady ? 'GOWA Terkonfigurasi' : 'Belum diatur') }}</strong>.
                                        </p>
                                    </div>
                                    <button
                                        id="inlislite_enabled"
                                        type="button"
                                        role="switch"
                                        :aria-checked="form.inlislite_enabled"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#1352B8] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                                        :class="form.inlislite_enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                                        @click="form.inlislite_enabled = !form.inlislite_enabled"
                                    >
                                        <span
                                            aria-hidden="true"
                                            class="pointer-events-none inline-block size-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                            :class="form.inlislite_enabled ? 'translate-x-5' : 'translate-x-0'"
                                        />
                                    </button>
                                </div>

                                <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <label for="inlislite_sync_enabled" class="text-sm font-bold text-[#082558] dark:text-white cursor-pointer">
                                            Sinkronisasi Otomatis Setiap 30 Menit
                                        </label>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            Perbarui data pengunjung, koleksi, anggota, dan rekap bulanan secara otomatis pada menit :00 dan :30 WIB.
                                        </p>
                                    </div>
                                    <button
                                        id="inlislite_sync_enabled"
                                        type="button"
                                        role="switch"
                                        :aria-checked="form.inlislite_sync_enabled"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#1352B8] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                                        :class="form.inlislite_sync_enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                                        @click="form.inlislite_sync_enabled = !form.inlislite_sync_enabled"
                                    >
                                        <span
                                            aria-hidden="true"
                                            class="pointer-events-none inline-block size-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                            :class="form.inlislite_sync_enabled ? 'translate-x-5' : 'translate-x-0'"
                                        />
                                    </button>
                                </div>
                            </div>

                            <!-- Sub-panel Jadwal & Target Sinkronisasi -->
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/40 dark:bg-slate-800/20 p-4 space-y-4">
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Jadwal &amp; Target Sinkronisasi
                                </div>

                                <div
                                    v-if="targetPerpustakaan"
                                    class="rounded-lg border border-teal-200 dark:border-teal-800/70 bg-teal-50/50 dark:bg-teal-950/30 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs"
                                >
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-teal-700 dark:text-teal-300">Perpustakaan Target</div>
                                        <div class="font-bold text-[#082558] dark:text-white truncate">{{ targetPerpustakaan.nama }}</div>
                                        <div class="font-mono text-[11px] text-[#1352B8] dark:text-blue-400">NPP: {{ targetPerpustakaan.npp }}</div>
                                    </div>
                                    <Link
                                        :href="route('superadmin.perpustakaan.show', targetPerpustakaan.id)"
                                        class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline shrink-0"
                                    >
                                        Lihat Profil &rarr;
                                    </Link>
                                </div>
                                <div
                                    v-else
                                    class="rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-300"
                                >
                                    Data DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG (NPP 3308083E1019857) belum ditemukan di database SITEMO.
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <InputLabel for="inlislite_send_time" value="Jam Kirim Otomatis (WIB)" />
                                        <TextInput
                                            id="inlislite_send_time"
                                            v-model="form.inlislite_send_time"
                                            :uppercase="false"
                                            type="time"
                                            class="mt-1 block w-full text-xs"
                                        />
                                        <InputError :message="form.errors.inlislite_send_time" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_days_before" value="Jarak Pengingat (Hari)" />
                                        <TextInput
                                            id="inlislite_days_before"
                                            v-model="form.inlislite_days_before"
                                            :uppercase="false"
                                            type="number"
                                            min="1"
                                            max="7"
                                            class="mt-1 block w-full text-xs"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Isi <code>1</code> untuk H-1 (1–7 hari).
                                        </p>
                                        <InputError :message="form.errors.inlislite_days_before" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_sync_months" value="Rentang Rekap (Bulan)" />
                                        <TextInput
                                            id="inlislite_sync_months"
                                            v-model="form.inlislite_sync_months"
                                            :uppercase="false"
                                            type="number"
                                            min="1"
                                            max="24"
                                            class="mt-1 block w-full text-xs"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Rekap kunjungan terakhir (1–24 bulan).
                                        </p>
                                        <InputError :message="form.errors.inlislite_sync_months" class="mt-1" />
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Reminder:
                                    <strong :class="form.inlislite_enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300'">
                                        {{ form.inlislite_enabled ? 'Aktif' : 'Nonaktif' }}
                                    </strong>
                                    <span class="mx-1.5">&middot;</span>
                                    Sinkron 30m:
                                    <strong :class="form.inlislite_sync_enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300'">
                                        {{ form.inlislite_sync_enabled ? 'Aktif' : 'Nonaktif' }}
                                    </strong>
                                </span>
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan INLISLite
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- TAB 3 (bagian template): Template Pesan WhatsApp Pengingat H-1 -->
                    <section
                        v-show="activeTab === 'reminder'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Template Pesan WhatsApp Pengingat H-1
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Beberapa buku milik anggota yang sama pada tanggal jatuh tempo yang sama otomatis digabung menjadi 1 pesan WhatsApp.
                                </p>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetTemplate">
                                Reset Template Default
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                                <!-- Editor Kolom Kiri -->
                                <div class="lg:col-span-7 space-y-3">
                                    <!-- Bar Emoji WhatsApp -->
                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-3 py-2">
                                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                                            Sisipkan Emoji (kompatibel WhatsApp):
                                        </div>
                                        <div class="flex flex-wrap gap-1">
                                            <button
                                                v-for="emoji in whatsappEmojis"
                                                :key="emoji.char"
                                                type="button"
                                                :title="emoji.label"
                                                class="size-8 rounded-lg border border-transparent hover:border-slate-200 dark:hover:border-slate-600 hover:bg-white dark:hover:bg-slate-700 text-base flex items-center justify-center transition"
                                                @click="insertEmoji(emoji.char)"
                                            >
                                                {{ emoji.char }}
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <textarea
                                            id="inlislite_message_template"
                                            ref="reminderTemplateEl"
                                            v-model="form.inlislite_message_template"
                                            rows="14"
                                            class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs leading-relaxed shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] font-mono"
                                            placeholder="Tulis template pesan pengingat WhatsApp di sini..."
                                        />
                                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                                            <span>Format WhatsApp: <code>*tebal*</code>, <code>_miring_</code></span>
                                            <span>{{ (form.inlislite_message_template || '').length }} karakter</span>
                                        </div>
                                        <InputError :message="form.errors.inlislite_message_template" class="mt-1" />
                                    </div>

                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/30 p-3">
                                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">
                                            Variabel otomatis (klik untuk menyisipkan di posisi kursor):
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button
                                                v-for="item in placeholders"
                                                :key="item.key"
                                                type="button"
                                                :title="item.desc"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 hover:border-blue-300 dark:hover:border-blue-700 transition"
                                                @click="insertPlaceholder(item.key)"
                                            >
                                                <span>{{ item.key }}</span>
                                                <span v-if="copiedKey === item.key" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pratinjau Bubble WhatsApp Kolom Kanan -->
                                <div class="lg:col-span-5">
                                    <div class="rounded-2xl overflow-hidden border border-emerald-200/80 dark:border-emerald-900/60 shadow-sm">
                                        <div class="bg-[#075E54] dark:bg-[#0B4F47] px-4 py-2.5 flex items-center gap-2.5 text-white">
                                            <div class="size-8 rounded-full bg-white/20 flex items-center justify-center text-sm shrink-0">
                                                📚
                                            </div>
                                            <div class="min-w-0 leading-tight">
                                                <div class="text-xs font-bold truncate">DISPUSPA Kab. Magelang</div>
                                                <div class="text-[10px] text-emerald-100">Pratinjau pesan WhatsApp (data contoh)</div>
                                            </div>
                                        </div>
                                        <div class="bg-[#EFEAE2] dark:bg-slate-950 p-4 min-h-[260px]">
                                            <div class="rounded-2xl rounded-tl-sm bg-[#D9FDD3] dark:bg-[#005C4B] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 shadow-sm text-xs leading-relaxed break-words">
                                                <div v-html="previewMessageHtml" />
                                                <div class="mt-1.5 text-right text-[10px] text-slate-500 dark:text-emerald-200/70">
                                                    07:30 ✓✓
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Simpan perubahan template agar langsung dipakai pada pengiriman otomatis berikutnya.
                                </span>
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Template Pengingat
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- TAB 4: Laporan Harian ke Admin Bidang -->
                    <section
                        v-show="activeTab === 'laporan'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Laporan Harian ke Admin Bidang ({{ form.inlislite_daily_report_time || '15:30' }} WIB)
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Kirim ringkasan kunjungan hari ini (anggota + non anggota + rombongan), peminjaman hari ini, dan jumlah pendaftar ke Admin Bidang via GOWA ({{ adminBidangRecipientsCount }} penerima terdaftar).
                                    <span v-if="inlislite.daily_report_last_sent_at" class="ms-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                        Terakhir dikirim: {{ inlislite.daily_report_last_sent_at }} WIB
                                    </span>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetDailyReportTemplate">
                                    Reset Template Default
                                </SecondaryButton>
                                <PrimaryButton
                                    type="button"
                                    :disabled="sendingDailyReport || !inlislite.is_configured || !gowaReady || adminBidangRecipientsCount === 0"
                                    @click="sendDailyReportNow"
                                >
                                    {{ sendingDailyReport ? 'Mengirim...' : 'Kirim Laporan Sekarang' }}
                                </PrimaryButton>
                            </div>
                        </div>

                        <div class="p-6 space-y-4">
                            <label class="flex items-start gap-3 rounded-xl border border-indigo-200 dark:border-indigo-800/70 bg-indigo-50/50 dark:bg-indigo-950/30 p-4 cursor-pointer">
                                <input
                                    id="inlislite_daily_report_enabled"
                                    v-model="form.inlislite_daily_report_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-[#082558] dark:text-indigo-100">Aktifkan Pengiriman Laporan Harian Otomatis ke Admin Bidang</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Berjalan otomatis setiap hari pukul <strong>{{ form.inlislite_daily_report_time || '15:30' }} WIB</strong> ke seluruh nomor WhatsApp / grup Admin Bidang di menu <strong>Notifikasi WhatsApp (GOWA)</strong> (dikirim langsung <strong>tanpa jeda</strong>).
                                    </div>
                                </div>
                            </label>

                            <div class="max-w-xs">
                                <InputLabel for="inlislite_daily_report_time" value="Jam Kirim Laporan Harian (WIB)" />
                                <TextInput
                                    id="inlislite_daily_report_time"
                                    v-model="form.inlislite_daily_report_time"
                                    :uppercase="false"
                                    type="time"
                                    class="mt-1 block w-full"
                                />
                                <InputError :message="form.errors.inlislite_daily_report_time" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="inlislite_daily_report_template" value="Template Pesan Laporan Harian" />
                                <TextareaInput
                                    id="inlislite_daily_report_template"
                                    v-model="form.inlislite_daily_report_template"
                                    :uppercase="false"
                                    rows="10"
                                    class="mt-1 block w-full font-mono text-xs leading-relaxed"
                                />
                                <InputError :message="form.errors.inlislite_daily_report_template" class="mt-1" />

                                <div class="mt-3">
                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                                        Variabel tersedia (klik untuk menyisipkan):
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            v-for="item in dailyReportPlaceholders"
                                            :key="item.key"
                                            type="button"
                                            :title="item.desc"
                                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 transition"
                                            @click="insertDailyPlaceholder(item.key)"
                                        >
                                            <span>{{ item.key }}</span>
                                            <span v-if="copiedDailyKey === item.key" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan Laporan Harian
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>

                <!-- TAB 2: Sinkronisasi Data -->
                <section
                    v-show="activeTab === 'sinkronisasi'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Sinkronisasi Data DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Ambil data pengunjung, koleksi judul/eksemplar/digital, anggota, dan ringkasan sirkulasi langsung dari INLISLite v3.3.
                                <span v-if="inlislite.last_synced_at" class="ms-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                    Terakhir disinkronkan: {{ inlislite.last_synced_at }} WIB
                                </span>
                            </p>
                        </div>
                        <PrimaryButton type="button" :disabled="syncingData || !inlislite.is_configured" @click="runSyncData">
                            {{ syncingData ? 'Menyinkronkan...' : 'Sinkronkan Data Sekarang' }}
                        </PrimaryButton>
                    </div>

                    <div class="p-6 space-y-5">
                        <div v-if="!syncSummary" class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                            Belum ada snapshot sinkronisasi. Klik <strong>Sinkronkan Data Sekarang</strong> untuk menarik metrik terkini dari INLISLite v3.3 dan memperbarui profil <strong>DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG</strong> beserta statistik publik.
                        </div>

                        <template v-else>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div>
                                    Target terhubung:
                                    <strong class="text-slate-900 dark:text-white">{{ syncSummary.perpustakaan_nama }}</strong>
                                    <span class="ms-1.5 font-mono text-[#1352B8] dark:text-blue-400">({{ syncSummary.perpustakaan_npp }})</span>
                                    &bull; {{ syncSummary.bulan_disinkronkan ?? 0 }} bulan rekap diperbarui
                                </div>
                                <Link
                                    v-if="syncSummary.perpustakaan_id"
                                    :href="route('superadmin.perpustakaan.show', syncSummary.perpustakaan_id)"
                                    class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                >
                                    Lihat Profil Perpustakaan &rarr;
                                </Link>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Judul Buku</div>
                                    <div class="mt-1 text-xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(syncSummary.judul_buku) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Eksemplar Buku</div>
                                    <div class="mt-1 text-xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(syncSummary.eksemplar_buku) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Koleksi Digital</div>
                                    <div class="mt-1 text-xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ formatNumber(syncSummary.koleksi_digital) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Total Anggota</div>
                                    <div class="mt-1 text-xl font-extrabold text-emerald-700 dark:text-emerald-400">{{ formatNumber(syncSummary.total_anggota) }}</div>
                                </div>

                                <div class="rounded-xl border border-teal-200 dark:border-teal-800/60 bg-teal-50/50 dark:bg-teal-950/30 p-3.5">
                                    <div class="text-teal-700 dark:text-teal-300">Kunjungan Hari Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-teal-800 dark:text-teal-200">{{ formatNumber(syncSummary.kunjungan_hari_ini) }}</div>
                                    <div v-if="syncSummary.kunjungan_anggota_hari_ini !== undefined || syncSummary.kunjungan_non_anggota_hari_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Anggota: {{ formatNumber(syncSummary.kunjungan_anggota_hari_ini) }} &middot; Non Anggota: {{ formatNumber(syncSummary.kunjungan_non_anggota_hari_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_hari_ini) }}
                                    </div>
                                    <div v-else-if="syncSummary.kunjungan_perorangan_hari_ini !== undefined || syncSummary.kunjungan_rombongan_hari_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Perorangan: {{ formatNumber(syncSummary.kunjungan_perorangan_hari_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_hari_ini) }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-teal-200 dark:border-teal-800/60 bg-teal-50/50 dark:bg-teal-950/30 p-3.5">
                                    <div class="text-teal-700 dark:text-teal-300">Kunjungan Bulan Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-teal-800 dark:text-teal-200">{{ formatNumber(syncSummary.kunjungan_bulan_ini) }}</div>
                                    <div v-if="syncSummary.kunjungan_anggota_bulan_ini !== undefined || syncSummary.kunjungan_non_anggota_bulan_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Anggota: {{ formatNumber(syncSummary.kunjungan_anggota_bulan_ini) }} &middot; Non Anggota: {{ formatNumber(syncSummary.kunjungan_non_anggota_bulan_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_bulan_ini) }}
                                    </div>
                                    <div v-else-if="syncSummary.kunjungan_perorangan_bulan_ini !== undefined || syncSummary.kunjungan_rombongan_bulan_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Perorangan: {{ formatNumber(syncSummary.kunjungan_perorangan_bulan_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_bulan_ini) }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-teal-200 dark:border-teal-800/60 bg-teal-50/50 dark:bg-teal-950/30 p-3.5">
                                    <div class="text-teal-700 dark:text-teal-300">Kunjungan Tahun Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-teal-800 dark:text-teal-200">{{ formatNumber(syncSummary.kunjungan_tahun_ini) }}</div>
                                    <div v-if="syncSummary.kunjungan_anggota_tahun_ini !== undefined || syncSummary.kunjungan_non_anggota_tahun_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Anggota: {{ formatNumber(syncSummary.kunjungan_anggota_tahun_ini) }} &middot; Non Anggota: {{ formatNumber(syncSummary.kunjungan_non_anggota_tahun_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_tahun_ini) }}
                                    </div>
                                    <div v-else-if="syncSummary.kunjungan_perorangan_tahun_ini !== undefined || syncSummary.kunjungan_rombongan_tahun_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Perorangan: {{ formatNumber(syncSummary.kunjungan_perorangan_tahun_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_tahun_ini) }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/50 dark:bg-emerald-950/30 p-3.5">
                                    <div class="text-emerald-700 dark:text-emerald-300">Anggota Baru Bulan Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-emerald-800 dark:text-emerald-200">{{ formatNumber(syncSummary.anggota_baru_bulan_ini) }}</div>
                                </div>

                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Peminjaman Aktif</div>
                                    <div class="mt-1 text-xl font-extrabold text-slate-900 dark:text-white">{{ formatNumber(syncSummary.peminjaman_aktif) }}</div>
                                </div>
                                <div class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/30 p-3.5">
                                    <div class="text-amber-700 dark:text-amber-300">Jatuh Tempo H-1</div>
                                    <div class="mt-1 text-xl font-extrabold text-amber-800 dark:text-amber-200">{{ formatNumber(syncSummary.jatuh_tempo_h1) }}</div>
                                </div>
                                <div class="rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50/50 dark:bg-rose-950/30 p-3.5">
                                    <div class="text-rose-700 dark:text-rose-300">Terlambat Kembali</div>
                                    <div class="mt-1 text-xl font-extrabold text-rose-800 dark:text-rose-200">{{ formatNumber(syncSummary.terlambat) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Sirkulasi Bulan Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-slate-900 dark:text-white">{{ formatNumber(syncSummary.sirkulasi_bulan_ini) }}</div>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                <!-- TAB 3 (bagian pratinjau): Pratinjau Peminjaman H-1 & Kirim Sekarang -->
                <section
                    v-show="activeTab === 'reminder'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Pratinjau Peminjaman Jatuh Tempo H-1 &amp; Kirim Sekarang
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Muat daftar peminjam jatuh tempo langsung dari INLISLite v3.3 sebelum mengirim pengingat melalui GOWA.
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                            Otomatis {{ form.inlislite_send_time || '07:30' }} WIB &middot; Jeda 10 detik/nomor
                        </span>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/60 dark:bg-slate-800/30 p-4 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                            <div class="flex flex-wrap items-end gap-3">
                                <div>
                                    <InputLabel for="preview_due_date" value="Tanggal Jatuh Tempo Target" />
                                    <TextInput
                                        id="preview_due_date"
                                        v-model="previewDate"
                                        :uppercase="false"
                                        type="date"
                                        class="mt-1 block text-xs"
                                    />
                                </div>
                                <SecondaryButton type="button" class="!py-2 !text-xs" :disabled="loadingPreview || !inlislite.is_configured" @click="loadPreview">
                                    {{ loadingPreview ? 'Memuat...' : 'Muat Daftar dari INLISLite' }}
                                </SecondaryButton>
                            </div>
                            <PrimaryButton type="button" class="!py-2 !text-xs shrink-0" :disabled="sendingReminder || !inlislite.is_configured || !gowaReady" @click="sendNow">
                                {{ sendingReminder ? 'Mengirim...' : 'Kirim Reminder Sekarang' }}
                            </PrimaryButton>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input v-model="forceResend" type="checkbox" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                            <span>Kirim ulang meski anggota sudah pernah menerima reminder untuk tanggal ini</span>
                        </label>

                        <div v-if="previewError" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-800 dark:text-rose-200">
                            {{ previewError }}
                        </div>

                        <div v-if="previewData" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">
                                    {{ previewData.message }}
                                </span>
                                <div v-if="previewData.items.length > 0" class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                    <span class="rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 px-2.5 py-0.5">
                                        Siap kirim: {{ previewSummary.ready }}
                                    </span>
                                    <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">
                                        Sudah terkirim: {{ previewSummary.alreadySent }}
                                    </span>
                                    <span v-if="previewSummary.invalidPhone > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">
                                        HP tidak valid: {{ previewSummary.invalidPhone }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="previewData.items.length > 0" class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                    <thead class="bg-slate-50 dark:bg-slate-800/70">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Anggota</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">No. WhatsApp</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Tgl Pinjam</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Buku Jatuh Tempo</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="item in previewData.items" :key="item.member_no">
                                            <td class="px-4 py-3 align-top">
                                                <div class="font-bold text-slate-900 dark:text-white">{{ item.member_name }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">{{ item.member_no }}</div>
                                            </td>
                                            <td class="px-4 py-3 align-top font-mono">
                                                <span v-if="item.has_valid_phone" class="text-emerald-700 dark:text-emerald-400">{{ item.normalized_phone }}</span>
                                                <span v-else class="text-rose-600 dark:text-rose-400 font-sans">{{ item.raw_phone || 'Kosong' }} (tidak valid)</span>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <div class="font-semibold text-slate-800 dark:text-slate-200">{{ item.loan_date_formatted || '-' }}</div>
                                                <div class="text-[11px] text-amber-700 dark:text-amber-300">Tempo: {{ item.due_date }}</div>
                                            </td>
                                            <td class="px-4 py-3 align-top">
                                                <ul class="list-disc list-inside space-y-0.5 text-slate-700 dark:text-slate-300">
                                                    <li v-for="(book, idx) in item.books" :key="idx">
                                                        {{ book.title }}
                                                        <span v-if="book.barcode" class="font-mono text-[11px] text-slate-500">({{ book.barcode }})</span>
                                                        <span v-if="book.loan_date_formatted" class="text-[11px] text-slate-500 dark:text-slate-400"> &bull; Pinjam: {{ book.loan_date_formatted }}</span>
                                                    </li>
                                                </ul>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <span
                                                    v-if="item.already_sent"
                                                    class="inline-flex rounded-full bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300"
                                                >
                                                    Sudah Terkirim
                                                </span>
                                                <span
                                                    v-else-if="!item.has_valid_phone"
                                                    class="inline-flex rounded-full bg-rose-100 dark:bg-rose-950/60 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300"
                                                >
                                                    No. HP Tidak Valid
                                                </span>
                                                <span
                                                    v-else
                                                    class="inline-flex rounded-full bg-amber-100 dark:bg-amber-950/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300"
                                                >
                                                    Belum Dikirim
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- TAB 5: Riwayat Pengiriman Reminder Terbaru -->
                <section
                    v-show="activeTab === 'riwayat'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            Riwayat Pengiriman Reminder Terbaru
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Menampilkan 20 log pengiriman pengingat pengembalian buku terakhir.
                        </p>
                    </div>

                    <div v-if="logs.length === 0" class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada riwayat pengiriman reminder.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Waktu / Jatuh Tempo</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Anggota &amp; WA</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Buku</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="log in logs" :key="log.id">
                                    <td class="px-4 py-3 align-top whitespace-nowrap">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ log.sent_at || log.created_at }}</div>
                                        <div class="text-[11px] text-slate-500">Tempo: {{ log.due_date }}</div>
                                        <div class="text-[11px] text-slate-400">{{ log.triggered_by_name }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ log.member_name }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ log.member_no }} &bull; {{ log.phone || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top max-w-xs">
                                        <div class="font-semibold text-slate-700 dark:text-slate-300">{{ log.books_count }} buku</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">{{ log.books_summary }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="log.status === 'sent'
                                                ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                                        >
                                            {{ log.status === 'sent' ? 'Terkirim' : 'Gagal' }}
                                        </span>
                                        <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 max-w-xs">
                                            {{ log.error_message }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
