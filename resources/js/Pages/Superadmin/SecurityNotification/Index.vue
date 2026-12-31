<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    securityNotif: {
        type: Object,
        default: () => ({}),
    },
    gowaReady: {
        type: Boolean,
        default: false,
    },
    recipientsCount: {
        type: Number,
        default: 0,
    },
    logs: {
        type: Object,
        default: () => ({ data: [], links: [], from: null, to: null, total: 0 }),
    },
    logStats: {
        type: Object,
        default: () => ({ total: 0, sent: 0, failed: 0 }),
    },
    logFilters: {
        type: Object,
        default: () => ({ search: '', status: '', per_page: 6, tab: '' }),
    },
});

const hasLogFilters = Boolean(
    props.logFilters?.tab === 'riwayat'
    || props.logFilters?.search
    || props.logFilters?.status,
);

const activeTab = ref(hasLogFilters ? 'riwayat' : 'pengaturan');
const sendingTest = ref(false);
const selectedModal = ref(null);

const search = ref(props.logFilters?.search ?? '');
const statusFilter = ref(props.logFilters?.status ?? '');
const perPage = ref(Number(props.logFilters?.per_page ?? 6));

watch(() => props.logFilters, (val) => {
    search.value = val?.search ?? '';
    statusFilter.value = val?.status ?? '';
    perPage.value = Number(val?.per_page ?? 6);
    if (val?.tab === 'riwayat') {
        activeTab.value = 'riwayat';
    }
});

const form = useForm({
    security_notif_enabled: Boolean(props.securityNotif?.security_notif_enabled),
    security_notif_recipients: props.securityNotif?.security_notif_recipients ?? '',
    security_notif_login_enabled: Boolean(props.securityNotif?.security_notif_login_enabled),
    security_notif_login_scope: props.securityNotif?.security_notif_login_scope ?? 'all',
    security_notif_bot_enabled: Boolean(props.securityNotif?.security_notif_bot_enabled),
    security_notif_foreign_ip_enabled: Boolean(props.securityNotif?.security_notif_foreign_ip_enabled),
    security_notif_foreign_ip_mode: props.securityNotif?.security_notif_foreign_ip_mode ?? 'foreign_country',
    security_notif_allowed_countries: props.securityNotif?.security_notif_allowed_countries ?? 'ID',
    security_notif_trusted_ips: props.securityNotif?.security_notif_trusted_ips ?? '',
    security_notif_foreign_ip_scope: props.securityNotif?.security_notif_foreign_ip_scope ?? 'sensitive',
    security_notif_cooldown_minutes: Number(props.securityNotif?.security_notif_cooldown_minutes ?? 15),
});

const tabs = computed(() => [
    { id: 'pengaturan', label: 'Pengaturan & Tujuan' },
    { id: 'riwayat', label: 'Riwayat Notif Keamanan', count: Number(props.logStats?.total ?? 0) },
]);

const tabButtonClass = (id) =>
    activeTab.value === id
        ? 'bg-[#082558] text-white dark:bg-blue-600 shadow-sm'
        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white';

const submit = () => {
    form.put(route('superadmin.security-notifications.update'), {
        preserveScroll: true,
    });
};

const sendTest = () => {
    router.post(
        route('superadmin.security-notifications.test'),
        {},
        {
            preserveScroll: true,
            onStart: () => {
                sendingTest.value = true;
            },
            onFinish: () => {
                sendingTest.value = false;
            },
        },
    );
};

