<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    gowa: {
        type: Object,
        default: () => ({}),
    },
    activationLogs: {
        type: Object,
        default: () => ({ data: [], links: [], from: null, to: null, total: 0 }),
    },
    activationStats: {
        type: Object,
        default: () => ({ total: 0, sent: 0, failed: 0, skipped: 0 }),
    },
    logFilters: {
        type: Object,
        default: () => ({ search: '', status: '', tab: '' }),
    },
    notificationLogs: {
        type: Object,
        default: () => ({ data: [], links: [], from: null, to: null, total: 0 }),
    },
    notificationStats: {
        type: Object,
        default: () => ({ total: 0, sent: 0, failed: 0 }),
    },
    notificationTypeOptions: {
        type: Array,
        default: () => [],
    },
    notifFilters: {
        type: Object,
        default: () => ({ search: '', type: '', status: '' }),
    },
    recentTestLogs: {
        type: Array,
        default: () => [],
    },
});

const initialTab = props.logFilters?.tab === 'notif'
    || props.notifFilters?.search
    || props.notifFilters?.type
    || props.notifFilters?.status
    ? 'notif'
    : (props.logFilters?.tab === 'riwayat'
        || props.logFilters?.search
        || props.logFilters?.status
        ? 'riwayat'
        : 'koneksi');

const activeTab = ref(initialTab);

const tabs = computed(() => [
    { id: 'koneksi', label: 'Koneksi & Akun WA' },
    { id: 'penerima', label: 'Penerima & Template' },
    { id: 'uji', label: 'Uji Coba Kirim' },
    { id: 'notif', label: 'Riwayat Pengiriman Notif', count: Number(props.notificationStats?.total ?? 0) },
    { id: 'riwayat', label: 'Riwayat Link Aktivasi', count: Number(props.activationStats?.total ?? 0) },
]);

const logSearch = ref(props.logFilters?.search ?? '');
const logStatus = ref(props.logFilters?.status ?? '');
const resendingUserId = ref(null);

const notifSearch = ref(props.notifFilters?.search ?? '');
const notifType = ref(props.notifFilters?.type ?? '');
const notifStatus = ref(props.notifFilters?.status ?? '');
const selectedNotifModal = ref(null);

watch(() => props.logFilters, (val) => {
    logSearch.value = val?.search ?? '';
    logStatus.value = val?.status ?? '';
    if (val?.tab === 'riwayat') {
        activeTab.value = 'riwayat';
    } else if (val?.tab === 'notif') {
        activeTab.value = 'notif';
    }
});

watch(() => props.notifFilters, (val) => {
    notifSearch.value = val?.search ?? '';
    notifType.value = val?.type ?? '';
    notifStatus.value = val?.status ?? '';
});

