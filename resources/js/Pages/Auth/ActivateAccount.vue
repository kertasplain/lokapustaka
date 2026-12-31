<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    state: {
        type: String,
        required: true, // 'ready' | 'already_verified' | 'expired' | 'invalid'
    },
    verifyUrl: {
        type: String,
        default: '',
    },
    userName: {
        type: String,
        default: '',
    },
    userEmail: {
        type: String,
        default: '',
    },
    whatsappNumber: {
        type: String,
        default: '',
    },
    isAuthenticated: {
        type: Boolean,
        default: false,
    },
    expiresAt: {
        type: String,
        default: '',
    },
    expiryMinutes: {
        type: Number,
        default: 10,
    },
});

const form = useForm({});
const remainingSeconds = ref(null);
let countdownTimer = null;

const updateRemaining = () => {
    if (!props.expiresAt) {
        remainingSeconds.value = null;
        return;
    }

    const targetMs = Date.parse(props.expiresAt);
    if (!Number.isFinite(targetMs)) {
        remainingSeconds.value = null;
        return;
    }

    const diff = Math.max(0, Math.floor((targetMs - Date.now()) / 1000));
    remainingSeconds.value = diff;

    if (diff === 0 && countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
    }
};

const formattedCountdown = computed(() => {
    if (remainingSeconds.value === null) {
        return '';
    }
    const mins = Math.floor(remainingSeconds.value / 60);
    const secs = remainingSeconds.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const effectiveState = computed(() => {
    if (props.state === 'ready' && remainingSeconds.value === 0) {
        return 'expired';
    }
    return props.state;
});

onMounted(() => {
    if (props.state === 'ready' && props.expiresAt) {
        updateRemaining();
        if (remainingSeconds.value > 0) {
            countdownTimer = setInterval(updateRemaining, 1000);
        }
    }
});

onBeforeUnmount(() => {
    if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
    }
});

const activate = () => {
    if (!props.verifyUrl || effectiveState.value !== 'ready') {
        return;
    }

    form.post(props.verifyUrl);
};
</script>

<template>
    <AuthenticationCard>
        <Head title="Aktivasi Akun Mitra" />

        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <!-- State: Siap Diaktivasi -->
        <div v-if="effectiveState === 'ready'" class="space-y-5">
            <div class="text-center">
                <div class="mx-auto size-12 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shadow-sm">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
                <h1 class="mt-3 text-xl font-extrabold text-[#082558] dark:text-white tracking-tight">
                    Konfirmasi Aktivasi Akun
                </h1>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Tekan tombol di bawah untuk mengaktifkan akun dan langsung masuk ke dashboard.
                </p>
            </div>

            <div
                v-if="formattedCountdown"
                class="rounded-xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/80 dark:bg-amber-950/30 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs text-amber-800 dark:text-amber-200"
            >
                <span>Batas waktu tautan setelah dibuka</span>
                <span class="font-mono font-extrabold tabular-nums text-sm text-amber-900 dark:text-amber-100">
                    {{ formattedCountdown }}
                </span>
            </div>

            <dl class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-4 space-y-2 text-xs">
                <div class="flex justify-between gap-3">
                    <dt class="text-slate-500 dark:text-slate-400 shrink-0">Nama</dt>
                    <dd class="font-bold text-slate-900 dark:text-white text-right break-words">{{ userName }}</dd>
                </div>
                <div class="flex justify-between gap-3 border-t border-slate-200/70 dark:border-slate-700/70 pt-2">
                    <dt class="text-slate-500 dark:text-slate-400 shrink-0">Email</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200 text-right break-all">{{ userEmail }}</dd>
                </div>
                <div v-if="whatsappNumber" class="flex justify-between gap-3 border-t border-slate-200/70 dark:border-slate-700/70 pt-2">
                    <dt class="text-slate-500 dark:text-slate-400 shrink-0">WhatsApp</dt>
                    <dd class="font-mono font-semibold text-emerald-700 dark:text-emerald-300 text-right">{{ whatsappNumber }}</dd>
                </div>
            </dl>

            <form @submit.prevent="activate">
                <PrimaryButton
                    class="w-full py-3 text-sm normal-case tracking-normal font-semibold"
                    :class="{ 'opacity-50': form.processing }"
                    :disabled="form.processing"
                >
                    Aktifkan Akun Sekarang
                </PrimaryButton>
            </form>
        </div>

        <!-- State: Sudah Aktif -->
        <div v-else-if="effectiveState === 'already_verified'" class="space-y-5 text-center">
            <div class="mx-auto size-12 rounded-2xl bg-blue-100 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-400 flex items-center justify-center shadow-sm">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-[#082558] dark:text-white tracking-tight">
                    Akun Sudah Aktif
                </h1>
                <p class="mt-1.5 text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Akun <strong class="text-slate-800 dark:text-slate-200">{{ userEmail }}</strong> sudah berhasil diaktivasi sebelumnya. Anda dapat langsung melanjutkan ke portal.
                </p>
            </div>
            <a
                v-if="isAuthenticated"
                :href="route('dashboard')"
                class="inline-flex w-full items-center justify-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-3 text-sm font-semibold text-white shadow-sm transition"
            >
                Buka Dashboard
            </a>
            <a
                v-else
                :href="route('login')"
                class="inline-flex w-full items-center justify-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-3 text-sm font-semibold text-white shadow-sm transition"
            >
                Masuk ke Portal
            </a>
        </div>

        <!-- State: Kedaluwarsa Setelah Dibuka (10 menit) -->
        <div v-else-if="effectiveState === 'expired'" class="space-y-5 text-center">
            <div class="mx-auto size-12 rounded-2xl bg-amber-100 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shadow-sm">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-[#082558] dark:text-white tracking-tight">
                    Tautan Aktivasi Kedaluwarsa
                </h1>
                <p class="mt-1.5 text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Tautan aktivasi ini telah melewati batas waktu <strong>{{ expiryMinutes }} menit</strong> sejak pertama kali dibuka. Silakan kirim ulang tautan aktivasi baru melalui WhatsApp.
                </p>
            </div>
            <a
                v-if="isAuthenticated"
                :href="route('verification.notice')"
                class="inline-flex w-full items-center justify-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-3 text-sm font-semibold text-white shadow-sm transition"
            >
                Minta Tautan Aktivasi Baru
            </a>
            <a
                v-else
                :href="route('login')"
                class="inline-flex w-full items-center justify-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-3 text-sm font-semibold text-white shadow-sm transition"
            >
                Masuk untuk Kirim Ulang
            </a>
        </div>

        <!-- State: Tautan Tidak Valid / Kedaluwarsa -->
        <div v-else class="space-y-5 text-center">
            <div class="mx-auto size-12 rounded-2xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shadow-sm">
                <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-[#082558] dark:text-white tracking-tight">
                    Tautan Aktivasi Tidak Valid
                </h1>
                <p class="mt-1.5 text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Tautan aktivasi ini tidak valid, sudah rusak, atau telah melewati batas waktu berlaku. Silakan masuk ke akun Anda untuk meminta tautan aktivasi baru melalui WhatsApp.
                </p>
            </div>
            <a
                v-if="isAuthenticated"
                :href="route('verification.notice')"
                class="inline-flex w-full items-center justify-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-3 text-sm font-semibold text-white shadow-sm transition"
            >
                Minta Tautan Aktivasi Baru
            </a>
            <a
                v-else
                :href="route('login')"
                class="inline-flex w-full items-center justify-center rounded-lg bg-[#1352B8] hover:bg-[#0B3B8C] px-4 py-3 text-sm font-semibold text-white shadow-sm transition"
            >
                Masuk untuk Kirim Ulang
            </a>
        </div>
    </AuthenticationCard>
</template>
