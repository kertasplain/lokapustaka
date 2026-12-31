<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import DialogModal from '@/Components/DialogModal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    kecamatanCount: {
        type: Number,
        default: 21,
    },
    month: {
        type: String,
        required: true,
    },
    monthEvents: {
        type: Array,
        default: () => [],
    },
    upcomingEvents: {
        type: Array,
        default: () => [],
    },
    kategoriOptions: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    summary: {
        type: Object,
        default: () => ({}),
    },
});

const dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const monthNamesId = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

const search = ref(props.filters.search ?? '');
const kategoriFilter = ref(props.filters.kategori ?? '');
const selectedEvent = ref(null);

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
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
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

const kategoriCalendarPillClass = (kategori) => {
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

const navigateMonth = (delta) => {
    const { year, month } = currentMonthParts.value;
    const target = new Date(year, month - 1 + delta, 1);
    const nextMonth = `${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}`;
    router.get(route('kalender-event.index'), {
        month: nextMonth,
        search: search.value || undefined,
        kategori: kategoriFilter.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const applyFilters = () => {
    router.get(route('kalender-event.index'), {
        month: props.month,
        search: search.value || undefined,
        kategori: kategoriFilter.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <PublicLayout
        :title="$page.props.siteSettings?.public_event_title ?? 'Calendar of Event'"
        :can-login="canLogin"
        :can-register="canRegister"
        :kecamatan-count="kecamatanCount"
    >
        <!-- Hero -->
        <section class="bg-gradient-to-br from-[#061B40] via-[#0B3270] to-[#1352B8] text-white py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 ring-1 ring-white/20 px-3 py-1 text-xs font-semibold text-teal-200">
                        {{ $page.props.siteSettings?.public_event_badge ?? 'Agenda Literasi & Kegiatan' }}
                    </span>
                    <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold tracking-tight">
                        {{ $page.props.siteSettings?.public_event_title ?? 'Calendar of Event' }}
                    </h1>
                    <p class="mt-2 max-w-2xl text-sm sm:text-base text-blue-100">
                        {{ $page.props.siteSettings?.public_event_desc ?? 'Jadwal kegiatan, pelatihan, lomba, pameran, dan agenda literasi perpustakaan Kabupaten Magelang.' }}
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-3 shrink-0">
                    <div class="rounded-2xl bg-white/10 backdrop-blur ring-1 ring-white/15 px-4 py-3 text-center">
                        <div class="text-2xl font-extrabold">{{ summary.upcoming_count ?? 0 }}</div>
                        <div class="text-[11px] text-blue-100">Akan Datang</div>
                    </div>
                    <div class="rounded-2xl bg-white/10 backdrop-blur ring-1 ring-white/15 px-4 py-3 text-center">
                        <div class="text-2xl font-extrabold">{{ summary.month_count ?? 0 }}</div>
                        <div class="text-[11px] text-blue-100">Bulan Ini</div>
                    </div>
                    <div class="rounded-2xl bg-white/10 backdrop-blur ring-1 ring-white/15 px-4 py-3 text-center">
                        <div class="text-2xl font-extrabold">{{ summary.total_published ?? 0 }}</div>
                        <div class="text-[11px] text-blue-100">Total Agenda</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main Content -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
            <!-- Filter Bar -->
            <form
                class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 p-4 shadow-sm flex flex-col sm:flex-row gap-3 items-stretch sm:items-center"
                @submit.prevent="applyFilters"
            >
                <input
                    v-model="search"
                    type="text"
                    :placeholder="$page.props.siteSettings?.public_event_search_placeholder ?? 'Cari nama kegiatan, lokasi, atau penyelenggara...'"
                    class="flex-1 rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                >
                <select
                    v-model="kategoriFilter"
                    class="rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8]"
                    @change="applyFilters"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="opt in kategoriOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
                <button
                    type="submit"
                    class="rounded-xl bg-[#1352B8] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#0B3B8C] transition"
                >
                    Cari Agenda
                </button>
            </form>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Calendar Grid -->
                <div class="lg:col-span-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-4">
                        <h2 class="text-lg font-extrabold text-[#082558] dark:text-white">{{ currentMonthLabel }}</h2>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                @click="navigateMonth(-1)"
                            >
                                &larr; Sebelumnya
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition"
                                @click="navigateMonth(1)"
                            >
                                Berikutnya &rarr;
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <div class="min-w-[600px]">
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
                                    class="min-h-[96px] p-2"
                                    :class="cell.date ? 'bg-white dark:bg-slate-900' : 'bg-slate-50/60 dark:bg-slate-950/60'"
                                >
                                    <div v-if="cell.date" class="mb-1.5">
                                        <span
                                            class="inline-flex size-6 items-center justify-center rounded-full text-xs font-bold"
                                            :class="cell.isToday ? 'bg-[#1352B8] text-white' : 'text-slate-700 dark:text-slate-300'"
                                        >
                                            {{ cell.day }}
                                        </span>
                                    </div>
                                    <div class="space-y-1">
                                        <button
                                            v-for="ev in cell.events.slice(0, 3)"
                                            :key="ev.id"
                                            type="button"
                                            class="w-full text-left rounded-md px-1.5 py-0.5 text-[10px] font-semibold truncate transition"
                                            :class="kategoriCalendarPillClass(ev.kategori)"
                                            :title="ev.judul"
                                            @click="selectedEvent = ev"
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
                </div>

                <!-- Upcoming Events Sidebar -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800">
                        <h2 class="text-base font-extrabold text-[#082558] dark:text-white">{{ $page.props.siteSettings?.public_event_upcoming_title ?? 'Agenda Akan Datang' }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $page.props.siteSettings?.public_event_upcoming_desc ?? 'Klik agenda untuk melihat detail lengkap.' }}</p>
                    </div>

                    <div v-if="upcomingEvents.length === 0" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ $page.props.siteSettings?.public_event_empty_text ?? 'Belum ada agenda mendatang yang dijadwalkan.' }}
                    </div>

                    <div v-else class="divide-y divide-slate-200/70 dark:divide-slate-800 max-h-[620px] overflow-y-auto">
                        <button
                            v-for="ev in upcomingEvents"
                            :key="ev.id"
                            type="button"
                            class="w-full text-left px-5 py-4 hover:bg-blue-50/50 dark:hover:bg-slate-800/60 transition space-y-1.5"
                            @click="selectedEvent = ev"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                    :class="kategoriBadgeClass(ev.kategori)"
                                >
                                    {{ ev.kategori }}
                                </span>
                                <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                    {{ ev.status_waktu === 'berlangsung' ? 'Berlangsung' : 'Akan Datang' }}
                                </span>
                            </div>
                            <div class="font-bold text-sm text-slate-900 dark:text-white">{{ ev.judul }}</div>
                            <div class="text-xs text-slate-600 dark:text-slate-300">
                                {{ ev.tanggal_label }} &middot; {{ ev.waktu_label }}
                            </div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                {{ ev.lokasi }}
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Event Detail Modal -->
        <DialogModal :show="Boolean(selectedEvent)" max-width="lg" @close="selectedEvent = null">
            <template #title>
                <div class="space-y-1">
                    <span
                        v-if="selectedEvent"
                        class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                        :class="kategoriBadgeClass(selectedEvent.kategori)"
                    >
                        {{ selectedEvent.kategori }}
                    </span>
                    <div>{{ selectedEvent?.judul }}</div>
                </div>
            </template>

            <template #content>
                <div v-if="selectedEvent" class="space-y-3 text-sm text-slate-700 dark:text-slate-300">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 p-3.5">
                        <div>
                            <div class="text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">Tanggal</div>
                            <div class="font-semibold text-slate-900 dark:text-white">{{ selectedEvent.tanggal_label }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">Waktu</div>
                            <div class="font-semibold text-slate-900 dark:text-white">{{ selectedEvent.waktu_label }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <div class="text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">Lokasi</div>
                            <div class="font-semibold text-slate-900 dark:text-white">{{ selectedEvent.lokasi }}</div>
                        </div>
                        <div v-if="selectedEvent.penyelenggara" class="sm:col-span-2">
                            <div class="text-[11px] font-bold uppercase text-slate-500 dark:text-slate-400">Penyelenggara</div>
                            <div class="font-semibold text-slate-900 dark:text-white">{{ selectedEvent.penyelenggara }}</div>
                        </div>
                    </div>

                    <div v-if="selectedEvent.deskripsi" class="whitespace-pre-line leading-relaxed">
                        {{ selectedEvent.deskripsi }}
                    </div>
                </div>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="selectedEvent = null">
                    Tutup
                </SecondaryButton>
            </template>
        </DialogModal>
    </PublicLayout>
</template>
