<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Checkbox from '@/Components/Checkbox.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { formatPaginationLabel } from '@/utils/pagination';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    month: {
        type: String,
        required: true,
    },
    monthEvents: {
        type: Array,
        default: () => [],
    },
    events: {
        type: Object,
        required: true,
    },
    kategoriOptions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    stats: {
        type: Object,
        default: () => ({}),
    },
    gowaReady: {
        type: Boolean,
        default: false,
    },
    adminBidangRecipientsCount: {
        type: Number,
        default: 0,
    },
});

const dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const monthNamesId = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const search = ref(props.filters.search ?? '');
const kategoriFilter = ref(props.filters.kategori ?? '');
const statusFilter = ref(props.filters.status ?? 'semua');

const hasInitialListFilter = Boolean(
    props.filters?.search ||
    props.filters?.kategori ||
    (props.filters?.status && props.filters.status !== 'semua'),
);
const activeTab = ref(hasInitialListFilter ? 'daftar' : 'kalender');

const showEventModal = ref(false);
const editingEvent = ref(null);
const deletingEvent = ref(null);
const notifyingUpcoming = ref(false);
const notifyingEventId = ref(null);

const form = useForm({
    judul: '',
    kategori: 'LITERASI',
    deskripsi: '',
    lokasi: '',
    penyelenggara: '',
    tanggal_mulai: '',
    tanggal_selesai: '',
    waktu_mulai: '',
    waktu_selesai: '',
    is_published: true,
    send_notification: true,
});

const currentMonthParts = computed(() => {
    const [yearStr, monthStr] = props.month.split('-');
    return {
        year: Number(yearStr) || new Date().getFullYear(),
        month: Number(monthStr) || (new Date().getMonth() + 1),
    };
});

const currentMonthLabel = computed(() => {
    const { year, month } = currentMonthParts.value;
    return `${monthNamesId[month - 1]} ${year}`;
});

const todayIso = computed(() => {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
});

const calendarCells = computed(() => {
    const { year, month } = currentMonthParts.value;
    const firstDay = new Date(year, month - 1, 1);
    const daysInMonth = new Date(year, month, 0).getDate();
    const startOffset = (firstDay.getDay() + 6) % 7;

    const cells = [];

    for (let i = 0; i < startOffset; i += 1) {
        cells.push({ date: null, day: null, events: [], isToday: false });
    }

    for (let day = 1; day <= daysInMonth; day += 1) {
        const dateStr = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const eventsOnDay = props.monthEvents.filter((ev) => {
            const start = ev.tanggal_mulai;
            const end = ev.tanggal_selesai || ev.tanggal_mulai;
            return dateStr >= start && dateStr <= end;
        });

        cells.push({
            date: dateStr,
            day,
            events: eventsOnDay,
            isToday: dateStr === todayIso.value,
        });
    }

    while (cells.length % 7 !== 0) {
        cells.push({ date: null, day: null, events: [], isToday: false });
    }

    return cells;
});

const kategoriBadgeClass = (kategori) => {
    switch (kategori) {
        case 'LITERASI':
            return 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-200 ring-blue-600/20';
        case 'PELATIHAN':
            return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200 ring-emerald-600/20';
        case 'LOMBA':
            return 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200 ring-amber-600/20';
        case 'KUNJUNGAN':
            return 'bg-violet-100 text-violet-800 dark:bg-violet-900/50 dark:text-violet-200 ring-violet-600/20';
        case 'PAMERAN':
            return 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200 ring-rose-600/20';
        case 'RAPAT':
            return 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/50 dark:text-cyan-200 ring-cyan-600/20';
        default:
            return 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200 ring-slate-500/20';
    }
};

const kategoriCalendarPillClass = (kategori, published) => {
    if (!published) {
        return 'bg-slate-200/80 text-slate-600 dark:bg-slate-700/80 dark:text-slate-300 border border-dashed border-slate-400 dark:border-slate-500';
    }
    switch (kategori) {
        case 'LITERASI':
            return 'bg-blue-600 text-white hover:bg-blue-700';
        case 'PELATIHAN':
            return 'bg-emerald-600 text-white hover:bg-emerald-700';
        case 'LOMBA':
            return 'bg-amber-500 text-white hover:bg-amber-600';
        case 'KUNJUNGAN':
            return 'bg-violet-600 text-white hover:bg-violet-700';
        case 'PAMERAN':
            return 'bg-rose-600 text-white hover:bg-rose-700';
        case 'RAPAT':
            return 'bg-cyan-600 text-white hover:bg-cyan-700';
        default:
            return 'bg-slate-600 text-white hover:bg-slate-700';
    }
};

