<script setup>
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    status: {
        type: String,
        default: null,
    },
    activationError: {
        type: String,
        default: null,
    },
    whatsappNumber: {
        type: String,
        default: '',
    },
    userEmail: {
        type: String,
        default: '',
    },
    userName: {
        type: String,
        default: '',
    },
});

const form = useForm({
    whatsapp_number: props.whatsappNumber || '',
});

watch(
    () => props.whatsappNumber,
    (value) => {
        if (value && !form.whatsapp_number) {
            form.whatsapp_number = value;
        }
    },
);

const submit = () => {
    form.post(route('mitra.activation.resend'));
};

const activationLinkSent = computed(() => props.status === 'activation-link-sent');
</script>

<template>
    <AuthenticationCard>
        <Head title="Aktivasi Akun via WhatsApp" />

        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <div class="text-center mb-5">
            <div class="mx-auto size-12 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shadow-sm">
                <svg class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2Zm5.82 14.12c-.24.68-1.41 1.3-1.95 1.38-.5.07-1.13.1-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.94-4.38-.14-.2-1.18-1.57-1.18-3 0-1.42.75-2.12 1.02-2.41.27-.29.59-.36.79-.36h.57c.18 0 .43-.07.67.51.24.59.84 2.04.91 2.19.07.14.12.31.02.5-.1.2-.15.31-.29.48-.14.17-.31.38-.44.51-.15.14-.3.3-.13.59.17.29.76 1.25 1.63 2.03 1.12 1 2.07 1.31 2.36 1.46.29.14.46.12.63-.07.17-.2.73-.85.92-1.14.2-.29.39-.24.66-.14.27.1 1.71.81 2 .95.29.14.49.22.56.34.07.12.07.7-.17 1.38Z" />
                </svg>
            </div>
            <h1 class="mt-3 text-xl font-extrabold text-[#082558] dark:text-white tracking-tight">
                Aktivasi Akun Mitra via WhatsApp
            </h1>
            <p v-if="userName || userEmail" class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                <strong v-if="userName" class="text-slate-700 dark:text-slate-200">{{ userName }}</strong>
                <span v-if="userName && userEmail"> &middot; </span>
                <span v-if="userEmail">{{ userEmail }}</span>
            </p>
        </div>

        <div
            v-if="activationLinkSent"
            class="mb-4 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 p-3.5 text-xs text-emerald-800 dark:text-emerald-200 leading-relaxed"
        >
            <strong>Tautan aktivasi terkirim!</strong> Silakan periksa pesan WhatsApp pada nomor
            <code class="font-bold">{{ whatsappNumber || form.whatsapp_number }}</code>, lalu klik tautan di dalamnya untuk mengaktifkan akun Anda. Tautan berlaku selama 24 jam.
        </div>

        <div
            v-else-if="activationError"
            class="mb-4 rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 p-3.5 text-xs text-rose-800 dark:text-rose-200 leading-relaxed"
            role="alert"
        >
            <strong>Pengiriman WhatsApp gagal:</strong> {{ activationError }}
            <div class="mt-1 text-[11px] opacity-90">
                Pastikan nomor WhatsApp aktif dan sudah terdaftar di WhatsApp, lalu kirim ulang tautan aktivasi di bawah ini.
            </div>
        </div>

        <div
            v-else
            class="mb-4 rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/70 dark:bg-blue-950/30 p-3.5 text-xs text-slate-700 dark:text-slate-300 leading-relaxed"
        >
            Akun Anda belum aktif. Klik tautan aktivasi yang dikirim melalui WhatsApp untuk membuka dashboard Mitra Perpustakaan. Anda juga dapat memperbarui nomor WhatsApp di bawah jika perlu mengirim ulang tautan.
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="whatsapp_number" value="Nomor WhatsApp Aktif *" />
                <TextInput
                    id="whatsapp_number"
                    v-model="form.whatsapp_number"
                    type="tel"
                    :uppercase="false"
                    class="mt-1 block w-full"
                    placeholder="Contoh: 081234567890"
                    required
                    autocomplete="tel"
                />
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                    Jika nomor salah ketik atau belum menerima pesan, perbaiki nomor di atas lalu kirim ulang.
                </p>
                <InputError class="mt-1" :message="form.errors.whatsapp_number" />
            </div>

            <PrimaryButton
                class="w-full py-3 text-sm normal-case tracking-normal font-semibold"
                :class="{ 'opacity-50': form.processing }"
                :disabled="form.processing"
            >
                Kirim Ulang Tautan Aktivasi via WhatsApp
            </PrimaryButton>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-800 space-y-2.5 text-center">
            <Link
                :href="route('dashboard')"
                class="inline-flex w-full items-center justify-center rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50/70 dark:bg-emerald-950/30 px-4 py-2 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition"
            >
                Saya Sudah Aktivasi &mdash; Lanjut ke Dashboard
            </Link>

            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="inline-flex items-center justify-center text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:underline transition"
            >
                Keluar dari Akun
            </Link>
        </div>
    </AuthenticationCard>
</template>