const applyFilters = () => {
    router.get(
        route('superadmin.security-notifications.edit'),
        {
            tab: 'riwayat',
            search: search.value || undefined,
            status: statusFilter.value || undefined,
            per_page: perPage.value !== 6 ? perPage.value : undefined,
        },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
};

const resetFilters = () => {
    search.value = '';
    statusFilter.value = '';
    perPage.value = 6;
    applyFilters();
};

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const statusBadgeClass = (status) =>
    status === 'sent'
        ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300'
        : 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';

const formatPaginationLabel = (label) => {
    const raw = String(label ?? '');
    if (raw.includes('Previous')) {
        return '‹ Sebelumnya';
    }
    if (raw.includes('Next')) {
        return 'Berikutnya ›';
    }
    return raw;
};

const ensureTabInUrl = (url) => {
    if (!url) {
        return '';
    }
    if (url.includes('tab=')) {
        return url;
    }
    return `${url}${url.includes('?') ? '&' : '?'}tab=riwayat`;
};
</script>

<template>
    <AppLayout title="Notifikasi Keamanan Superadmin">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Notifikasi Keamanan Superadmin
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Atur nomor WhatsApp / ID grup tujuan untuk peringatan login akun, percobaan login bot, dan akses dari IP luar.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="securityNotif.security_notif_enabled
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                    >
                        <span class="size-2 rounded-full" :class="securityNotif.security_notif_enabled ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ securityNotif.security_notif_enabled ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="gowaReady
                            ? 'bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 ring-teal-600/20'
                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20'"
                    >
                        {{ gowaReady ? 'GOWA Siap' : 'GOWA Belum Aktif' }}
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
                    v-if="!gowaReady"
                    class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-200"
                >
                    Layanan WhatsApp (GOWA) belum aktif atau Base URL belum diatur. Aktifkan terlebih dahulu di menu <strong>Notifikasi WhatsApp (GOWA)</strong> agar peringatan keamanan dapat terkirim.
                </div>

                <!-- Tab Bar -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-1.5">
                    <nav class="grid grid-cols-2 gap-1.5" aria-label="Tab Notifikasi Keamanan">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-semibold transition"
                            :class="tabButtonClass(tab.id)"
                            @click="activeTab = tab.id"
                        >
                            <svg v-if="tab.id === 'pengaturan'" class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                            </svg>
                            <svg v-else class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <span>{{ tab.label }}</span>
                            <span
                                v-if="tab.count > 0"
                                class="inline-flex items-center rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums"
                                :class="activeTab === tab.id ? 'bg-white/20 text-white' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200'"
                            >
                                {{ formatNumber(tab.count) }}
                            </span>
                        </button>
                    </nav>
                </div>

                <!-- TAB 1: Pengaturan & Tujuan -->
                <form v-show="activeTab === 'pengaturan'" class="space-y-6" @submit.prevent="submit">
                    <!-- Tujuan & Master Toggle -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    1. Status &amp; Nomor Tujuan Superadmin
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Masukkan satu atau beberapa nomor WhatsApp (contoh: <code>081234567890</code>) atau ID grup GOWA (contoh: <code>120363021234567890@g.us</code>), pisahkan dengan baris baru atau koma.
                                </p>
                            </div>
                            <SecondaryButton
                                type="button"
                                class="!py-1.5 !px-3 !text-xs"
                                :disabled="sendingTest || !gowaReady || recipientsCount === 0"
                                @click="sendTest"
                            >
                                {{ sendingTest ? 'Mengirim...' : 'Kirim Uji Coba' }}
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <label class="flex items-start gap-3 rounded-xl border border-red-200 dark:border-red-900/60 bg-red-50/50 dark:bg-red-950/20 p-4 cursor-pointer">
                                <input
                                    id="security_notif_enabled"
                                    v-model="form.security_notif_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-red-600 focus:ring-red-600"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-slate-900 dark:text-white">Aktifkan Notifikasi Keamanan Real-Time</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Kirim peringatan WhatsApp otomatis ke nomor tujuan di bawah saat terjadi kejadian keamanan yang diaktifkan.
                                    </div>
                                </div>
                            </label>

                            <div>
                                <InputLabel for="security_notif_recipients" value="Nomor WhatsApp / ID Grup Tujuan (Bisa Diedit)" />
                                <TextareaInput
                                    id="security_notif_recipients"
                                    v-model="form.security_notif_recipients"
                                    :uppercase="false"
                                    rows="4"
                                    class="mt-1 block w-full font-mono text-xs"
                                    placeholder="081234567890&#10;120363021234567890@g.us"
                                />
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    Penerima tersimpan saat ini: <strong class="text-slate-700 dark:text-slate-200">{{ recipientsCount }}</strong> tujuan. Jeda pengiriman antar nomor berbeda: <strong>5 detik</strong>.
                                </p>
                                <InputError :message="form.errors.security_notif_recipients" class="mt-1" />
                            </div>
                        </div>
                    </section>

                    <!-- Aturan Kejadian Keamanan -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                2. Jenis Peringatan Keamanan
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Pilih kejadian yang ingin dilaporkan ke Superadmin dan atur batas anti-spam agar WhatsApp tetap aman.
                            </p>
                        </div>

                        <div class="p-6 space-y-5">
                            <!-- A. Login Akun -->
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 p-4 space-y-3">
                                <label class="flex items-start gap-3 cursor-pointer">
                                    <input
                                        v-model="form.security_notif_login_enabled"
                                        type="checkbox"
                                        class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                    >
                                    <div class="text-xs">
                                        <div class="font-bold text-slate-900 dark:text-white">🔐 Notifikasi Login Akun</div>
                                        <div class="text-slate-500 dark:text-slate-400 mt-0.5">
                                            Melaporkan nama, email, peran, IP, lokasi/negara, perangkat, dan waktu WIB setiap kali ada akun yang berhasil login.
                                        </div>
                                    </div>
                                </label>
                                <div v-if="form.security_notif_login_enabled" class="ps-7 max-w-sm">
                                    <InputLabel for="security_notif_login_scope" value="Cakupan Akun" />
                                    <select
                                        id="security_notif_login_scope"
                                        v-model="form.security_notif_login_scope"
                                        class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                    >
                                        <option value="all">Semua Akun (Superadmin, Admin Bidang, Pustakawan, Mitra)</option>
                                        <option value="admin">Hanya Akun Pengelola (Superadmin &amp; Admin Bidang)</option>
                                    </select>
                                    <InputError :message="form.errors.security_notif_login_scope" class="mt-1" />
                                </div>
                            </div>

                            <!-- B. Percobaan Login Bot -->
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 p-4 space-y-2.5">
                                <label class="flex items-start gap-3 cursor-pointer">
                                    <input
                                        v-model="form.security_notif_bot_enabled"
                                        type="checkbox"
                                        class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                    >
                                    <div class="text-xs">
                                        <div class="font-bold text-slate-900 dark:text-white">🤖 Peringatan Percobaan Login Bot</div>
                                        <div class="text-slate-500 dark:text-slate-400 mt-0.5">
                                            Otomatis mendeteksi dan melaporkan percobaan login mencurigakan ke Superadmin:
                                        </div>
                                    </div>
                                </label>
                                <ul v-if="form.security_notif_bot_enabled" class="ps-11 grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[11px] text-slate-600 dark:text-slate-300 list-disc">
                                    <li>Gagal verifikasi <strong>hCaptcha</strong></li>
                                    <li>Terkena <strong>Rate Limit / Lockout</strong> brute force</li>
                                    <li>Mengisi <strong>field honeypot</strong> tersembunyi</li>
                                    <li><strong>User-Agent</strong> bot/crawler/otomasi (curl, python, dsb.)</li>
                                </ul>
                            </div>

                            <!-- C. Akses IP Luar -->
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 p-4 space-y-4">
                                <label class="flex items-start gap-3 cursor-pointer">
                                    <input
                                        v-model="form.security_notif_foreign_ip_enabled"
                                        type="checkbox"
                                        class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                    >
                                    <div class="text-xs">
                                        <div class="font-bold text-slate-900 dark:text-white">🌍 Peringatan Akses IP Luar</div>
                                        <div class="text-slate-500 dark:text-slate-400 mt-0.5">
                                            Melaporkan akses dari IP di luar negara yang diizinkan (otomatis membaca header <code>CF-Connecting-IP</code> &amp; <code>CF-IPCountry</code> Cloudflare Tunnel atau fallback GeoIP).
                                        </div>
                                    </div>
                                </label>

                                <div v-if="form.security_notif_foreign_ip_enabled" class="ps-7 space-y-4">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <InputLabel for="security_notif_foreign_ip_mode" value="Mode Deteksi IP Luar" />
                                            <select
                                                id="security_notif_foreign_ip_mode"
                                                v-model="form.security_notif_foreign_ip_mode"
                                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                            >
                                                <option value="foreign_country">Akses dari Luar Negara yang Diizinkan</option>
                                                <option value="non_whitelist">Semua IP Publik di Luar Whitelist</option>
                                            </select>
                                            <InputError :message="form.errors.security_notif_foreign_ip_mode" class="mt-1" />
                                        </div>

                                        <div>
                                            <InputLabel for="security_notif_foreign_ip_scope" value="Cakupan Halaman yang Dipantau" />
                                            <select
                                                id="security_notif_foreign_ip_scope"
                                                v-model="form.security_notif_foreign_ip_scope"
                                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                                            >
                                                <option value="sensitive">Halaman Sensitif (Login, Daftar, Dashboard &amp; Admin)</option>
                                                <option value="all">Seluruh Halaman Portal</option>
                                            </select>
                                            <InputError :message="form.errors.security_notif_foreign_ip_scope" class="mt-1" />
                                        </div>
                                    </div>

                                    <div v-if="form.security_notif_foreign_ip_mode === 'foreign_country'" class="max-w-sm">
                                        <InputLabel for="security_notif_allowed_countries" value="Kode Negara Diizinkan (ISO 2 huruf)" />
                                        <TextInput
                                            id="security_notif_allowed_countries"
                                            v-model="form.security_notif_allowed_countries"
                                            :uppercase="false"
                                            type="text"
                                            class="mt-1 block w-full font-mono text-xs"
                                            placeholder="ID"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Pisahkan dengan koma jika lebih dari satu (contoh: <code>ID, SG</code>).
                                        </p>
                                        <InputError :message="form.errors.security_notif_allowed_countries" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="security_notif_trusted_ips" value="Whitelist IP / CIDR Tepercaya (Opsional)" />
                                        <TextareaInput
                                            id="security_notif_trusted_ips"
                                            v-model="form.security_notif_trusted_ips"
                                            :uppercase="false"
                                            rows="3"
                                            class="mt-1 block w-full font-mono text-xs"
                                            placeholder="103.123.45.67&#10;10.0.0.0/8"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            IP lokal/privat dan IP pada daftar ini tidak akan memicu peringatan IP luar. Mendukung IPv4/IPv6 tunggal maupun CIDR.
                                        </p>
                                        <InputError :message="form.errors.security_notif_trusted_ips" class="mt-1" />
                                    </div>
                                </div>
                            </div>

                            <!-- Cooldown Anti-Spam -->
                            <div class="max-w-xs pt-2">
                                <InputLabel for="security_notif_cooldown_minutes" value="Jeda Anti-Spam per IP (Menit)" />
                                <TextInput
                                    id="security_notif_cooldown_minutes"
                                    v-model="form.security_notif_cooldown_minutes"
                                    :uppercase="false"
                                    type="number"
                                    min="1"
                                    max="1440"
                                    class="mt-1 block w-full text-xs"
                                />
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    Peringatan bot/IP luar berulang dari IP yang sama akan dijeda selama durasi ini agar WhatsApp aman.
                                </p>
                                <InputError :message="form.errors.security_notif_cooldown_minutes" class="mt-1" />
                            </div>

                            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Notifikasi Keamanan' }}
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>

                <!-- TAB 2: Riwayat Notif Keamanan -->
                <section
                    v-show="activeTab === 'riwayat'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Riwayat Notifikasi Keamanan
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Seluruh riwayat peringatan login, percobaan bot login, akses IP luar, dan uji coba keamanan.
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                <span class="rounded-full bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-200 px-2.5 py-1 tabular-nums">
                                    Total: {{ formatNumber(logStats.total) }}
                                </span>
                                <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-1 tabular-nums">
                                    Terkirim: {{ formatNumber(logStats.sent) }}
                                </span>
                                <span class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-1 tabular-nums">
                                    Gagal: {{ formatNumber(logStats.failed) }}
                                </span>
                            </div>
                        </div>

                        <form class="flex flex-col sm:flex-row gap-2" @submit.prevent="applyFilters">
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Cari kejadian, IP, email, atau tujuan..."
                                class="flex-1 rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:border-[#1352B8] focus:ring-[#1352B8] py-2 px-3"
                            >
                            <select
                                v-model="statusFilter"
                                class="rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 focus:border-[#1352B8] focus:ring-[#1352B8] py-2 sm:w-36"
                                @change="applyFilters"
                            >
                                <option value="">Semua Status</option>
                                <option value="sent">Terkirim</option>
                                <option value="failed">Gagal</option>
                            </select>
                            <div class="flex items-center gap-1.5">
                                <PrimaryButton type="submit" class="!py-2 !px-3.5 !text-xs">Cari</PrimaryButton>
                                <SecondaryButton v-if="search || statusFilter" type="button" class="!py-2 !px-3 !text-xs" @click="resetFilters">Reset</SecondaryButton>
                            </div>
                        </form>
                    </div>

                    <div v-if="!logs.data || logs.data.length === 0" class="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada riwayat notifikasi keamanan.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu &amp; Sumber</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Tujuan &amp; Keterangan</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Isi Pesan</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                                <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-4 py-3 whitespace-nowrap align-top">
                                        <div class="font-semibold text-slate-900 dark:text-white tabular-nums">{{ log.sent_at || log.created_at || '-' }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ log.source_label }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top max-w-[210px]">
                                        <div class="font-bold text-slate-900 dark:text-white truncate">{{ log.recipient_name || '-' }}</div>
                                        <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ log.phone || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 max-w-sm align-top">
                                        <div class="text-slate-700 dark:text-slate-300 line-clamp-2">{{ log.message_excerpt }}</div>
                                        <button
                                            type="button"
                                            class="mt-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                            @click="selectedModal = log"
                                        >
                                            Lihat pesan
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <span
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold ring-1 ring-inset"
                                            :class="statusBadgeClass(log.status)"
                                        >
                                            {{ log.status_label }}
                                        </span>
                                        <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 max-w-[180px] leading-snug">
                                            {{ log.error_message }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="logs.total > 0"
                        class="px-6 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs"
                    >
                        <div class="flex flex-wrap items-center gap-3 text-slate-500 dark:text-slate-400">
                            <span class="tabular-nums">
                                Menampilkan <strong class="text-slate-700 dark:text-slate-200">{{ logs.from ?? 0 }}&ndash;{{ logs.to ?? 0 }}</strong> dari <strong class="text-slate-700 dark:text-slate-200">{{ formatNumber(logs.total ?? 0) }}</strong> riwayat
                            </span>
                            <label class="inline-flex items-center gap-1.5">
                                <span>Per halaman:</span>
                                <select
                                    v-model.number="perPage"
                                    class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:border-[#1352B8] focus:ring-[#1352B8] py-1 ps-2 pe-7"
                                    @change="applyFilters"
                                >
                                    <option :value="6">6</option>
                                    <option :value="12">12</option>
                                    <option :value="24">24</option>
                                    <option :value="50">50</option>
                                </select>
                            </label>
                        </div>
                        <div v-if="logs.links && logs.links.length > 3" class="flex flex-wrap gap-1">
                            <template v-for="(link, idx) in logs.links" :key="`sec-pg-${idx}`">
                                <Link
                                    v-if="link.url"
                                    :href="ensureTabInUrl(link.url)"
                                    preserve-scroll
                                    preserve-state
                                    class="min-w-[30px] text-center px-2.5 py-1.5 text-xs font-semibold rounded-lg border transition tabular-nums"
                                    :class="link.active
                                        ? 'bg-[#082558] text-white border-[#082558] dark:bg-blue-600 dark:border-blue-600 shadow-sm'
                                        : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                    v-html="formatPaginationLabel(link.label)"
                                />
                                <span
                                    v-else
                                    class="px-2.5 py-1.5 text-xs rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                    v-html="formatPaginationLabel(link.label)"
                                />
                            </template>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Modal Pratinjau Isi Pesan -->
        <div
            v-if="selectedModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4"
            @click.self="selectedModal = null"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-start justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                            :class="statusBadgeClass(selectedModal.status)"
                        >
                            {{ selectedModal.status_label }}
                        </span>
                        <h4 class="mt-2 text-sm font-bold text-[#082558] dark:text-white">
                            {{ selectedModal.recipient_name || 'Notif Keamanan' }}
                        </h4>
                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                            {{ selectedModal.phone || '-' }} &bull; {{ selectedModal.sent_at || selectedModal.created_at }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition"
                        aria-label="Tutup pratinjau pesan"
                        @click="selectedModal = null"
                    >
                        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>
                <div class="p-5 max-h-[60vh] overflow-y-auto space-y-3">
                    <div class="rounded-xl border border-red-200/70 dark:border-red-900/60 bg-red-50/40 dark:bg-red-950/20 p-4 text-xs text-slate-800 dark:text-slate-100 whitespace-pre-wrap leading-relaxed font-sans">{{ selectedModal.message }}</div>
                    <div v-if="selectedModal.error_message" class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 p-3 text-xs text-rose-700 dark:text-rose-300">
                        <strong>Keterangan gagal:</strong> {{ selectedModal.error_message }}
                    </div>
                </div>
                <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                    <span>Sumber: <strong class="text-slate-700 dark:text-slate-200">{{ selectedModal.source_label }}</strong></span>
                    <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="selectedModal = null">Tutup</SecondaryButton>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