const currentMonthIso = computed(() => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
});

const navigateMonth = (delta) => {
    const { year, month } = currentMonthParts.value;
    const target = new Date(year, month - 1 + delta, 1);
    const nextMonth = `${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}`;
    activeTab.value = 'kalender';
    router.get(route('events.index'), {
        month: nextMonth,
        search: search.value || undefined,
        kategori: kategoriFilter.value || undefined,
        status: statusFilter.value !== 'semua' ? statusFilter.value : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const goToCurrentMonth = () => {
    activeTab.value = 'kalender';
    router.get(route('events.index'), {
        month: currentMonthIso.value,
        search: search.value || undefined,
        kategori: kategoriFilter.value || undefined,
        status: statusFilter.value !== 'semua' ? statusFilter.value : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const applyFilters = () => {
    activeTab.value = 'daftar';
    router.get(route('events.index'), {
        month: props.month,
        search: search.value || undefined,
        kategori: kategoriFilter.value || undefined,
        status: statusFilter.value !== 'semua' ? statusFilter.value : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const resetFilters = () => {
    search.value = '';
    kategoriFilter.value = '';
    statusFilter.value = 'semua';
    applyFilters();
};

const openCreateModal = (prefillDate = null) => {
    editingEvent.value = null;
    form.reset();
    form.clearErrors();
    form.kategori = 'LITERASI';
    form.tanggal_mulai = prefillDate || todayIso.value;
    form.is_published = true;
    form.send_notification = true;
    showEventModal.value = true;
};

const openEditModal = (event) => {
    editingEvent.value = event;
    form.clearErrors();
    form.judul = event.judul ?? '';
    form.kategori = event.kategori ?? 'LITERASI';
    form.deskripsi = event.deskripsi ?? '';
    form.lokasi = event.lokasi ?? '';
    form.penyelenggara = event.penyelenggara ?? '';
    form.tanggal_mulai = event.tanggal_mulai ?? '';
    form.tanggal_selesai = event.tanggal_selesai ?? '';
    form.waktu_mulai = event.waktu_mulai ?? '';
    form.waktu_selesai = event.waktu_selesai ?? '';
    form.is_published = Boolean(event.is_published);
    form.send_notification = false;
    showEventModal.value = true;
};

const closeEventModal = () => {
    showEventModal.value = false;
    editingEvent.value = null;
    form.clearErrors();
};

const submitEvent = () => {
    if (editingEvent.value) {
        form.put(route('events.update', editingEvent.value.id), {
            preserveScroll: true,
            onSuccess: () => closeEventModal(),
        });
    } else {
        form.post(route('events.store'), {
            preserveScroll: true,
            onSuccess: () => closeEventModal(),
        });
    }
};

const confirmDelete = () => {
    if (!deletingEvent.value) return;
    router.delete(route('events.destroy', deletingEvent.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deletingEvent.value = null;
        },
    });
};

const sendSingleNotification = (event) => {
    notifyingEventId.value = event.id;
    router.post(route('events.notify', event.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            notifyingEventId.value = null;
        },
    });
};

const sendUpcomingDigest = () => {
    notifyingUpcoming.value = true;
    router.post(route('events.notify-upcoming'), { days: 1, force: false }, {
        preserveScroll: true,
        onFinish: () => {
            notifyingUpcoming.value = false;
        },
    });
};
</script>

<template>
    <AppLayout title="Calendar of Event">
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold text-[#082558] dark:text-white tracking-tight">
                        Calendar of Event
                    </h1>
                    <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                        Kelola jadwal kegiatan perpustakaan &amp; kirim notifikasi WhatsApp ke Admin Bidang.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('kalender-event.index')"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                        </svg>
                        <span>Lihat Kalender Publik</span>
                    </Link>
                    <button
                        type="button"
                        :disabled="notifyingUpcoming || !gowaReady"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/50 px-3.5 py-2 text-xs font-semibold text-emerald-800 dark:text-emerald-200 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 disabled:opacity-50 disabled:cursor-not-allowed transition"
                        @click="sendUpcomingDigest"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        <span>{{ notifyingUpcoming ? 'Mengirim...' : 'Kirim Pengingat Mendatang' }}</span>
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#1352B8] px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#0B3B8C] transition"
                        @click="openCreateModal()"
                    >
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>Tambah Event</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            <!-- Flash Messages -->
            <div
                v-if="$page.props.flash?.success"
                class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200"
            >
                {{ $page.props.flash.success }}
            </div>
            <div
                v-if="$page.props.flash?.error"
                class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 px-4 py-3 text-sm text-rose-800 dark:text-rose-200"
            >
                {{ $page.props.flash.error }}
            </div>

            <!-- GOWA Status Banner -->
            <div
                class="rounded-2xl border px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs"
                :class="gowaReady
                    ? 'border-emerald-200 dark:border-emerald-900 bg-emerald-50/80 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-200'
                    : 'border-amber-200 dark:border-amber-900 bg-amber-50/80 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200'"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="size-2 rounded-full shrink-0"
                        :class="gowaReady ? 'bg-emerald-500' : 'bg-amber-500'"
                    />
                    <span v-if="gowaReady">
                        Notifikasi WhatsApp otomatis ke Admin Bidang <strong>aktif</strong> ({{ adminBidangRecipientsCount }} nomor penerima). Pengingat otomatis berjalan setiap hari pukul <strong>07:30 WIB</strong> dengan jeda 5 detik antar penerima.
                    </span>
                    <span v-else>
                        Notifikasi WhatsApp GOWA belum aktif atau nomor Admin Bidang belum diatur. Event tetap bisa disimpan, tetapi pengiriman notifikasi otomatis belum berjalan.
                    </span>
                </div>
                <Link
                    v-if="$page.props.authRole?.is_superadmin"
                    :href="route('superadmin.gowa.edit')"
                    class="font-bold underline shrink-0 hover:opacity-80"
                >
                    Atur GOWA
                </Link>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Total Event</div>
                    <div class="mt-1 text-2xl font-extrabold text-[#082558] dark:text-white">{{ stats.total ?? 0 }}</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Akan Datang</div>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ stats.upcoming ?? 0 }}</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Bulan {{ currentMonthLabel }}</div>
                    <div class="mt-1 text-2xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ stats.month_count ?? 0 }}</div>
                </div>
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-4 shadow-sm">
                    <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">Draft</div>
                    <div class="mt-1 text-2xl font-extrabold text-amber-600 dark:text-amber-400">{{ stats.draft_count ?? 0 }}</div>
                </div>
            </div>

            <!-- Segmented View Tabs -->
            <div class="inline-flex flex-wrap gap-1.5 rounded-2xl bg-slate-100/90 dark:bg-slate-800/80 p-1.5 border border-slate-200/70 dark:border-slate-700/70">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition"
                    :class="activeTab === 'kalender'
                        ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm'
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                    @click="activeTab = 'kalender'"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                    </svg>
                    <span>Kalender Bulanan</span>
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition"
                    :class="activeTab === 'daftar'
                        ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm'
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                    @click="activeTab = 'daftar'"
                >
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                    </svg>
                    <span>Daftar Event</span>
                    <span class="inline-flex items-center justify-center rounded-full bg-slate-200/80 dark:bg-slate-700 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:text-slate-200">
                        {{ events.total ?? 0 }}
                    </span>
                </button>
            </div>

            <!-- Interactive Monthly Calendar -->
            <div v-if="activeTab === 'kalender'" class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-[#082558] dark:text-white">{{ currentMonthLabel }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Klik tanggal kosong untuk tambah cepat atau klik event untuk mengedit.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                            @click="navigateMonth(-1)"
                        >
                            &larr; Sebelumnya
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-3 py-1.5 text-xs font-bold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition"
                            @click="goToCurrentMonth"
                        >
                            Bulan Ini
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                            @click="navigateMonth(1)"
                        >
                            Berikutnya &rarr;
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <div class="min-w-[700px]">
                        <div class="grid grid-cols-7 bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200/80 dark:border-slate-800">
                            <div
                                v-for="day in dayNames"
                                :key="day"
                                class="py-2.5 text-center text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400"
                            >
                                {{ day }}
                            </div>
                        </div>
                        <div class="grid grid-cols-7 divide-x divide-y divide-slate-200/70 dark:divide-slate-800">
                            <div
                                v-for="(cell, index) in calendarCells"
                                :key="index"
                                class="min-h-[104px] p-2 transition"
                                :class="cell.date
                                    ? 'bg-white dark:bg-slate-900 hover:bg-blue-50/40 dark:hover:bg-slate-800/60 cursor-pointer'
                                    : 'bg-slate-50/60 dark:bg-slate-950/60'"
                                @click="cell.date && openCreateModal(cell.date)"
                            >
                                <div v-if="cell.date" class="flex items-center justify-between mb-1.5">
                                    <span
                                        class="inline-flex size-6 items-center justify-center rounded-full text-xs font-bold"
                                        :class="cell.isToday
                                            ? 'bg-[#1352B8] text-white'
                                            : 'text-slate-700 dark:text-slate-300'"
                                    >
                                        {{ cell.day }}
                                    </span>
                                    <span
                                        v-if="cell.events.length > 0"
                                        class="text-[10px] font-semibold text-slate-400"
                                    >
                                        {{ cell.events.length }}
                                    </span>
                                </div>
                                <div class="space-y-1">
                                    <button
                                        v-for="ev in cell.events.slice(0, 3)"
                                        :key="ev.id"
                                        type="button"
                                        class="w-full text-left rounded-md px-1.5 py-0.5 text-[10px] font-semibold truncate transition"
                                        :class="kategoriCalendarPillClass(ev.kategori, ev.is_published)"
                                        :title="`${ev.judul} (${ev.waktu_label})`"
                                        @click.stop="openEditModal(ev)"
                                    >
                                        {{ ev.waktu_mulai ? `${ev.waktu_mulai} ` : '' }}{{ ev.judul }}
                                    </button>
                                    <div
                                        v-if="cell.events.length > 3"
                                        class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 pl-1"
                                    >
                                        +{{ cell.events.length - 3 }} lainnya
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Category Legend -->
                <div class="px-5 py-3 border-t border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 me-1">Kategori:</span>
                    <span
                        v-for="opt in kategoriOptions"
                        :key="opt"
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 font-bold ring-1 ring-inset"
                        :class="kategoriBadgeClass(opt)"
                    >
                        {{ opt }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-semibold border border-dashed border-slate-400 text-slate-600 dark:border-slate-500 dark:text-slate-300">
                        DRAFT
                    </span>
                </div>
            </div>

            <!-- Event List & Filters -->
            <div v-else class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col lg:flex-row gap-3 lg:items-center lg:justify-between">
                    <h2 class="text-base font-bold text-[#082558] dark:text-white shrink-0">Daftar Semua Event</h2>
                    <form class="flex flex-wrap items-center gap-2" @submit.prevent="applyFilters">
                        <input
                            v-model="search"
                            type="text"
                            placeholder="Cari judul, lokasi, penyelenggara..."
                            class="w-full sm:w-56 rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                        >
                        <select
                            v-model="kategoriFilter"
                            class="rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                            @change="applyFilters"
                        >
                            <option value="">Semua Kategori</option>
                            <option v-for="opt in kategoriOptions" :key="opt" :value="opt">{{ opt }}</option>
                        </select>
                        <select
                            v-model="statusFilter"
                            class="rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                            @change="applyFilters"
                        >
                            <option value="semua">Semua Status</option>
                            <option value="akan_datang">Akan Datang</option>
                            <option value="selesai">Selesai</option>
                            <option value="draft">Draft</option>
                        </select>
                        <button
                            type="submit"
                            class="rounded-xl bg-[#1352B8] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#0B3B8C] transition"
                        >
                            Filter
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-slate-300 dark:border-slate-700 px-3 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                            @click="resetFilters"
                        >
                            Reset
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/70">
                            <tr class="text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                <th class="px-5 py-3">Kegiatan</th>
                                <th class="px-4 py-3">Jadwal</th>
                                <th class="px-4 py-3">Lokasi</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Notif WA Admin Bidang</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-slate-800">
                            <tr v-if="!events.data || events.data.length === 0">
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    Belum ada event yang sesuai filter. Klik <strong>Tambah Event</strong> untuk menjadwalkan kegiatan.
                                </td>
                            </tr>
                            <tr
                                v-for="ev in events.data"
                                :key="ev.id"
                                class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition"
                            >
                                <td class="px-5 py-3.5 align-top">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ ev.judul }}</div>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                            :class="kategoriBadgeClass(ev.kategori)"
                                        >
                                            {{ ev.kategori }}
                                        </span>
                                        <span v-if="ev.penyelenggara" class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ ev.penyelenggara }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">{{ ev.tanggal_label }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ ev.waktu_label }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top text-slate-700 dark:text-slate-300 max-w-[220px]">
                                    {{ ev.lokasi }}
                                </td>
                                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                    <div class="flex flex-col gap-1 items-start">
                                        <span
                                            v-if="!ev.is_published"
                                            class="inline-flex rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-[10px] font-bold text-slate-600 dark:text-slate-300"
                                        >
                                            DRAFT
                                        </span>
                                        <span
                                            v-else-if="ev.status_waktu === 'akan_datang'"
                                            class="inline-flex rounded-full bg-emerald-100 dark:bg-emerald-900/50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300"
                                        >
                                            AKAN DATANG
                                        </span>
                                        <span
                                            v-else-if="ev.status_waktu === 'berlangsung'"
                                            class="inline-flex rounded-full bg-blue-100 dark:bg-blue-900/50 px-2.5 py-0.5 text-[10px] font-bold text-blue-700 dark:text-blue-300"
                                        >
                                            BERLANGSUNG
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-0.5 text-[10px] font-bold text-slate-500 dark:text-slate-400"
                                        >
                                            SELESAI
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 align-top whitespace-nowrap text-xs">
                                    <div v-if="ev.notified_upcoming_at" class="text-emerald-700 dark:text-emerald-300 font-semibold">
                                        Pengingat: {{ ev.notified_upcoming_at }}
                                    </div>
                                    <div v-if="ev.notified_created_at" class="text-blue-700 dark:text-blue-300">
                                        Baru: {{ ev.notified_created_at }}
                                    </div>
                                    <div v-if="!ev.notified_created_at && !ev.notified_upcoming_at" class="text-slate-400">
                                        Belum dikirim
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 align-top whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            :disabled="notifyingEventId === ev.id || !gowaReady"
                                            class="rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 disabled:opacity-50 transition"
                                            title="Kirim Notifikasi WhatsApp ke Admin Bidang"
                                            @click="sendSingleNotification(ev)"
                                        >
                                            {{ notifyingEventId === ev.id ? '...' : 'Kirim WA' }}
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded-lg border border-slate-300 dark:border-slate-700 px-2.5 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                            @click="openEditModal(ev)"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="rounded-lg border border-rose-300 dark:border-rose-800 px-2.5 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition"
                                            @click="deletingEvent = ev"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="events.links && events.links.length > 3"
                    class="px-5 py-3 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs"
                >
                    <div class="text-slate-500 dark:text-slate-400">
                        Menampilkan {{ events.from ?? 0 }}&ndash;{{ events.to ?? 0 }} dari {{ events.total ?? 0 }} event
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, idx) in events.links" :key="idx">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-lg px-2.5 py-1 font-semibold transition"
                                :class="link.active
                                    ? 'bg-[#1352B8] text-white'
                                    : 'border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                            >
                                {{ formatPaginationLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                class="rounded-lg px-2.5 py-1 text-slate-400 border border-slate-200 dark:border-slate-800"
                            >
                                {{ formatPaginationLabel(link.label) }}
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create / Edit Modal -->
        <DialogModal :show="showEventModal" max-width="2xl" @close="closeEventModal">
            <template #title>
                {{ editingEvent ? 'Edit Calendar of Event' : 'Tambah Calendar of Event' }}
            </template>

            <template #content>
                <form id="calendar-event-form" class="space-y-4" @submit.prevent="submitEvent">
                    <div>
                        <InputLabel for="event-judul" value="Judul Kegiatan *" />
                        <TextInput
                            id="event-judul"
                            v-model="form.judul"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="CONTOH: WORKSHOP LITERASI DIGITAL"
                            required
                        />
                        <InputError :message="form.errors.judul" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="event-kategori" value="Kategori *" />
                            <select
                                id="event-kategori"
                                v-model="form.kategori"
                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
                            >
                                <option v-for="opt in kategoriOptions" :key="opt" :value="opt">{{ opt }}</option>
                            </select>
                            <InputError :message="form.errors.kategori" class="mt-1" />
                        </div>

                        <div>
                            <InputLabel for="event-penyelenggara" value="Penyelenggara" />
                            <TextInput
                                id="event-penyelenggara"
                                v-model="form.penyelenggara"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="DISPUSPA KAB. MAGELANG"
                            />
                            <InputError :message="form.errors.penyelenggara" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="event-lokasi" value="Lokasi Kegiatan *" />
                        <TextInput
                            id="event-lokasi"
                            v-model="form.lokasi"
                            type="text"
                            class="mt-1 block w-full"
                            placeholder="AULA DISPUSPA KABUPATEN MAGELANG"
                            required
                        />
                        <InputError :message="form.errors.lokasi" class="mt-1" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="event-tanggal-mulai" value="Tanggal Mulai *" />
                            <input
                                id="event-tanggal-mulai"
                                v-model="form.tanggal_mulai"
                                type="date"
                                required
                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
                            >
                            <InputError :message="form.errors.tanggal_mulai" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="event-tanggal-selesai" value="Tanggal Selesai (Opsional)" />
                            <input
                                id="event-tanggal-selesai"
                                v-model="form.tanggal_selesai"
                                type="date"
                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
                            >
                            <InputError :message="form.errors.tanggal_selesai" class="mt-1" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel for="event-waktu-mulai" value="Jam Mulai (WIB, Opsional)" />
                            <input
                                id="event-waktu-mulai"
                                v-model="form.waktu_mulai"
                                type="time"
                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
                            >
                            <InputError :message="form.errors.waktu_mulai" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel for="event-waktu-selesai" value="Jam Selesai (WIB, Opsional)" />
                            <input
                                id="event-waktu-selesai"
                                v-model="form.waktu_selesai"
                                type="time"
                                class="mt-1 block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
                            >
                            <InputError :message="form.errors.waktu_selesai" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <InputLabel for="event-deskripsi" value="Deskripsi / Keterangan" />
                        <TextareaInput
                            id="event-deskripsi"
                            v-model="form.deskripsi"
                            rows="3"
                            class="mt-1 block w-full"
                            placeholder="RINCIAN SINGKAT KEGIATAN, PESERTA, ATAU AGENDA..."
                        />
                        <InputError :message="form.errors.deskripsi" class="mt-1" />
                    </div>

                    <div class="pt-2 space-y-2 border-t border-slate-200 dark:border-slate-800">
                        <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer">
                            <Checkbox v-model:checked="form.is_published" />
                            <span>Publikasikan ke Calendar of Event publik</span>
                        </label>
                        <label
                            v-if="!editingEvent"
                            class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300 cursor-pointer"
                        >
                            <Checkbox v-model:checked="form.send_notification" />
                            <span>Kirim notifikasi WhatsApp ke Admin Bidang bila event akan datang</span>
                        </label>
                    </div>
                </form>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="closeEventModal">
                    Batal
                </SecondaryButton>
                <PrimaryButton
                    type="submit"
                    form="calendar-event-form"
                    class="ms-3"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    {{ editingEvent ? 'Simpan Perubahan' : 'Simpan Event' }}
                </PrimaryButton>
            </template>
        </DialogModal>

        <!-- Delete Confirmation Modal -->
        <ConfirmationModal :show="Boolean(deletingEvent)" @close="deletingEvent = null">
            <template #title>
                Hapus Event
            </template>
            <template #content>
                Apakah Anda yakin ingin menghapus event <strong>{{ deletingEvent?.judul }}</strong>? Tindakan ini tidak dapat dibatalkan.
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="deletingEvent = null">
                    Batal
                </SecondaryButton>
                <DangerButton type="button" class="ms-3" @click="confirmDelete">
                    Hapus
                </DangerButton>
            </template>
        </ConfirmationModal>
    </AppLayout>
</template>
