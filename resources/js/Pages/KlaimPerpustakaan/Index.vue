<script setup>
import { computed, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextareaInput from '@/Components/TextareaInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { formatPaginationLabel } from '@/utils/pagination';

const props = defineProps({
    claims: {
        type: Object,
        required: true,
    },
    statusFilter: {
        type: String,
        default: 'pending',
    },
    routePrefix: {
        type: String,
        required: true,
    },
    panelTitle: {
        type: String,
        default: 'Persetujuan Akun Mitra',
    },
    pendingCount: {
        type: Number,
        default: 0,
    },
});

const searchQuery = ref('');
const activeClaim = ref(null);
const actionMode = ref(''); // 'approve' | 'reject'

const decisionForm = useForm({
    catatan_reviewer: '',
});

const filteredClaims = computed(() => {
    const rows = props.claims?.data ?? [];
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) {
        return rows;
    }

    return rows.filter((claim) => {
        const haystack = [
            claim.user?.name,
            claim.user?.email,
            claim.perpustakaan?.npp,
            claim.perpustakaan?.nama,
            claim.perpustakaan?.desa,
            claim.perpustakaan?.kecamatan,
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

        return haystack.includes(q);
    });
});

const changeStatus = (status) => {
    searchQuery.value = '';
    router.get(
        route(`${props.routePrefix}.index`),
        { status },
        { preserveState: true, replace: true },
    );
};

const openModal = (claim, mode) => {
    activeClaim.value = claim;
    actionMode.value = mode;
    decisionForm.catatan_reviewer = '';
    decisionForm.clearErrors();
};

const closeModal = () => {
    activeClaim.value = null;
    actionMode.value = '';
    decisionForm.reset();
    decisionForm.clearErrors();
};

const submitDecision = () => {
    if (!activeClaim.value) {
        return;
    }

    const routeName = actionMode.value === 'approve'
        ? `${props.routePrefix}.approve`
        : `${props.routePrefix}.reject`;

    decisionForm.post(route(routeName, activeClaim.value.id), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
    });
};

const statusPillClass = (status) => {
    switch (status) {
        case 'approved':
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30';
        case 'rejected':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-500/30';
        default:
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30';
    }
};

