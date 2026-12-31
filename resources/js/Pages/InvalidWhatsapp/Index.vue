<script setup>
import { ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    members: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        default: () => ({
            pending: 0,
            not_on_whatsapp: 0,
            invalid_format: 0,
            resolved: 0,
            unnotified: 0,
            total: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            status: 'pending',
            failure_type: 'all',
            search: '',
        }),
    },
    scheduledNotifyTime: {
        type: String,
        default: '08:00',
    },
    gowaReady: {
        type: Boolean,
        default: false,
    },
    gowaEnabled: {
        type: Boolean,
        default: false,
    },
    adminBidangRecipientsCount: {
        type: Number,
        default: 0,
    },
});

const statusTab = ref(props.filters?.status ?? 'pending');
const failureTypeFilter = ref(props.filters?.failure_type ?? 'all');
const searchQuery = ref(props.filters?.search ?? '');
const sendingBulk = ref(false);
const sendingMemberId = ref(null);

const resolveModalOpen = ref(false);
const selectedMember = ref(null);
const resolveForm = useForm({
    notes: '',
});

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');

const applyFilters = () => {
    router.get(
        route('invalid-whatsapp.index'),
        {
            status: statusTab.value,
            failure_type: failureTypeFilter.value,
            search: searchQuery.value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};

const switchTab = (tab) => {
    statusTab.value = tab;
    applyFilters();
};

let searchTimer = null;
watch(searchQuery, () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }
    searchTimer = setTimeout(() => applyFilters(), 300);
});

watch(failureTypeFilter, () => {
    applyFilters();
});

const exportUrl = () => {
    const params = new URLSearchParams();
    params.set('status', statusTab.value);
    params.set('failure_type', failureTypeFilter.value);
    if (searchQuery.value.trim()) {
        params.set('search', searchQuery.value.trim());
    }
    return `${route('invalid-whatsapp.export')}?${params.toString()}`;
};

const sendBulkReminder = () => {
    if (!window.confirm(`Kirim pengingat WhatsApp berisi ${props.stats.pending} pemustaka yang perlu pembaruan nomor WA ke Admin Bidang sekarang?`)) {
        return;
    }

    router.post(route('invalid-whatsapp.notify-admin'), {}, {
        preserveScroll: true,
        onStart: () => {
            sendingBulk.value = true;
        },
        onFinish: () => {
            sendingBulk.value = false;
        },
    });
};

const sendSingleReminder = (member) => {
    router.post(route('invalid-whatsapp.notify', member.id), {}, {
        preserveScroll: true,
        onStart: () => {
            sendingMemberId.value = member.id;
        },
        onFinish: () => {
            sendingMemberId.value = null;
        },
    });
};

const openResolveModal = (member) => {
    selectedMember.value = member;
    resolveForm.notes = member.notes ?? '';
    resolveForm.clearErrors();
    resolveModalOpen.value = true;
};

const closeResolveModal = () => {
    resolveModalOpen.value = false;
    selectedMember.value = null;
    resolveForm.reset();
};

const submitResolve = () => {
    if (!selectedMember.value) {
        return;
    }

    resolveForm.patch(route('invalid-whatsapp.resolve', selectedMember.value.id), {
        preserveScroll: true,
        onSuccess: () => closeResolveModal(),
    });
};

const reopenMember = (member) => {
    if (!window.confirm(`Buka kembali pemustaka ${member.member_name} (${member.member_no}) ke daftar perlu diperbarui?`)) {
        return;
    }

    router.patch(route('invalid-whatsapp.reopen', member.id), {}, {
        preserveScroll: true,
    });
};

const tabClass = (tab) =>
    statusTab.value === tab
        ? 'bg-[#082558] text-white dark:bg-blue-600 shadow-sm'
        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800';
</script>

