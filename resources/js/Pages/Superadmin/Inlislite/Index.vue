<script setup>
import { computed, ref } from 'vue';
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

const placeholders = [
    { key: '{nama_instansi}', desc: 'Nama instansi' },
    { key: '{nama_anggota}', desc: 'Nama peminjam' },
    { key: '{nomor_anggota}', desc: 'Nomor anggota INLISLite' },
    { key: '{tanggal_pinjam}', desc: 'Tanggal peminjaman buku (dd/mm/yyyy)' },
    { key: '{tanggal_jatuh_tempo}', desc: 'Tanggal jatuh tempo (dd/mm/yyyy)' },
    { key: '{jumlah_buku}', desc: 'Jumlah buku jatuh tempo' },
    { key: '{daftar_buku}', desc: 'Daftar judul buku & barcode' },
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
    inlislite_ssh_host: '',
    inlislite_ssh_port: props.inlislite?.inlislite_ssh_port ?? 22,
    inlislite_ssh_username: props.inlislite?.inlislite_ssh_username ?? '',
    inlislite_ssh_auth_type: props.inlislite?.inlislite_ssh_auth_type ?? 'password',
    inlislite_ssh_password: '',
    inlislite_ssh_private_key: '',
    inlislite_ssh_passphrase: '',
    clear_ssh_password: false,
    clear_ssh_private_key: false,
    clear_ssh_passphrase: false,
    inlislite_db_host: props.inlislite?.inlislite_db_host ?? '127.0.0.1',
    inlislite_db_port: props.inlislite?.inlislite_db_port ?? 3306,
    inlislite_db_database: props.inlislite?.inlislite_db_database ?? 'inlislite_v3',
    inlislite_db_username: props.inlislite?.inlislite_db_username ?? 'root',
    inlislite_db_password: '',
    clear_db_password: false,
    inlislite_mysql_binary: props.inlislite?.inlislite_mysql_binary ?? 'mysql',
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
const testingConnection = ref(false);
const testResult = ref(null);

const previewDate = ref(props.defaultDueDate ?? '');
const loadingPreview = ref(false);
const previewData = ref(null);
const previewError = ref('');
const sendingReminder = ref(false);
const forceResend = ref(false);

const insertPlaceholder = (key) => {
    const current = form.inlislite_message_template || '';
    form.inlislite_message_template = current ? `${current} ${key}` : key;
    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) {
            copiedKey.value = '';
        }
    }, 1500);
};

const resetTemplate = () => {
    form.inlislite_message_template = props.inlislite?.default_template ?? '';
};