const applyNotifFilters = () => {
    router.get(
        route('superadmin.gowa.edit'),
        {
            tab: 'notif',
            notif_search: notifSearch.value || undefined,
            notif_type: notifType.value || undefined,
            notif_status: notifStatus.value || undefined,
        },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
};

const resetNotifFilters = () => {
    notifSearch.value = '';
    notifType.value = '';
    notifStatus.value = '';
    applyNotifFilters();
};

const notifTypeBadgeClass = (type) => {
    switch (type) {
        case 'mitra_activation':
            return 'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-950/60 dark:text-teal-300';
        case 'claim_new':
            return 'bg-cyan-50 text-cyan-700 ring-cyan-600/20 dark:bg-cyan-950/60 dark:text-cyan-300';
        case 'due_reminder':
            return 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300';
        case 'loan':
            return 'bg-blue-50 text-[#1352B8] ring-blue-600/20 dark:bg-blue-950/60 dark:text-blue-300';
        case 'return':
            return 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'daily_report':
            return 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-950/60 dark:text-indigo-300';
        case 'calendar_event':
            return 'bg-violet-50 text-violet-700 ring-violet-600/20 dark:bg-violet-950/60 dark:text-violet-300';
        case 'invalid_whatsapp':
            return 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';
        case 'test':
            return 'bg-slate-100 text-slate-700 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-200';
        default:
            return 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300';
    }
};

const applyLogFilters = () => {
    router.get(
        route('superadmin.gowa.edit'),
        {
            tab: 'riwayat',
            log_search: logSearch.value || undefined,
            log_status: logStatus.value || undefined,
        },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
};

const resetLogFilters = () => {
    logSearch.value = '';
    logStatus.value = '';
    applyLogFilters();
};

const resendActivation = (log) => {
    if (!log?.user_id || resendingUserId.value !== null) {
        return;
    }

    resendingUserId.value = log.user_id;
    router.post(
        route('superadmin.gowa.activation-resend', log.user_id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                resendingUserId.value = null;
            },
        },
    );
};

const logStatusBadgeClass = (status) => {
    switch (status) {
        case 'sent':
            return 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'failed':
            return 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';
        case 'skipped':
            return 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300';
        default:
            return 'bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300';
    }
};

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const tabButtonClass = (id) =>
    activeTab.value === id
        ? 'bg-[#082558] text-white dark:bg-blue-600 shadow-sm'
        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800';

const placeholders = [
    { key: '{nama_pemohon}', desc: 'Nama lengkap pendaftar' },
    { key: '{email_pemohon}', desc: 'Email pemohon' },
    { key: '{nama_perpustakaan}', desc: 'Nama perpustakaan' },
    { key: '{npp}', desc: 'Nomor NPP perpustakaan' },
    { key: '{wilayah}', desc: 'Desa & Kecamatan' },
    { key: '{catatan}', desc: 'Keterangan/jabatan pemohon' },
    { key: '{link_persetujuan}', desc: 'Tautan panel persetujuan' },
];

const form = useForm({
    gowa_enabled: Boolean(props.gowa?.gowa_enabled),
    gowa_base_url: props.gowa?.gowa_base_url ?? '',
    gowa_username: props.gowa?.gowa_username ?? '',
    gowa_password: '',
    clear_password: false,
    gowa_device_id: props.gowa?.gowa_device_id ?? '',
    gowa_admin_bidang_phones: props.gowa?.gowa_admin_bidang_phones ?? '',
    gowa_message_template: props.gowa?.gowa_message_template ?? props.gowa?.default_template ?? '',
    gowa_timeout: props.gowa?.gowa_timeout ?? 10,
});

const testForm = useForm({
    test_phone: '',
    test_message: 'Uji coba notifikasi GOWA dari SITEMO NPP DISPUSPA Kabupaten Magelang berhasil.',
});

const copiedKey = ref('');
const editingServerUrl = ref(false);
const checkingStatus = ref(false);
const statusNotice = ref(null);

const liveAccount = reactive({
    connected: Boolean(props.gowa?.account_connected),
    name: props.gowa?.account_name ?? '',
    phone: props.gowa?.account_phone ?? '',
    checked_at: props.gowa?.account_checked_at ?? '',
});

watch(() => props.gowa, (val) => {
    liveAccount.connected = Boolean(val?.account_connected);
    liveAccount.name = val?.account_name ?? '';
    liveAccount.phone = val?.account_phone ?? '';
    liveAccount.checked_at = val?.account_checked_at ?? '';
});

const fetchAccountStatus = async (notify = true) => {
    checkingStatus.value = true;
    if (notify) {
        statusNotice.value = null;
    }

    try {
        const res = await fetch(route('superadmin.gowa.status'), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const data = await res.json();

        liveAccount.connected = Boolean(data.connected);
        liveAccount.name = data.account_name ?? '';
        liveAccount.phone = data.phone ?? '';
        liveAccount.checked_at = data.checked_at ?? '';

        if (data.connected) {
            editingServerUrl.value = false;
        }

        if (notify) {
            statusNotice.value = {
                type: data.connected ? 'success' : 'error',
                message: data.message ?? '',
            };
        }
    } catch {
        if (notify) {
            statusNotice.value = { type: 'error', message: 'Gagal memeriksa status akun WhatsApp di server GOWA.' };
        }
    } finally {
        checkingStatus.value = false;
    }
};

const checkAccountStatus = () => fetchAccountStatus(true);

onMounted(() => {
    if (props.gowa?.gowa_base_url) {
        fetchAccountStatus(false);
    }
});

const insertPlaceholder = (key) => {
    const current = form.gowa_message_template || '';
    form.gowa_message_template = current ? `${current} ${key}` : key;
    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) {
            copiedKey.value = '';
        }
    }, 1500);
};

const resetTemplate = () => {
    form.gowa_message_template = props.gowa?.default_template ?? '';
};

const submitSettings = () => {
    form.put(route('superadmin.gowa.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.gowa_password = '';
            form.clear_password = false;
            if (form.gowa_base_url) {
                fetchAccountStatus(true);
            }
        },
        onError: (errors) => {
            const keys = Object.keys(errors);
            if (keys.length === 0) {
                return;
            }
            if (keys.some((k) => k === 'gowa_admin_bidang_phones' || k === 'gowa_message_template')) {
                activeTab.value = 'penerima';
            } else {
                activeTab.value = 'koneksi';
            }
        },
    });
};