<template>
    <AppLayout title="Pembaruan Nomor WhatsApp Pemustaka">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Pembaruan Nomor WhatsApp Pemustaka
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Daftar pemustaka yang nomor HP-nya belum terdaftar di WhatsApp atau belum lengkap agar segera dihubungi untuk pembaruan data di INLISLite.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a
                        :href="exportUrl()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                    >
                        Export CSV
                    </a>
                    <PrimaryButton
                        type="button"
                        class="!text-xs !py-2 !px-3.5"
                        :disabled="sendingBulk || !gowaReady || adminBidangRecipientsCount === 0 || stats.pending === 0"
                        @click="sendBulkReminder"
                    >
                        {{ sendingBulk ? 'Mengirim...' : 'Kirim Pengingat ke Admin Bidang (WA)' }}
                    </PrimaryButton>
                </div>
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

                <div
                    v-if="!gowaReady || adminBidangRecipientsCount === 0"
                    class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-200"
                >
                    <strong v-if="!gowaReady">Server GOWA belum dikonfigurasi.</strong>
                    <strong v-else>Nomor WhatsApp / grup Admin Bidang belum diisi.</strong>
                    Pengingat WhatsApp otomatis dan manual tidak dapat dikirim hingga pengaturan di menu <strong>Notifikasi WhatsApp (GOWA)</strong> dilengkapi oleh Superadmin.
                </div>

                <!-- KPI Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                        <div class="text-xs font-semibold uppercase tracking-wide text-rose-600 dark:text-rose-400">Perlu Diperbarui</div>
                        <div class="mt-2 text-3xl font-extrabold text-rose-600 dark:text-rose-400">{{ formatNumber(stats.pending) }}</div>
                        <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Belum diingatkan: <strong>{{ formatNumber(stats.unnotified) }}</strong>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                        <div class="text-xs font-semibold uppercase tracking-wide text-amber-600 dark:text-amber-400">Belum Terdaftar WhatsApp</div>
                        <div class="mt-2 text-3xl font-extrabold text-amber-600 dark:text-amber-400">{{ formatNumber(stats.not_on_whatsapp) }}</div>
                        <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Ditolak GOWA (HTTP 400)
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                        <div class="text-xs font-semibold uppercase tracking-wide text-orange-600 dark:text-orange-400">Nomor Kosong / Salah Format</div>
                        <div class="mt-2 text-3xl font-extrabold text-orange-600 dark:text-orange-400">{{ formatNumber(stats.invalid_format) }}</div>
                        <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Perlu dilengkapi di INLISLite
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-5">
                        <div class="text-xs font-semibold uppercase tracking-wide text-emerald-600 dark:text-emerald-400">Sudah Diperbarui</div>
                        <div class="mt-2 text-3xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ formatNumber(stats.resolved) }}</div>
                        <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                            Total riwayat: <strong>{{ formatNumber(stats.total) }}</strong>
                        </div>
                    </div>
                </div>

                <!-- Auto-Reminder Info Banner -->
                <div class="rounded-2xl bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/70 p-4 text-xs text-[#082558] dark:text-blue-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <strong>Pengingat Otomatis Admin Bidang:</strong>
                        Sistem otomatis mengirim daftar pemustaka yang perlu pembaruan nomor WA ke Admin Bidang setiap hari pukul <strong>{{ scheduledNotifyTime }} WIB</strong> (setelah pengiriman pengingat H-1 pukul 07:30 WIB).
                        Penerima Admin Bidang terdaftar: <strong>{{ adminBidangRecipientsCount }} nomor/grup</strong>.
                    </div>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                        :class="gowaEnabled && gowaReady
                            ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                            : 'bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300'"
                    >
                        <span class="size-1.5 rounded-full" :class="gowaEnabled && gowaReady ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ gowaEnabled && gowaReady ? 'Notifikasi WA Aktif' : 'Notifikasi WA Nonaktif' }}
                    </span>
                </div>

                <!-- Main Table Card -->
                <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-slate-50/70 dark:bg-slate-800/40">
                        <div class="inline-flex items-center gap-1 rounded-xl bg-slate-200/60 dark:bg-slate-900 p-1 text-xs font-semibold">
                            <button type="button" class="rounded-lg px-3 py-1.5 transition" :class="tabClass('pending')" @click="switchTab('pending')">
                                Perlu Diperbarui ({{ formatNumber(stats.pending) }})
                            </button>
                            <button type="button" class="rounded-lg px-3 py-1.5 transition" :class="tabClass('resolved')" @click="switchTab('resolved')">
                                Sudah Diperbarui ({{ formatNumber(stats.resolved) }})
                            </button>
                            <button type="button" class="rounded-lg px-3 py-1.5 transition" :class="tabClass('all')" @click="switchTab('all')">
                                Semua ({{ formatNumber(stats.total) }})
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <select
                                v-model="failureTypeFilter"
                                class="rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8]"
                            >
                                <option value="all">Semua Kategori</option>
                                <option value="not_on_whatsapp">Belum Terdaftar WhatsApp</option>
                                <option value="invalid_format">Nomor Kosong / Salah Format</option>
                            </select>
                            <TextInput
                                v-model="searchQuery"
                                :uppercase="false"
                                type="text"
                                class="!text-xs w-64"
                                placeholder="Cari nama, no. anggota, atau no. HP..."
                            />
                        </div>
                    </div>

                    <div v-if="!members.data?.length" class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">
                        Tidak ada data pemustaka pada filter yang dipilih.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pemustaka</th>
                                    <th class="px-5 py-3 text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Nomor HP &amp; Kategori</th>
                                    <th class="px-5 py-3 text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Riwayat Gagal</th>
                                    <th class="px-5 py-3 text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Notifikasi Admin</th>
                                    <th class="px-5 py-3 text-left font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status &amp; Catatan</th>
                                    <th class="px-5 py-3 text-right font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="member in members.data" :key="member.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ member.member_name }}</div>
                                        <div class="font-mono text-[11px] text-[#1352B8] dark:text-blue-400">{{ member.member_no }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 align-top">
                                        <div class="font-mono font-semibold text-slate-800 dark:text-slate-200">{{ member.phone || '(Kosong)' }}</div>
                                        <span
                                            class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                            :class="member.failure_type === 'not_on_whatsapp'
                                                ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300'
                                                : 'bg-orange-100 dark:bg-orange-950/60 text-orange-800 dark:text-orange-300'"
                                        >
                                            {{ member.failure_type_label }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 align-top max-w-xs">
                                        <div class="font-semibold text-rose-700 dark:text-rose-400">{{ member.failure_count }}x gagal</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            Terakhir: {{ member.last_failed_at || '-' }} WIB
                                        </div>
                                        <div v-if="member.last_due_date" class="text-[11px] text-slate-500 dark:text-slate-400">
                                            Tempo: {{ member.last_due_date }}
                                        </div>
                                        <div v-if="member.last_books_summary" class="mt-0.5 text-[11px] text-slate-400 line-clamp-2" :title="member.last_books_summary">
                                            {{ member.last_books_summary }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 align-top whitespace-nowrap">
                                        <span
                                            v-if="member.admin_notified_at"
                                            class="inline-flex rounded-full bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300"
                                        >
                                            Sudah Diingatkan
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:text-slate-400"
                                        >
                                            Belum Diingatkan
                                        </span>
                                        <div v-if="member.admin_notified_at" class="mt-1 text-[10px] text-slate-400">
                                            {{ member.admin_notified_at }} WIB
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 align-top max-w-xs">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="member.status === 'resolved'
                                                ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                                        >
                                            {{ member.status === 'resolved' ? 'Sudah Diperbarui' : 'Perlu Diperbarui' }}
                                        </span>
                                        <div v-if="member.resolved_at" class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                            {{ member.resolved_at }} WIB
                                            <template v-if="member.resolved_by_name"> &middot; {{ member.resolved_by_name }}</template>
                                        </div>
                                        <div v-if="member.notes" class="mt-1 text-[11px] text-slate-600 dark:text-slate-300">
                                            {{ member.notes }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 align-top text-right whitespace-nowrap space-y-1.5">
                                        <div class="flex flex-col items-end gap-1.5">
                                            <button
                                                v-if="member.status === 'pending'"
                                                type="button"
                                                class="inline-flex items-center rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-700 transition"
                                                @click="openResolveModal(member)"
                                            >
                                                Tandai Sudah Diperbarui
                                            </button>
                                            <button
                                                v-else
                                                type="button"
                                                class="inline-flex items-center rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                                                @click="reopenMember(member)"
                                            >
                                                Buka Kembali
                                            </button>
                                            <button
                                                v-if="member.status === 'pending'"
                                                type="button"
                                                class="inline-flex items-center rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/50 px-2.5 py-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/50 disabled:opacity-50 transition"
                                                :disabled="sendingMemberId === member.id || !gowaReady || adminBidangRecipientsCount === 0"
                                                @click="sendSingleReminder(member)"
                                            >
                                                {{ sendingMemberId === member.id ? 'Mengirim...' : 'Kirim Pengingat WA' }}
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="members.links?.length > 3"
                        class="px-6 py-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs"
                    >
                        <div class="text-slate-500 dark:text-slate-400">
                            Menampilkan {{ members.from ?? 0 }}–{{ members.to ?? 0 }} dari {{ formatNumber(members.total) }} pemustaka
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, idx) in members.links" :key="idx">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-scroll
                                    class="rounded-lg px-2.5 py-1.5 font-semibold transition"
                                    :class="link.active
                                        ? 'bg-[#082558] text-white dark:bg-blue-600'
                                        : 'border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                    v-html="link.label"
                                />
                                <span
                                    v-else
                                    class="rounded-lg px-2.5 py-1.5 text-slate-400 dark:text-slate-600"
                                    v-html="link.label"
                                />
                            </template>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Resolve Modal -->
        <DialogModal :show="resolveModalOpen" @close="closeResolveModal">
            <template #title>
                Tandai Nomor Pemustaka Sudah Diperbarui
            </template>
            <template #content>
                <div v-if="selectedMember" class="space-y-4 text-sm">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 p-3 text-xs">
                        <div class="font-bold text-slate-900 dark:text-white">{{ selectedMember.member_name }}</div>
                        <div class="font-mono text-[#1352B8] dark:text-blue-400">{{ selectedMember.member_no }} &bull; {{ selectedMember.phone || '(Kosong)' }}</div>
                    </div>
                    <div>
                        <InputLabel for="resolve_notes" value="Catatan Tindak Lanjut (Opsional)" />
                        <TextareaInput
                            id="resolve_notes"
                            v-model="resolveForm.notes"
                            :uppercase="false"
                            rows="3"
                            class="mt-1 block w-full text-xs"
                            placeholder="Contoh: Pemustaka sudah dihubungi dan memperbarui nomor WA aktif di INLISLite."
                        />
                        <InputError :message="resolveForm.errors.notes" class="mt-1" />
                    </div>
                </div>
            </template>
            <template #footer>
                <SecondaryButton type="button" @click="closeResolveModal">Batal</SecondaryButton>
                <PrimaryButton class="ms-2" :disabled="resolveForm.processing" @click="submitResolve">
                    Simpan Status
                </PrimaryButton>
            </template>
        </DialogModal>
    </AppLayout>
</template>