const avatarInitials = (name) => {
    const parts = String(name ?? '').trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'U';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[1][0]}`.toUpperCase();
};

const tabs = computed(() => [
    { value: 'pending', label: 'Menunggu', badge: props.pendingCount },
    { value: 'approved', label: 'Disetujui', badge: null },
    { value: 'rejected', label: 'Ditolak', badge: null },
    { value: 'semua', label: 'Semua', badge: null },
]);
</script>

<template>
    <AppLayout :title="panelTitle">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        {{ panelTitle }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Setujui atau tolak permohonan user baru yang ingin menghubungkan akunnya dengan data perpustakaan yang sudah ada.
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 dark:bg-amber-950/60 ring-1 ring-inset ring-amber-600/20 px-3.5 py-1.5 text-xs font-bold text-amber-700 dark:text-amber-300">
                    <span class="size-2 rounded-full bg-amber-500" />
                    {{ pendingCount }} Menunggu Persetujuan
                </span>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Messages -->
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200"
                >
                    {{ $page.props.flash.error }}
                </div>

                <!-- Segmented Status Tabs & Quick Search -->
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="inline-flex flex-wrap gap-1.5 rounded-2xl bg-slate-100/90 dark:bg-slate-800/80 p-1.5 border border-slate-200/70 dark:border-slate-700/70 self-start">
                        <button
                            v-for="tab in tabs"
                            :key="tab.value"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl px-3.5 py-1.5 text-xs font-bold transition"
                            :class="statusFilter === tab.value
                                ? 'bg-white dark:bg-slate-900 text-[#082558] dark:text-white shadow-sm'
                                : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            @click="changeStatus(tab.value)"
                        >
                            <span>{{ tab.label }}</span>
                            <span
                                v-if="tab.badge !== null && tab.badge > 0"
                                class="inline-flex items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none"
                                :class="statusFilter === tab.value
                                    ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300'
                                    : 'bg-slate-200/80 text-slate-700 dark:bg-slate-700 dark:text-slate-300'"
                            >
                                {{ tab.badge }}
                            </span>
                        </button>
                    </div>

                    <div class="w-full lg:w-80">
                        <TextInput
                            v-model="searchQuery"
                            type="text"
                            :uppercase="false"
                            placeholder="Cari pemohon, email, NPP, atau perpustakaan..."
                            class="block w-full rounded-xl"
                        />
                    </div>
                </div>

                <!-- Table Card -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div v-if="!claims.data || claims.data.length === 0" class="px-6 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Tidak ada permohonan penghubungan akun pada filter ini.</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Permohonan baru dari akun mitra akan tampil di tab Menunggu.</p>
                    </div>

                    <div v-else-if="filteredClaims.length === 0" class="px-6 py-12 text-center">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">Tidak ada hasil yang cocok dengan "{{ searchQuery }}".</p>
                        <button
                            type="button"
                            class="mt-2 text-xs font-bold text-[#1352B8] dark:text-blue-400 hover:underline"
                            @click="searchQuery = ''"
                        >
                            Hapus pencarian
                        </button>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200/80 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50/90 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pemohon</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Perpustakaan Tujuan</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Keterangan</th>
                                    <th class="px-4 py-3 text-left text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                                    <th class="px-5 py-3 text-right text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="claim in filteredClaims" :key="claim.id" class="align-top hover:bg-blue-50/30 dark:hover:bg-slate-800/40 transition">
                                    <td class="px-5 py-4 text-xs">
                                        <div class="flex items-start gap-3">
                                            <div class="size-9 rounded-full bg-gradient-to-br from-[#082558] to-[#1352B8] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                                {{ avatarInitials(claim.user?.name) }}
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-900 dark:text-white">{{ claim.user.name }}</div>
                                                <div class="text-slate-500 dark:text-slate-400">{{ claim.user.email }}</div>
                                                <div class="text-[11px] text-slate-400 mt-1">Diajukan: {{ claim.created_at }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-xs">
                                        <span class="inline-flex rounded-md bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 font-mono text-[11px] font-bold text-[#1352B8] dark:text-blue-300">
                                            {{ claim.perpustakaan.npp }}
                                        </span>
                                        <div class="mt-1 font-bold text-slate-900 dark:text-white">{{ claim.perpustakaan.nama }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">
                                            {{ [claim.perpustakaan.desa, claim.perpustakaan.kecamatan].filter(Boolean).join(', ') || '-' }}
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-1">
                                            Pemilik saat ini: <span class="font-medium text-slate-600 dark:text-slate-300">{{ claim.perpustakaan.pemilik_saat_ini }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-xs text-slate-600 dark:text-slate-300 max-w-xs space-y-2">
                                        <div class="rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 px-3 py-2">
                                            {{ claim.catatan_pemohon || '-' }}
                                        </div>
                                        <div
                                            v-if="claim.catatan_reviewer"
                                            class="rounded-lg bg-blue-50/60 dark:bg-blue-950/30 border border-blue-200/60 dark:border-blue-900/50 px-3 py-2 text-[11px] text-slate-600 dark:text-slate-300"
                                        >
                                            <span class="font-bold text-[#082558] dark:text-blue-300">Catatan Verifikator:</span> {{ claim.catatan_reviewer }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusPillClass(claim.status)">
                                            {{ claim.status_label }}
                                        </span>
                                        <div v-if="claim.reviewer_nama" class="mt-1.5 text-[11px] text-slate-400 leading-relaxed">
                                            <div class="font-medium text-slate-600 dark:text-slate-300">{{ claim.reviewer_nama }}</div>
                                            <div>{{ claim.reviewed_at }}</div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right">
                                        <div v-if="claim.status === 'pending'" class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 shadow-sm transition"
                                                @click="openModal(claim, 'approve')"
                                            >
                                                Setujui
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg border border-rose-300 dark:border-rose-800 bg-rose-50/70 dark:bg-rose-950/40 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 transition"
                                                @click="openModal(claim, 'reject')"
                                            >
                                                Tolak
                                            </button>
                                        </div>
                                        <span v-else class="text-xs text-slate-400 italic">Selesai</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="claims.links && claims.links.length > 3"
                        class="px-5 py-3.5 border-t border-slate-200/80 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs"
                    >
                        <div class="text-slate-500 dark:text-slate-400">
                            Menampilkan <span class="font-semibold text-slate-700 dark:text-slate-200">{{ claims.from ?? 0 }}&ndash;{{ claims.to ?? 0 }}</span> dari <span class="font-semibold text-slate-700 dark:text-slate-200">{{ claims.total ?? 0 }}</span> permohonan
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <template v-for="(link, index) in claims.links" :key="index">
                                <Link
                                    v-if="link.url"
                                    :href="link.url"
                                    preserve-scroll
                                    class="px-3 py-1.5 rounded-lg border font-semibold transition"
                                    :class="link.active
                                        ? 'bg-[#1352B8] text-white border-[#1352B8]'
                                        : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                                >
                                    {{ formatPaginationLabel(link.label) }}
                                </Link>
                                <span
                                    v-else
                                    class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400"
                                >
                                    {{ formatPaginationLabel(link.label) }}
                                </span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Decision Modal -->
        <DialogModal :show="Boolean(activeClaim)" max-width="md" @close="closeModal">
            <template #title>
                {{ actionMode === 'approve' ? 'Setujui & Hubungkan Akun' : 'Tolak Permohonan' }}
            </template>

            <template #content>
                <div v-if="activeClaim" class="space-y-4">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700 p-3.5 text-xs space-y-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akun Pemohon</div>
                            <div class="mt-0.5 font-bold text-slate-900 dark:text-white">{{ activeClaim.user.name }}</div>
                            <div class="text-slate-500 dark:text-slate-400">{{ activeClaim.user.email }}</div>
                        </div>
                        <div class="border-t border-slate-200/80 dark:border-slate-700 pt-2">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Perpustakaan Tujuan</div>
                            <div class="mt-0.5 font-bold text-[#082558] dark:text-blue-300">{{ activeClaim.perpustakaan.nama }}</div>
                            <div class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ activeClaim.perpustakaan.npp }}</div>
                        </div>
                    </div>

                    <div>
                        <InputLabel
                            for="catatan_reviewer"
                            :value="actionMode === 'approve' ? 'Catatan Persetujuan (Opsional)' : 'Alasan Penolakan *'"
                        />
                        <TextareaInput
                            id="catatan_reviewer"
                            v-model="decisionForm.catatan_reviewer"
                            rows="3"
                            class="mt-1 block w-full rounded-xl"
                            :placeholder="actionMode === 'approve' ? 'Contoh: Sesuai data pengelola unit.' : 'Jelaskan alasan penolakan permohonan...'"
                            :required="actionMode === 'reject'"
                        />
                        <InputError :message="decisionForm.errors.catatan_reviewer" class="mt-1" />
                    </div>
                </div>
            </template>

            <template #footer>
                <SecondaryButton type="button" @click="closeModal">Batal</SecondaryButton>
                <PrimaryButton
                    v-if="actionMode === 'approve'"
                    type="button"
                    class="ms-3"
                    :disabled="decisionForm.processing"
                    @click="submitDecision"
                >
                    Setujui &amp; Hubungkan
                </PrimaryButton>
                <button
                    v-else
                    type="button"
                    :disabled="decisionForm.processing"
                    class="ms-3 inline-flex items-center rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-rose-500 disabled:opacity-50 transition"
                    @click="submitDecision"
                >
                    Tolak Permohonan
                </button>
            </template>
        </DialogModal>
    </AppLayout>
</template>
