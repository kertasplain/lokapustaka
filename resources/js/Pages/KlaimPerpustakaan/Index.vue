<script setup>
import { ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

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

const activeClaim = ref(null);
const actionMode = ref(''); // 'approve' | 'reject'

const decisionForm = useForm({
    catatan_reviewer: '',
});

const changeStatus = (status) => {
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
            return 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300';
        case 'rejected':
            return 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300';
        default:
            return 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300';
    }
};

const tabs = [
    { value: 'pending', label: 'Menunggu' },
    { value: 'approved', label: 'Disetujui' },
    { value: 'rejected', label: 'Ditolak' },
    { value: 'semua', label: 'Semua' },
];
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
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 dark:bg-amber-950/60 ring-1 ring-inset ring-amber-600/20 px-3 py-1 text-xs font-semibold text-amber-700 dark:text-amber-300">
                    {{ pendingCount }} Menunggu Persetujuan
                </span>
            </div>
        </template>

        <div class="py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">
                <div v-if="$page.props.flash?.success" class="rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-4 text-sm text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.success }}
                </div>
                <div v-if="$page.props.flash?.error" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200">
                    {{ $page.props.flash.error }}
                </div>

                <!-- Status Tabs -->
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        class="rounded-full px-4 py-1.5 text-xs font-semibold transition border"
                        :class="statusFilter === tab.value
                            ? 'bg-[#1352B8] text-white border-[#1352B8]'
                            : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800'"
                        @click="changeStatus(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <!-- Table -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div v-if="!claims.data || claims.data.length === 0" class="px-6 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                        Tidak ada permohonan penghubungan akun pada filter ini.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Pemohon</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Perpustakaan Tujuan</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Keterangan</th>
                                    <th class="px-5 py-3 text-left text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Status</th>
                                    <th class="px-5 py-3 text-right text-xs font-bold text-slate-500 dark:text-slate-400 uppercase">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="claim in claims.data" :key="claim.id" class="align-top hover:bg-blue-50/30 dark:hover:bg-slate-800/40">
                                    <td class="px-5 py-3.5 text-xs">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ claim.user.name }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">{{ claim.user.email }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Diajukan: {{ claim.created_at }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <div class="font-mono text-[11px] font-semibold text-[#1352B8] dark:text-blue-400">{{ claim.perpustakaan.npp }}</div>
                                        <div class="font-bold text-slate-900 dark:text-white">{{ claim.perpustakaan.nama }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">
                                            {{ [claim.perpustakaan.desa, claim.perpustakaan.kecamatan].filter(Boolean).join(', ') || '-' }}
                                        </div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">Pemilik saat ini: {{ claim.perpustakaan.pemilik_saat_ini }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300 max-w-xs">
                                        <div>{{ claim.catatan_pemohon || '-' }}</div>
                                        <div v-if="claim.catatan_reviewer" class="mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                            <strong>Catatan Verifikator:</strong> {{ claim.catatan_reviewer }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusPillClass(claim.status)">
                                            {{ claim.status_label }}
                                        </span>
                                        <div v-if="claim.reviewer_nama" class="mt-1 text-[11px] text-slate-400">
                                            {{ claim.reviewer_nama }}<br>{{ claim.reviewed_at }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                        <div v-if="claim.status === 'pending'" class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-500 transition"
                                                @click="openModal(claim, 'approve')"
                                            >
                                                Setujui
                                            </button>
                                            <button
                                                type="button"
                                                class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-500 transition"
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
                </div>
            </div>
        </div>

        <!-- Decision Modal -->
        <div
            v-if="activeClaim"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            @click.self="closeModal"
        >
            <div class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl p-6 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-[#082558] dark:text-white">
                        {{ actionMode === 'approve' ? 'Setujui & Hubungkan Akun' : 'Tolak Permohonan' }}
                    </h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Akun <strong>{{ activeClaim.user.email }}</strong> &rarr; <strong>{{ activeClaim.perpustakaan.nama }}</strong>
                    </p>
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
                        class="mt-1 block w-full"
                        :placeholder="actionMode === 'approve' ? 'Contoh: Sesuai data pengelola unit.' : 'Jelaskan alasan penolakan permohonan...'"
                        :required="actionMode === 'reject'"
                    />
                    <InputError :message="decisionForm.errors.catatan_reviewer" class="mt-1" />
                </div>

                <div class="flex justify-end gap-2">
                    <SecondaryButton type="button" @click="closeModal">Batal</SecondaryButton>
                    <PrimaryButton
                        v-if="actionMode === 'approve'"
                        type="button"
                        :disabled="decisionForm.processing"
                        @click="submitDecision"
                    >
                        Setujui &amp; Hubungkan
                    </PrimaryButton>
                    <button
                        v-else
                        type="button"
                        :disabled="decisionForm.processing"
                        class="inline-flex items-center rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-500 disabled:opacity-50 transition"
                        @click="submitDecision"
                    >
                        Tolak Permohonan
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