const submitTest = () => {
    testForm.post(route('superadmin.gowa.test'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout title="Notifikasi WhatsApp (GOWA)">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Notifikasi WhatsApp (GOWA)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Pengaturan koneksi server WhatsApp, daftar penerima Admin Bidang, template pesan, dan uji coba pengiriman.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="gowa.gowa_enabled
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                    >
                        <span class="size-2 rounded-full" :class="gowa.gowa_enabled ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ gowa.gowa_enabled ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="liveAccount.connected
                            ? 'bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 ring-teal-600/20'
                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20'"
                    >
                        <span class="size-2 rounded-full" :class="liveAccount.connected ? 'bg-teal-500' : 'bg-amber-500'" />
                        {{ liveAccount.connected ? 'WA Terhubung' : 'WA Belum Terhubung' }}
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
                    v-if="statusNotice"
                    class="rounded-xl border p-4 text-sm"
                    :class="statusNotice.type === 'success'
                        ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'
                        : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200'"
                >
                    {{ statusNotice.message }}
                </div>

                <!-- Tab Bar -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-1.5 overflow-x-auto">
                    <nav class="flex items-center gap-1 min-w-max" aria-label="Tab Notifikasi WhatsApp">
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
                                v-if="tab.count > 0"
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold tabular-nums"
                                :class="activeTab === tab.id
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200'"
                            >
                                {{ formatNumber(tab.count) }}
                            </span>
                        </button>
                    </nav>
                </div>

                <form v-show="activeTab === 'koneksi' || activeTab === 'penerima'" class="space-y-6" @submit.prevent="submitSettings">
                    <!-- TAB 1: Koneksi Server GOWA -->
                    <section
                        v-show="activeTab === 'koneksi'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Koneksi Server GOWA
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Endpoint REST API Go-WhatsApp-Web-MultiDevice (<code class="text-[11px]">POST /send/message</code>).
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                Single Device &middot; Basic Auth
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            <!-- Toggle Aktifkan Notifikasi -->
                            <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-4 py-3.5">
                                <div class="min-w-0">
                                    <label for="gowa_enabled" class="text-sm font-bold text-[#082558] dark:text-white cursor-pointer">
                                        Aktifkan Notifikasi WhatsApp Otomatis
                                    </label>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        Kirim pesan otomatis ke Admin Bidang untuk pengajuan akun, reminder H-1, laporan harian, dan kalender event.
                                    </p>
                                </div>
                                <button
                                    id="gowa_enabled"
                                    type="button"
                                    role="switch"
                                    :aria-checked="form.gowa_enabled"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#1352B8] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                                    :class="form.gowa_enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                                    @click="form.gowa_enabled = !form.gowa_enabled"
                                >
                                    <span
                                        aria-hidden="true"
                                        class="pointer-events-none inline-block size-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                        :class="form.gowa_enabled ? 'translate-x-5' : 'translate-x-0'"
                                    />
                                </button>
                            </div>
                            <InputError :message="form.errors.gowa_enabled" />

                            <!-- Status / URL Server GOWA -->
                            <div
                                v-if="liveAccount.connected && !editingServerUrl"
                                class="rounded-xl border border-emerald-200 dark:border-emerald-800/80 bg-gradient-to-r from-emerald-50/90 to-teal-50/60 dark:from-emerald-950/40 dark:to-teal-950/30 p-4"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="size-11 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-base font-extrabold text-emerald-900 dark:text-emerald-200 leading-tight">
                                                    {{ liveAccount.phone || '-' }}
                                                </span>
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 dark:bg-emerald-900/70 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-200">
                                                    <span class="size-1.5 rounded-full bg-emerald-500" />
                                                    Terhubung
                                                </span>
                                            </div>
                                            <div class="mt-0.5 text-xs text-slate-600 dark:text-slate-300 truncate">
                                                <span v-if="liveAccount.name">Akun: <strong class="text-slate-900 dark:text-white">{{ liveAccount.name }}</strong></span>
                                                <span v-if="liveAccount.name && liveAccount.checked_at" class="mx-1.5 text-slate-400">&middot;</span>
                                                <span v-if="liveAccount.checked_at" class="text-[11px] text-slate-500 dark:text-slate-400">Dicek: {{ liveAccount.checked_at }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0 sm:justify-end">
                                        <SecondaryButton
                                            type="button"
                                            class="!py-1.5 !px-3 !text-xs"
                                            :disabled="checkingStatus"
                                            @click="checkAccountStatus"
                                        >
                                            {{ checkingStatus ? 'Memeriksa...' : 'Cek Status Akun' }}
                                        </SecondaryButton>
                                        <SecondaryButton
                                            type="button"
                                            class="!py-1.5 !px-3 !text-xs"
                                            @click="editingServerUrl = true"
                                        >
                                            Ubah URL Server
                                        </SecondaryButton>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-else
                                class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/30 p-4 space-y-2"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <InputLabel for="gowa_base_url" value="Base URL Server GOWA" />
                                    <div class="flex items-center gap-2">
                                        <SecondaryButton
                                            v-if="gowa.gowa_base_url || form.gowa_base_url"
                                            type="button"
                                            class="!py-1 !px-2.5 !text-xs"
                                            :disabled="checkingStatus"
                                            @click="checkAccountStatus"
                                        >
                                            {{ checkingStatus ? 'Memeriksa...' : 'Cek Status Akun' }}
                                        </SecondaryButton>
                                        <button
                                            v-if="liveAccount.connected && editingServerUrl"
                                            type="button"
                                            class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:underline"
                                            @click="editingServerUrl = false"
                                        >
                                            Batal Ubah
                                        </button>
                                    </div>
                                </div>
                                <TextInput
                                    id="gowa_base_url"
                                    v-model="form.gowa_base_url"
                                    :uppercase="false"
                                    type="url"
                                    class="block w-full font-mono text-xs"
                                    placeholder="http://localhost:3000 atau https://gowa.domain.go.id"
                                />
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Tanpa garis miring di akhir dan tanpa <code>/send/message</code>. Setelah disimpan, sistem otomatis memeriksa nomor WhatsApp yang terhubung.
                                </p>
                                <p v-if="liveAccount.checked_at && !liveAccount.connected" class="text-[11px] text-amber-700 dark:text-amber-300 font-medium">
                                    Pengecekan terakhir ({{ liveAccount.checked_at }}): belum ada nomor WhatsApp yang terhubung.
                                </p>
                                <InputError :message="form.errors.gowa_base_url" />
                            </div>

                            <!-- Autentikasi & Batas Waktu (3 kolom seimbang) -->
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/40 dark:bg-slate-800/20 p-4 space-y-3.5">
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Autentikasi &amp; Batas Waktu
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <InputLabel for="gowa_username" value="Username Basic Auth" />
                                        <TextInput
                                            id="gowa_username"
                                            v-model="form.gowa_username"
                                            :uppercase="false"
                                            type="text"
                                            class="mt-1 block w-full text-xs"
                                            placeholder="Opsional (mis. admin)"
                                            autocomplete="off"
                                        />
                                        <InputError :message="form.errors.gowa_username" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="gowa_password" value="Password Basic Auth" />
                                        <TextInput
                                            id="gowa_password"
                                            v-model="form.gowa_password"
                                            :uppercase="false"
                                            type="password"
                                            class="mt-1 block w-full text-xs"
                                            :placeholder="gowa.has_password ? '•••••••• (tidak diubah)' : 'Opsional'"
                                            autocomplete="new-password"
                                        />
                                        <div v-if="gowa.has_password" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">Tersimpan</span>
                                            <label class="inline-flex items-center gap-1 text-rose-600 dark:text-rose-400 cursor-pointer">
                                                <input v-model="form.clear_password" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                                <span>Hapus</span>
                                            </label>
                                        </div>
                                        <InputError :message="form.errors.gowa_password" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="gowa_timeout" value="Timeout Koneksi (detik)" />
                                        <TextInput
                                            id="gowa_timeout"
                                            v-model="form.gowa_timeout"
                                            :uppercase="false"
                                            type="number"
                                            min="3"
                                            max="30"
                                            class="mt-1 block w-full text-xs"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Rentang 3–30 detik (bawaan: 10).
                                        </p>
                                        <InputError :message="form.errors.gowa_timeout" class="mt-1" />
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Status saat ini:
                                    <strong :class="form.gowa_enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300'">
                                        {{ form.gowa_enabled ? 'Aktif' : 'Nonaktif' }}
                                    </strong>
                                </span>
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan GOWA
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- TAB 2: Penerima Admin Bidang & Template Pesan -->
                    <section
                        v-show="activeTab === 'penerima'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Penerima Admin Bidang &amp; Template Pesan
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Tentukan nomor WhatsApp personal atau ID grup WhatsApp Admin Bidang Perpustakaan.
                                </p>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetTemplate">
                                Reset Template Default
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <div>
                                <InputLabel for="gowa_admin_bidang_phones" value="Nomor WhatsApp / ID Grup Admin Bidang" />
                                <TextareaInput
                                    id="gowa_admin_bidang_phones"
                                    v-model="form.gowa_admin_bidang_phones"
                                    :uppercase="false"
                                    rows="4"
                                    class="mt-1 block w-full font-mono text-xs"
                                    placeholder="081234567890&#10;6289876543210&#10;120363021234567890@g.us"
                                />
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    Pisahkan beberapa tujuan dengan baris baru atau koma. Format yang didukung: <code>08...</code>, <code>628...</code>, atau ID grup <code>...@g.us</code>.
                                </p>
                                <InputError :message="form.errors.gowa_admin_bidang_phones" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="gowa_message_template" value="Template Pesan Notifikasi" />
                                <TextareaInput
                                    id="gowa_message_template"
                                    v-model="form.gowa_message_template"
                                    :uppercase="false"
                                    rows="9"
                                    class="mt-1 block w-full font-mono text-xs leading-relaxed"
                                />
                                <InputError :message="form.errors.gowa_message_template" class="mt-1" />

                                <div class="mt-3">
                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                                        Variabel tersedia (klik untuk menyisipkan ke template):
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
                                    Simpan Pengaturan GOWA
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>

                <!-- TAB 3: Uji Coba Kirim WhatsApp -->
                <div v-show="activeTab === 'uji'" class="space-y-6">
                    <section
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Uji Coba Kirim WhatsApp
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Simpan pengaturan terlebih dahulu sebelum mengirim pesan uji coba menggunakan konfigurasi GOWA yang tersimpan.
                            </p>
                        </div>

                        <form class="p-6 space-y-4" @submit.prevent="submitTest">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="test_phone" value="Nomor WhatsApp / ID Grup Tujuan (Opsional)" />
                                    <TextInput
                                        id="test_phone"
                                        v-model="testForm.test_phone"
                                        :uppercase="false"
                                        type="text"
                                        class="mt-1 block w-full"
                                        placeholder="Kosongkan untuk pakai nomor Admin Bidang pertama"
                                    />
                                    <InputError :message="testForm.errors.test_phone" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="test_message" value="Pesan Uji Coba" />
                                    <TextInput
                                        id="test_message"
                                        v-model="testForm.test_message"
                                        :uppercase="false"
                                        type="text"
                                        class="mt-1 block w-full"
                                    />
                                    <InputError :message="testForm.errors.test_message" class="mt-1" />
                                </div>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="testForm.processing">
                                    Kirim Pesan Uji Coba
                                </PrimaryButton>
                            </div>
                        </form>
                    </section>

                    <!-- Riwayat Uji Coba Terkirim -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h4 class="text-sm font-bold text-[#082558] dark:text-white">
                                    Riwayat Uji Coba Terkirim
                                </h4>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Menampilkan 5 pengiriman pesan uji coba terakhir.
                                </p>
                            </div>
                            <button
                                type="button"
                                class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                @click="activeTab = 'notif'"
                            >
                                Lihat Semua Riwayat Notif &rarr;
                            </button>
                        </div>

                        <div v-if="!recentTestLogs || recentTestLogs.length === 0" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                            Belum ada riwayat uji coba pengiriman WhatsApp.
                        </div>

                        <div v-else class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50 dark:bg-slate-800/70">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu</th>
                                        <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Tujuan</th>
                                        <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Ringkasan Pesan</th>
                                        <th class="px-4 py-2.5 text-center font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status</th>
                                        <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                                    <tr v-for="log in recentTestLogs" :key="log.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                        <td class="px-4 py-2.5 whitespace-nowrap text-slate-600 dark:text-slate-300 tabular-nums">{{ log.sent_at || log.created_at || '-' }}</td>
                                        <td class="px-4 py-2.5 whitespace-nowrap font-mono text-slate-700 dark:text-slate-200">{{ log.phone || '-' }}</td>
                                        <td class="px-4 py-2.5 max-w-xs text-slate-600 dark:text-slate-300">
                                            <span class="line-clamp-1">{{ log.message_excerpt }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 ring-inset"
                                                :class="logStatusBadgeClass(log.status)"
                                            >
                                                {{ log.status_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                                            <span v-if="log.error_message" class="text-rose-600 dark:text-rose-400">{{ log.error_message }}</span>
                                            <span v-else-if="log.http_status" class="font-mono">HTTP {{ log.http_status }}</span>
                                            <span v-else>&mdash;</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <!-- TAB 4: Riwayat Pengiriman Notifikasi WhatsApp -->
                <section
                    v-show="activeTab === 'notif'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            Riwayat Pengiriman Notifikasi WhatsApp
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Rekam jejak seluruh notifikasi yang dikirim melalui GOWA: uji coba, klaim perpustakaan, aktivasi mitra, reminder H-1, sirkulasi, laporan harian, event, dan info WA tidak valid.
                        </p>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Summary KPI Cards -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Pengiriman</div>
                                <div class="mt-1 text-2xl font-extrabold tabular-nums text-[#082558] dark:text-white">
                                    {{ formatNumber(notificationStats.total) }}
                                </div>
                            </div>
                            <div class="rounded-xl border border-emerald-200/70 dark:border-emerald-900/60 bg-emerald-50/70 dark:bg-emerald-950/30 p-3.5">
                                <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Terkirim</div>
                                <div class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300">
                                    {{ formatNumber(notificationStats.sent) }}
                                </div>
                            </div>
                            <div class="rounded-xl border border-rose-200/70 dark:border-rose-900/60 bg-rose-50/70 dark:bg-rose-950/30 p-3.5">
                                <div class="text-[11px] font-semibold text-rose-700 dark:text-rose-300">Gagal</div>
                                <div class="mt-1 text-2xl font-extrabold tabular-nums text-rose-700 dark:text-rose-300">
                                    {{ formatNumber(notificationStats.failed) }}
                                </div>
                            </div>
                        </div>

                        <!-- Filter Toolbar -->
                        <form class="flex flex-col md:flex-row gap-2.5" @submit.prevent="applyNotifFilters">
                            <div class="relative flex-1">
                                <svg class="size-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                                </svg>
                                <input
                                    v-model="notifSearch"
                                    type="text"
                                    placeholder="Cari penerima, nomor WA, atau isi pesan..."
                                    class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:border-[#1352B8] focus:ring-[#1352B8] ps-9 py-2"
                                >
                            </div>
                            <select
                                v-model="notifType"
                                class="rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-[#1352B8] focus:ring-[#1352B8] py-2 md:w-48"
                            >
                                <option value="">Semua Jenis Notifikasi</option>
                                <option
                                    v-for="opt in notificationTypeOptions"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <select
                                v-model="notifStatus"
                                class="rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-[#1352B8] focus:ring-[#1352B8] py-2 md:w-36"
                            >
                                <option value="">Semua Status</option>
                                <option value="sent">Terkirim</option>
                                <option value="failed">Gagal</option>
                            </select>
                            <div class="flex items-center gap-2">
                                <PrimaryButton type="submit" class="!py-2 !px-4 !text-xs">
                                    Filter
                                </PrimaryButton>
                                <SecondaryButton
                                    v-if="notifSearch || notifType || notifStatus"
                                    type="button"
                                    class="!py-2 !px-3 !text-xs"
                                    @click="resetNotifFilters"
                                >
                                    Reset
                                </SecondaryButton>
                            </div>
                        </form>

                        <!-- Empty State -->
                        <div
                            v-if="!notificationLogs.data || notificationLogs.data.length === 0"
                            class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/30 p-10 text-center text-xs text-slate-500 dark:text-slate-400"
                        >
                            Belum ada riwayat pengiriman notifikasi WhatsApp untuk filter ini.
                        </div>

                        <!-- Table -->
                        <div v-else class="overflow-x-auto rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50 dark:bg-slate-800/70">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Jenis</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400">Penerima &amp; Nomor WA</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400">Isi Pesan</th>
                                        <th class="px-4 py-3 text-center font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Pengirim / Sumber</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                                    <tr
                                        v-for="log in notificationLogs.data"
                                        :key="log.id"
                                        class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition"
                                    >
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300 tabular-nums align-top">
                                            {{ log.sent_at || log.created_at || '-' }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap align-top">
                                            <span
                                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                                :class="notifTypeBadgeClass(log.notification_type)"
                                            >
                                                {{ log.type_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 min-w-[160px] align-top">
                                            <div class="font-bold text-slate-900 dark:text-white">{{ log.recipient_name || '-' }}</div>
                                            <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ log.phone || '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3 max-w-xs align-top">
                                            <div class="text-slate-700 dark:text-slate-300 line-clamp-2">{{ log.message_excerpt }}</div>
                                            <button
                                                type="button"
                                                class="mt-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                                @click="selectedNotifModal = log"
                                            >
                                                Lihat penuh
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap align-top">
                                            <span
                                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 ring-inset"
                                                :class="logStatusBadgeClass(log.status)"
                                            >
                                                {{ log.status_label }}
                                            </span>
                                            <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 max-w-[180px] whitespace-normal text-left">
                                                {{ log.error_message }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap align-top">
                                            <div class="font-semibold text-slate-700 dark:text-slate-200">{{ log.triggered_by_name }}</div>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ log.source_label }}</div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="notificationLogs.links && notificationLogs.links.length > 3"
                            class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2"
                        >
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                Menampilkan {{ notificationLogs.from ?? 0 }}&ndash;{{ notificationLogs.to ?? 0 }} dari {{ formatNumber(notificationLogs.total ?? 0) }} riwayat
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <template v-for="(link, idx) in notificationLogs.links" :key="idx">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url.includes('tab=') ? link.url : `${link.url}${link.url.includes('?') ? '&' : '?'}tab=notif`"
                                        preserve-scroll
                                        preserve-state
                                        class="px-3 py-1.5 text-xs font-medium rounded-lg border transition"
                                        :class="link.active
                                            ? 'bg-[#1352B8] text-white border-[#1352B8]'
                                            : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                        v-html="link.label"
                                    />
                                    <span
                                        v-else
                                        class="px-3 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                        v-html="link.label"
                                    />
                                </template>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- TAB 4: Riwayat Pengiriman Link Aktivasi -->
                <section
                    v-show="activeTab === 'riwayat'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            Riwayat Pengiriman Link Aktivasi Mitra
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Pantau status pengiriman tautan aktivasi WhatsApp saat pendaftaran baru, kirim ulang oleh mitra, atau kirim ulang oleh admin.
                        </p>
                    </div>

                    <div class="p-6 space-y-5">
                        <!-- Summary KPI Cards -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                            <div class="rounded-xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Pengiriman</div>
                                <div class="mt-1 text-2xl font-extrabold tabular-nums text-[#082558] dark:text-white">
                                    {{ formatNumber(activationStats.total) }}
                                </div>
                            </div>
                            <div class="rounded-xl border border-emerald-200/70 dark:border-emerald-900/60 bg-emerald-50/70 dark:bg-emerald-950/30 p-3.5">
                                <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Terkirim</div>
                                <div class="mt-1 text-2xl font-extrabold tabular-nums text-emerald-700 dark:text-emerald-300">
                                    {{ formatNumber(activationStats.sent) }}
                                </div>
                            </div>
                            <div class="rounded-xl border border-rose-200/70 dark:border-rose-900/60 bg-rose-50/70 dark:bg-rose-950/30 p-3.5">
                                <div class="text-[11px] font-semibold text-rose-700 dark:text-rose-300">Gagal</div>
                                <div class="mt-1 text-2xl font-extrabold tabular-nums text-rose-700 dark:text-rose-300">
                                    {{ formatNumber(activationStats.failed) }}
                                </div>
                            </div>
                            <div class="rounded-xl border border-amber-200/70 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/30 p-3.5">
                                <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-300">Dilewati</div>
                                <div class="mt-1 text-2xl font-extrabold tabular-nums text-amber-700 dark:text-amber-300">
                                    {{ formatNumber(activationStats.skipped) }}
                                </div>
                            </div>
                        </div>

                        <!-- Filter Toolbar -->
                        <form class="flex flex-col sm:flex-row gap-2.5" @submit.prevent="applyLogFilters">
                            <div class="relative flex-1">
                                <svg class="size-4 text-slate-400 absolute left-3 top-2.5 pointer-events-none" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                                </svg>
                                <input
                                    v-model="logSearch"
                                    type="text"
                                    placeholder="Cari nama, email, atau nomor WhatsApp..."
                                    class="w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:border-[#1352B8] focus:ring-[#1352B8] ps-9 py-2"
                                >
                            </div>
                            <select
                                v-model="logStatus"
                                class="rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-[#1352B8] focus:ring-[#1352B8] py-2 sm:w-44"
                            >
                                <option value="">Semua Status Kirim</option>
                                <option value="sent">Terkirim</option>
                                <option value="failed">Gagal</option>
                                <option value="skipped">Dilewati</option>
                            </select>
                            <div class="flex items-center gap-2">
                                <PrimaryButton type="submit" class="!py-2 !px-4 !text-xs">
                                    Filter
                                </PrimaryButton>
                                <SecondaryButton
                                    v-if="logSearch || logStatus"
                                    type="button"
                                    class="!py-2 !px-3 !text-xs"
                                    @click="resetLogFilters"
                                >
                                    Reset
                                </SecondaryButton>
                            </div>
                        </form>

                        <!-- Empty State -->
                        <div
                            v-if="!activationLogs.data || activationLogs.data.length === 0"
                            class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-800/30 p-10 text-center text-xs text-slate-500 dark:text-slate-400"
                        >
                            Belum ada riwayat pengiriman tautan aktivasi WhatsApp.
                        </div>

                        <!-- Table -->
                        <div v-else class="overflow-x-auto rounded-xl border border-slate-200/80 dark:border-slate-800">
                            <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                                <thead class="bg-slate-50 dark:bg-slate-800/70">
                                    <tr>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400">Pendaftar</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Nomor WhatsApp</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Pemicu</th>
                                        <th class="px-4 py-3 text-center font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status Kirim</th>
                                        <th class="px-4 py-3 text-center font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status Akun</th>
                                        <th class="px-4 py-3 text-left font-bold text-slate-500 dark:text-slate-400">Keterangan</th>
                                        <th class="px-4 py-3 text-right font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                                    <tr
                                        v-for="log in activationLogs.data"
                                        :key="log.id"
                                        class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition"
                                    >
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300 tabular-nums">
                                            {{ log.sent_at || log.created_at || '-' }}
                                        </td>
                                        <td class="px-4 py-3 min-w-[180px]">
                                            <div class="font-bold text-slate-900 dark:text-white">{{ log.user_name }}</div>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 break-all">{{ log.user_email }}</div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap font-mono text-slate-700 dark:text-slate-200">
                                            {{ log.phone || '-' }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-300">
                                            {{ log.trigger_label }}
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1 ring-inset"
                                                :class="logStatusBadgeClass(log.status)"
                                            >
                                                {{ log.status_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center whitespace-nowrap">
                                            <span
                                                v-if="!log.user_exists"
                                                class="inline-flex items-center rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[10px] font-semibold text-slate-500 dark:text-slate-400"
                                            >
                                                Akun Dihapus
                                            </span>
                                            <span
                                                v-else-if="log.user_verified"
                                                class="inline-flex items-center rounded-full bg-teal-50 dark:bg-teal-950/60 px-2 py-0.5 text-[10px] font-bold text-teal-700 dark:text-teal-300 ring-1 ring-inset ring-teal-600/20"
                                            >
                                                Sudah Aktif
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center rounded-full bg-amber-50 dark:bg-amber-950/60 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300 ring-1 ring-inset ring-amber-600/20"
                                            >
                                                Belum Aktif
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 max-w-[240px] text-[11px] text-slate-600 dark:text-slate-300">
                                            <span v-if="log.error_message" class="text-rose-600 dark:text-rose-400">{{ log.error_message }}</span>
                                            <span v-else-if="log.http_status" class="font-mono text-slate-500 dark:text-slate-400">HTTP {{ log.http_status }}</span>
                                            <span v-else class="text-slate-400">&mdash;</span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <button
                                                v-if="log.can_resend"
                                                type="button"
                                                class="inline-flex items-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-2.5 py-1.5 text-[11px] font-bold text-white shadow-sm transition disabled:opacity-50"
                                                :disabled="resendingUserId === log.user_id"
                                                @click="resendActivation(log)"
                                            >
                                                {{ resendingUserId === log.user_id ? 'Mengirim...' : 'Kirim Ulang' }}
                                            </button>
                                            <span v-else class="text-[11px] text-slate-400">&mdash;</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div
                            v-if="activationLogs.links && activationLogs.links.length > 3"
                            class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2"
                        >
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                Menampilkan {{ activationLogs.from ?? 0 }}&ndash;{{ activationLogs.to ?? 0 }} dari {{ formatNumber(activationLogs.total ?? 0) }} riwayat
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <template v-for="(link, idx) in activationLogs.links" :key="idx">
                                    <Link
                                        v-if="link.url"
                                        :href="link.url"
                                        preserve-scroll
                                        preserve-state
                                        class="px-3 py-1.5 text-xs font-medium rounded-lg border transition"
                                        :class="link.active
                                            ? 'bg-[#1352B8] text-white border-[#1352B8]'
                                            : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                        v-html="link.label"
                                    />
                                    <span
                                        v-else
                                        class="px-3 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                        v-html="link.label"
                                    />
                                </template>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Modal Pratinjau Isi Pesan Notifikasi -->
        <div
            v-if="selectedNotifModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4"
            @click.self="selectedNotifModal = null"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-start justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                :class="notifTypeBadgeClass(selectedNotifModal.notification_type)"
                            >
                                {{ selectedNotifModal.type_label }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                :class="logStatusBadgeClass(selectedNotifModal.status)"
                            >
                                {{ selectedNotifModal.status_label }}
                            </span>
                        </div>
                        <h4 class="mt-2 text-sm font-bold text-[#082558] dark:text-white">
                            {{ selectedNotifModal.recipient_name || 'Penerima WhatsApp' }}
                        </h4>
                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                            {{ selectedNotifModal.phone }} &bull; {{ selectedNotifModal.sent_at || selectedNotifModal.created_at }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition"
                        aria-label="Tutup pratinjau pesan"
                        @click="selectedNotifModal = null"
                    >
                        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>
                <div class="p-5 max-h-[60vh] overflow-y-auto space-y-3">
                    <div class="rounded-xl border border-emerald-200/70 dark:border-emerald-900/60 bg-emerald-50/50 dark:bg-emerald-950/30 p-4 text-xs text-slate-800 dark:text-slate-100 whitespace-pre-wrap leading-relaxed font-sans">{{ selectedNotifModal.message }}</div>
                    <div v-if="selectedNotifModal.error_message" class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 p-3 text-xs text-rose-700 dark:text-rose-300">
                        <strong>Keterangan gagal:</strong> {{ selectedNotifModal.error_message }}
                    </div>
                </div>
                <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                    <span>Pengirim: <strong class="text-slate-700 dark:text-slate-200">{{ selectedNotifModal.triggered_by_name }}</strong> ({{ selectedNotifModal.source_label }})</span>
                    <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="selectedNotifModal = null">
                        Tutup
                    </SecondaryButton>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