const submitSettings = () => {
    form.put(route('superadmin.inlislite.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.inlislite_ssh_host = '';
            form.inlislite_ssh_password = '';
            form.inlislite_ssh_private_key = '';
            form.inlislite_ssh_passphrase = '';
            form.inlislite_db_password = '';
            form.clear_ssh_password = false;
            form.clear_ssh_private_key = false;
            form.clear_ssh_passphrase = false;
            form.clear_db_password = false;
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
            message: 'Gagal memanggil endpoint uji koneksi SSH.',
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
                        Baca data sirkulasi jatuh tempo dari database MySQL/MariaDB INLISLite v3.3 melalui SSH dan kirim pengingat WhatsApp via GOWA.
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

                <form class="space-y-6" @submit.prevent="submitSettings">
                    <!-- STACK 1: Jadwal, Koneksi SSH & Database INLISLite v3.3 -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    1. Jadwal H-1, Koneksi SSH &amp; Database INLISLite v3.3
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Semua kredensial SSH dan password database disimpan terenkripsi di database dan tidak pernah diekspos ke publik.
                                </p>
                            </div>
                            <SecondaryButton
                                v-if="inlislite.is_configured"
                                type="button"
                                class="!py-1.5 !px-3 !text-xs"
                                :disabled="testingConnection"
                                @click="runTestConnection"
                            >
                                {{ testingConnection ? 'Menguji...' : 'Uji Koneksi SSH & DB' }}
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <div
                                v-if="testResult"
                                class="rounded-xl border p-3.5 text-xs"
                                :class="testResult.ok
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'
                                    : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200'"
                            >
                                {{ testResult.message }}
                            </div>

                            <label class="flex items-start gap-3 rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/50 dark:bg-blue-950/30 p-4 cursor-pointer">
                                <input
                                    id="inlislite_enabled"
                                    v-model="form.inlislite_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-[#082558] dark:text-blue-100">Aktifkan Pengiriman Reminder Otomatis Harian</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Berjalan melalui scheduler Laravel (<code>php artisan schedule:run</code> / cron) setiap hari pada jam kirim WIB di bawah ini. Pengirim WhatsApp: <strong>{{ gowaPhone || (gowaReady ? 'GOWA Terkonfigurasi' : 'Belum diatur') }}</strong>.
                                    </div>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 rounded-xl border border-teal-200 dark:border-teal-800/70 bg-teal-50/50 dark:bg-teal-950/30 p-4 cursor-pointer">
                                <input
                                    id="inlislite_sync_enabled"
                                    v-model="form.inlislite_sync_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-[#082558] dark:text-teal-100">Aktifkan Sinkronisasi Otomatis Data DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Menarik data pengunjung, koleksi judul/eksemplar/digital, anggota, dan rekap bulanan dari INLISLite v3.3 secara otomatis <strong>setiap interval 30 menit</strong> (menit :00 dan :30 WIB).
                                    </div>
                                </div>
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel value="Perpustakaan Target di SITEMO" />
                                    <div
                                        v-if="targetPerpustakaan"
                                        class="mt-1 rounded-lg border border-teal-200 dark:border-teal-800/70 bg-teal-50/50 dark:bg-teal-950/30 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs"
                                    >
                                        <div class="min-w-0">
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
                                        class="mt-1 rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-300"
                                    >
                                        Data DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG (NPP 3308083E1019857) belum ditemukan di database SITEMO.
                                    </div>
                                </div>

                                <div>
                                    <InputLabel for="inlislite_sync_months" value="Rentang Rekap Kunjungan Bulanan (Bulan)" />
                                    <TextInput
                                        id="inlislite_sync_months"
                                        v-model="form.inlislite_sync_months"
                                        :uppercase="false"
                                        type="number"
                                        min="1"
                                        max="24"
                                        class="mt-1 block w-full"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Jumlah bulan terakhir yang di-sinkronkan ke tabel rekap kunjungan bulanan (1–24 bulan).
                                    </p>
                                    <InputError :message="form.errors.inlislite_sync_months" class="mt-1" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="inlislite_send_time" value="Jam Kirim Otomatis (WIB)" />
                                    <TextInput
                                        id="inlislite_send_time"
                                        v-model="form.inlislite_send_time"
                                        :uppercase="false"
                                        type="time"
                                        class="mt-1 block w-full"
                                    />
                                    <InputError :message="form.errors.inlislite_send_time" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="inlislite_days_before" value="Jarak Pengingat (Hari Sebelum Jatuh Tempo)" />
                                    <TextInput
                                        id="inlislite_days_before"
                                        v-model="form.inlislite_days_before"
                                        :uppercase="false"
                                        type="number"
                                        min="1"
                                        max="7"
                                        class="mt-1 block w-full"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Isi <code>1</code> untuk pengingat <strong>H-1</strong> (besok jatuh tempo).
                                    </p>
                                    <InputError :message="form.errors.inlislite_days_before" class="mt-1" />
                                </div>
                            </div>

                            <!-- Koneksi SSH -->
                            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-4">
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Koneksi SSH Server INLISLite
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="md:col-span-2">
                                        <InputLabel for="inlislite_ssh_host" value="Host / IP Server SSH (.env)" />
                                        <div
                                            v-if="inlislite.has_ssh_host"
                                            class="mt-1 rounded-lg border border-emerald-200 dark:border-emerald-800 bg-emerald-50/70 dark:bg-emerald-950/30 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200"
                                        >
                                            <div class="font-bold">IP / Host SSH sudah tersimpan dan disembunyikan.</div>
                                            <p class="mt-0.5 text-[11px] text-emerald-700 dark:text-emerald-300">
                                                Untuk keamanan, nilai disimpan &amp; diedit langsung melalui variabel <code>INLISLITE_SSH_HOST</code> pada file <code>.env</code> server.
                                            </p>
                                        </div>
                                        <template v-else>
                                            <TextInput
                                                id="inlislite_ssh_host"
                                                v-model="form.inlislite_ssh_host"
                                                :uppercase="false"
                                                type="text"
                                                class="mt-1 block w-full font-mono text-xs"
                                                placeholder="192.168.1.50 atau inlislite.domain.go.id"
                                            />
                                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                                Setelah disimpan, nilai akan ditulis ke <code>.env</code> (<code>INLISLITE_SSH_HOST</code>) dan tidak ditampilkan kembali di panel ini.
                                            </p>
                                        </template>
                                        <InputError :message="form.errors.inlislite_ssh_host" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="inlislite_ssh_port" value="Port SSH" />
                                        <TextInput
                                            id="inlislite_ssh_port"
                                            v-model="form.inlislite_ssh_port"
                                            :uppercase="false"
                                            type="number"
                                            min="1"
                                            max="65535"
                                            class="mt-1 block w-full"
                                        />
                                        <InputError :message="form.errors.inlislite_ssh_port" class="mt-1" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <InputLabel for="inlislite_ssh_username" value="Username SSH" />
                                        <TextInput
                                            id="inlislite_ssh_username"
                                            v-model="form.inlislite_ssh_username"
                                            :uppercase="false"
                                            type="text"
                                            class="mt-1 block w-full font-mono text-xs"
                                            placeholder="ubuntu atau root"
                                            autocomplete="off"
                                        />
                                        <InputError :message="form.errors.inlislite_ssh_username" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_ssh_auth_type" value="Metode Autentikasi SSH" />
                                        <select
                                            id="inlislite_ssh_auth_type"
                                            v-model="form.inlislite_ssh_auth_type"
                                            class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-sm shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
                                        >
                                            <option value="password">Password SSH</option>
                                            <option value="key">Private Key SSH</option>
                                        </select>
                                        <InputError :message="form.errors.inlislite_ssh_auth_type" class="mt-1" />
                                    </div>
                                </div>

                                <div v-if="form.inlislite_ssh_auth_type === 'password'">
                                    <InputLabel for="inlislite_ssh_password" value="Password SSH" />
                                    <TextInput
                                        id="inlislite_ssh_password"
                                        v-model="form.inlislite_ssh_password"
                                        :uppercase="false"
                                        type="password"
                                        class="mt-1 block w-full"
                                        :placeholder="inlislite.has_ssh_password ? '•••••••• (biarkan kosong jika tidak diubah)' : 'Masukkan password SSH'"
                                        autocomplete="new-password"
                                    />
                                    <div v-if="inlislite.has_ssh_password" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="text-emerald-600 dark:text-emerald-400 font-medium">Password SSH tersimpan terenkripsi.</span>
                                        <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 cursor-pointer">
                                            <input v-model="form.clear_ssh_password" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                            <span>Hapus password</span>
                                        </label>
                                    </div>
                                    <InputError :message="form.errors.inlislite_ssh_password" class="mt-1" />
                                </div>

                                <div v-else class="space-y-4">
                                    <div>
                                        <InputLabel for="inlislite_ssh_private_key" value="Private Key SSH (OpenSSH / PEM)" />
                                        <TextareaInput
                                            id="inlislite_ssh_private_key"
                                            v-model="form.inlislite_ssh_private_key"
                                            :uppercase="false"
                                            rows="5"
                                            class="mt-1 block w-full font-mono text-xs"
                                            :placeholder="inlislite.has_ssh_private_key ? 'Private key tersimpan terenkripsi (biarkan kosong jika tidak diubah)' : '-----BEGIN OPENSSH PRIVATE KEY-----'"
                                        />
                                        <div v-if="inlislite.has_ssh_private_key" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Private Key tersimpan terenkripsi.</span>
                                            <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 cursor-pointer">
                                                <input v-model="form.clear_ssh_private_key" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                <span>Hapus key</span>
                                            </label>
                                        </div>
                                        <InputError :message="form.errors.inlislite_ssh_private_key" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_ssh_passphrase" value="Passphrase Private Key (Opsional)" />
                                        <TextInput
                                            id="inlislite_ssh_passphrase"
                                            v-model="form.inlislite_ssh_passphrase"
                                            :uppercase="false"
                                            type="password"
                                            class="mt-1 block w-full"
                                            :placeholder="inlislite.has_ssh_passphrase ? '•••••••• (biarkan kosong jika tidak diubah)' : 'Kosongkan jika key tidak ber-passphrase'"
                                            autocomplete="new-password"
                                        />
                                        <div v-if="inlislite.has_ssh_passphrase" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Passphrase tersimpan terenkripsi.</span>
                                            <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 cursor-pointer">
                                                <input v-model="form.clear_ssh_passphrase" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                <span>Hapus passphrase</span>
                                            </label>
                                        </div>
                                        <InputError :message="form.errors.inlislite_ssh_passphrase" class="mt-1" />
                                    </div>
                                </div>
                            </div>

                            <!-- Database MySQL INLISLite v3.3 -->
                            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        Database MySQL / MariaDB INLISLite v3.3 (Di Server SSH)
                                    </div>
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset"
                                        :class="inlislite.db_config_in_env
                                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                                    >
                                        Disimpan di .env
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Seluruh pengaturan database disimpan di file <code>.env</code> (<code>INLISLITE_DB_HOST</code>, <code>INLISLITE_DB_PORT</code>, <code>INLISLITE_DB_DATABASE</code>, <code>INLISLITE_DB_USERNAME</code>, <code>INLISLITE_DB_PASSWORD</code>, <code>INLISLITE_MYSQL_BINARY</code>), bukan di tabel database aplikasi.
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="md:col-span-2">
                                        <InputLabel for="inlislite_db_host" value="Host Database" />
                                        <TextInput
                                            id="inlislite_db_host"
                                            v-model="form.inlislite_db_host"
                                            :uppercase="false"
                                            type="text"
                                            class="mt-1 block w-full font-mono text-xs"
                                            placeholder="127.0.0.1"
                                        />
                                        <InputError :message="form.errors.inlislite_db_host" class="mt-1" />
                                    </div>
                                    <div>
                                        <InputLabel for="inlislite_db_port" value="Port Database" />
                                        <TextInput
                                            id="inlislite_db_port"
                                            v-model="form.inlislite_db_port"
                                            :uppercase="false"
                                            type="number"
                                            min="1"
                                            max="65535"
                                            class="mt-1 block w-full"
                                        />
                                        <InputError :message="form.errors.inlislite_db_port" class="mt-1" />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <InputLabel for="inlislite_db_database" value="Nama Database INLISLite" />
                                        <TextInput
                                            id="inlislite_db_database"
                                            v-model="form.inlislite_db_database"
                                            :uppercase="false"
                                            type="text"
                                            class="mt-1 block w-full font-mono text-xs"
                                            placeholder="inlislite_v3"
                                        />
                                        <InputError :message="form.errors.inlislite_db_database" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_db_username" value="Username Database" />
                                        <TextInput
                                            id="inlislite_db_username"
                                            v-model="form.inlislite_db_username"
                                            :uppercase="false"
                                            type="text"
                                            class="mt-1 block w-full font-mono text-xs"
                                            placeholder="root"
                                            autocomplete="off"
                                        />
                                        <InputError :message="form.errors.inlislite_db_username" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_db_password" value="Password Database (Opsional)" />
                                        <TextInput
                                            id="inlislite_db_password"
                                            v-model="form.inlislite_db_password"
                                            :uppercase="false"
                                            type="password"
                                            class="mt-1 block w-full"
                                            :placeholder="inlislite.has_db_password ? '•••••••• (biarkan kosong jika tidak diubah)' : 'Kosongkan jika tanpa password'"
                                            autocomplete="new-password"
                                        />
                                        <div v-if="inlislite.has_db_password" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Password DB tersimpan di .env (INLISLITE_DB_PASSWORD).</span>
                                            <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 cursor-pointer">
                                                <input v-model="form.clear_db_password" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                <span>Hapus password</span>
                                            </label>
                                        </div>
                                        <InputError :message="form.errors.inlislite_db_password" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_mysql_binary" value="Path Binary MySQL / MariaDB" />
                                        <TextInput
                                            id="inlislite_mysql_binary"
                                            v-model="form.inlislite_mysql_binary"
                                            :uppercase="false"
                                            type="text"
                                            class="mt-1 block w-full font-mono text-xs"
                                            placeholder="mysql"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Contoh Windows XAMPP: <code>C:/xampp/mysql/bin/mysql.exe</code> atau Linux: <code>mysql</code>.
                                        </p>
                                        <InputError :message="form.errors.inlislite_mysql_binary" class="mt-1" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- STACK 2: Template Pesan WhatsApp Pengingat H-1 -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    2. Template Pesan WhatsApp Pengingat H-1
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Beberapa buku milik anggota yang sama pada tanggal jatuh tempo yang sama otomatis digabung menjadi 1 pesan WhatsApp.
                                </p>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetTemplate">
                                Reset Template Default
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-4">
                            <div>
                                <TextareaInput
                                    id="inlislite_message_template"
                                    v-model="form.inlislite_message_template"
                                    :uppercase="false"
                                    rows="9"
                                    class="mt-1 block w-full font-mono text-xs leading-relaxed"
                                />
                                <InputError :message="form.errors.inlislite_message_template" class="mt-1" />

                                <div class="mt-3">
                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                                        Variabel tersedia (klik untuk menyisipkan):
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            v-for="item in placeholders"
                                            :key="item.key"
                                            type="button"
                                            :title="item.desc"
                                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 transition"
                                            @click="insertPlaceholder(item.key)"
                                        >
                                            <span>{{ item.key }}</span>
                                            <span v-if="copiedKey === item.key" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan INLISLite
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- STACK 2C: Laporan Harian ke Admin Bidang (16:00 WIB) -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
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

                <!-- STACK 2B: Sinkronisasi Data DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG -->
                <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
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

                <!-- STACK 3: Pratinjau Peminjaman H-1 & Kirim Sekarang -->
                <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            3. Pratinjau Peminjaman Jatuh Tempo H-1 &amp; Kirim Sekarang
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Muat daftar peminjam jatuh tempo langsung dari database INLISLite v3.3 sebelum mengirim pengingat melalui GOWA.
                        </p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="flex flex-wrap items-end gap-3">
                            <div>
                                <InputLabel for="preview_due_date" value="Tanggal Jatuh Tempo Target" />
                                <TextInput
                                    id="preview_due_date"
                                    v-model="previewDate"
                                    :uppercase="false"
                                    type="date"
                                    class="mt-1 block"
                                />
                            </div>
                            <SecondaryButton type="button" :disabled="loadingPreview || !inlislite.is_configured" @click="loadPreview">
                                {{ loadingPreview ? 'Memuat...' : 'Muat Daftar dari INLISLite' }}
                            </SecondaryButton>
                            <PrimaryButton type="button" :disabled="sendingReminder || !inlislite.is_configured || !gowaReady" @click="sendNow">
                                {{ sendingReminder ? 'Mengirim...' : 'Kirim Reminder Sekarang' }}
                            </PrimaryButton>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input v-model="forceResend" type="checkbox" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                            <span>Kirim ulang meski anggota sudah pernah menerima reminder untuk tanggal ini</span>
                        </label>

                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Pengingat pengembalian otomatis dimulai pukul <strong>{{ form.inlislite_send_time || '07:30' }} WIB</strong> dengan jeda <strong>10 detik</strong> tiap nomor anggota untuk menjaga keamanan akun WhatsApp.
                        </p>

                        <div v-if="previewError" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-800 dark:text-rose-200">
                            {{ previewError }}
                        </div>

                        <div v-if="previewData" class="space-y-3">
                            <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ previewData.message }}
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

                <!-- STACK 4: Riwayat Pengiriman Reminder Terbaru -->
                <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            4. Riwayat Pengiriman Reminder Terbaru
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
