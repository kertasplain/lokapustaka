<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    googleAuth: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    google_auth_enabled: Boolean(props.googleAuth?.google_auth_enabled),
    google_auth_client_id: props.googleAuth?.google_auth_client_id ?? '',
    google_auth_client_secret: '',
    clear_client_secret: false,
    google_auth_redirect_uri: props.googleAuth?.google_auth_redirect_uri ?? '',
});

const copiedField = ref('');

const copyText = async (field, value) => {
    if (!value) {
        return;
    }

    try {
        await navigator.clipboard.writeText(value);
        copiedField.value = field;
        setTimeout(() => {
            if (copiedField.value === field) {
                copiedField.value = '';
            }
        }, 1800);
    } catch {
        // Abaikan jika browser membatasi clipboard API
    }
};

const submit = () => {
    form.put(route('superadmin.google-auth.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.google_auth_client_secret = '';
            form.clear_client_secret = false;
        },
    });
};
</script>

<template>
    <AppLayout title="Google Auth (OAuth)">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Google Auth (OAuth 2.0)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Atur status aktif dan kredensial login/pendaftaran akun Google bagi Mitra Perpustakaan langsung dari panel Superadmin.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="googleAuth.google_auth_enabled
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                    >
                        <span class="size-2 rounded-full" :class="googleAuth.google_auth_enabled ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ googleAuth.google_auth_enabled ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="googleAuth.is_configured
                            ? 'bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 ring-blue-600/20'
                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20'"
                    >
                        {{ googleAuth.is_configured ? 'Terkonfigurasi' : 'Belum Lengkap' }}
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

                <!-- STACK 1: Status & Kredensial Google OAuth 2.0 -->
                <form class="space-y-6" @submit.prevent="submit">
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    1. Status &amp; Kredensial Google OAuth 2.0
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Nilai yang diisi di sini akan mengesampingkan variabel <code>GOOGLE_*</code> pada file <code>.env</code> secara otomatis.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                Login &amp; Daftar Mitra
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            <label class="flex items-start gap-3 rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/50 dark:bg-blue-950/30 p-4 cursor-pointer">
                                <input
                                    id="google_auth_enabled"
                                    v-model="form.google_auth_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-[#082558] dark:text-blue-100">Aktifkan Masuk / Daftar dengan Akun Google</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Jika dinonaktifkan, tombol dan tab pendaftaran akun Google akan disembunyikan di halaman Masuk &amp; Daftar. Pengguna tetap dapat masuk/mendaftar manual dengan email dan kata sandi.
                                    </div>
                                </div>
                            </label>
                            <InputError :message="form.errors.google_auth_enabled" />

                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <InputLabel for="google_auth_client_id" value="Google Client ID" />
                                    <TextInput
                                        id="google_auth_client_id"
                                        v-model="form.google_auth_client_id"
                                        :uppercase="false"
                                        type="text"
                                        class="mt-1 block w-full font-mono text-xs"
                                        placeholder="1234567890-abcdefg.apps.googleusercontent.com"
                                        autocomplete="off"
                                    />
                                    <p v-if="googleAuth.has_env_client_id && !googleAuth.google_auth_client_id" class="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400">
                                        Saat ini menggunakan fallback <code>GOOGLE_CLIENT_ID</code> dari <code>.env</code>.
                                    </p>
                                    <p v-else class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Kosongkan jika ingin memakai <code>GOOGLE_CLIENT_ID</code> dari <code>.env</code>.
                                    </p>
                                    <InputError :message="form.errors.google_auth_client_id" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="google_auth_client_secret" value="Google Client Secret" />
                                    <TextInput
                                        id="google_auth_client_secret"
                                        v-model="form.google_auth_client_secret"
                                        :uppercase="false"
                                        type="password"
                                        class="mt-1 block w-full font-mono text-xs"
                                        :placeholder="googleAuth.has_db_client_secret ? '•••••••• (biarkan kosong jika tidak diubah)' : 'GOCSPX-...'"
                                        autocomplete="new-password"
                                    />
                                    <div v-if="googleAuth.has_db_client_secret" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="text-emerald-600 dark:text-emerald-400 font-medium">Client Secret tersimpan terenkripsi di database.</span>
                                        <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 cursor-pointer">
                                            <input v-model="form.clear_client_secret" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                            <span>Hapus dari database</span>
                                        </label>
                                    </div>
                                    <p v-else-if="googleAuth.has_env_client_secret" class="mt-1 text-[11px] text-emerald-600 dark:text-emerald-400">
                                        Saat ini menggunakan fallback <code>GOOGLE_CLIENT_SECRET</code> dari <code>.env</code>.
                                    </p>
                                    <InputError :message="form.errors.google_auth_client_secret" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="google_auth_redirect_uri" value="Redirect URI (Opsional)" />
                                    <TextInput
                                        id="google_auth_redirect_uri"
                                        v-model="form.google_auth_redirect_uri"
                                        :uppercase="false"
                                        type="url"
                                        class="mt-1 block w-full font-mono text-xs"
                                        :placeholder="googleAuth.default_redirect_uri"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Biarkan kosong untuk menggunakan otomatis: <code>{{ googleAuth.default_redirect_uri }}</code>
                                    </p>
                                    <InputError :message="form.errors.google_auth_redirect_uri" class="mt-1" />
                                </div>
                            </div>

                            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan Google Auth
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>

                <!-- STACK 2: Panduan Google Cloud Console -->
                <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            2. Panduan Google Cloud Console
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Salin kedua URL berikut ke pengaturan OAuth 2.0 Client ID (Web Application) di Google Cloud Console agar autentikasi tidak mengalami error <code>redirect_uri_mismatch</code>.
                        </p>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 p-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Authorized JavaScript Origin
                                </div>
                                <div class="mt-1 font-mono text-xs text-slate-900 dark:text-white break-all">
                                    {{ googleAuth.app_url }}
                                </div>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs shrink-0" @click="copyText('origin', googleAuth.app_url)">
                                {{ copiedField === 'origin' ? 'Tersalin!' : 'Salin' }}
                            </SecondaryButton>
                        </div>

                        <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 p-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Authorized Redirect URI
                                </div>
                                <div class="mt-1 font-mono text-xs text-slate-900 dark:text-white break-all">
                                    {{ googleAuth.effective_redirect_uri }}
                                </div>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs shrink-0" @click="copyText('redirect', googleAuth.effective_redirect_uri)">
                                {{ copiedField === 'redirect' ? 'Tersalin!' : 'Salin' }}
                            </SecondaryButton>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
