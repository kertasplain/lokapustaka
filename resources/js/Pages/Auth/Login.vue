<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import Checkbox from '@/Components/Checkbox.vue';
import HcaptchaWidget from '@/Components/HcaptchaWidget.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const page = usePage();
const showPassword = ref(false);
const hcaptchaRef = ref(null);

const hcaptchaEnabled = computed(() => Boolean(page.props.authFeatures?.hcaptcha_enabled && page.props.authFeatures?.hcaptcha_site_key));
const hcaptchaSiteKey = computed(() => String(page.props.authFeatures?.hcaptcha_site_key ?? ''));

const form = useForm({
    email: page.props.flash?.login_email ?? '',
    password: '',
    remember: false,
    'h-captcha-response': '',
    hp_confirm_code: '',
});

watch(
    () => page.props.flash?.login_email,
    (value) => {
        if (value) {
            form.email = value;
        }
    },
);

watch(
    () => form['h-captcha-response'],
    (value) => {
        if (value && form.errors['h-captcha-response']) {
            form.clearErrors('h-captcha-response');
        }
    },
);

const submit = () => {
    if (hcaptchaEnabled.value && !form['h-captcha-response']) {
        form.setError('h-captcha-response', 'Silakan selesaikan verifikasi hCaptcha terlebih dahulu.');
        return;
    }

    form.transform(data => ({
        ...data,
        remember: form.remember ? 'on' : '',
    })).post(route('login'), {
        onError: () => {
            if (hcaptchaEnabled.value) {
                hcaptchaRef.value?.reset();
                form['h-captcha-response'] = '';
            }
        },
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AuthenticationCard>
        <Head title="Masuk" />

        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <div class="mb-6 text-center">
            <h1 class="text-xl font-extrabold text-[#082558] dark:text-white tracking-tight">Masuk ke Portal</h1>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                <template v-if="$page.props.authFeatures?.google_enabled === true">
                    Masuk menggunakan email &amp; kata sandi terdaftar, atau masuk cepat dengan akun Google untuk Mitra Perpustakaan.
                </template>
                <template v-else>
                    Masuk menggunakan email &amp; kata sandi terdaftar.
                </template>
            </p>
        </div>

        <div v-if="status" class="mb-4 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-3 font-medium text-xs text-emerald-700 dark:text-emerald-300">
            {{ status }}
        </div>

        <div v-if="$page.props.flash?.success" class="mb-4 flex items-start gap-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 p-3 font-medium text-xs text-emerald-700 dark:text-emerald-300">
            <svg class="size-4 shrink-0 mt-0.5 text-emerald-600 dark:text-emerald-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
            </svg>
            <span>{{ $page.props.flash.success }}</span>
        </div>

        <div v-if="$page.props.flash?.error" class="mb-4 flex items-start gap-2 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 font-medium text-xs text-rose-700 dark:text-rose-300" role="alert">
            <svg class="size-4 shrink-0 mt-0.5 text-rose-600 dark:text-rose-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
            </svg>
            <span>{{ $page.props.flash.error }}</span>
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div class="hidden" aria-hidden="true">
                <label for="hp_confirm_code">Jangan isi kolom ini</label>
                <input
                    id="hp_confirm_code"
                    v-model="form.hp_confirm_code"
                    name="hp_confirm_code"
                    type="text"
                    tabindex="-1"
                    autocomplete="off"
                >
            </div>
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full"
                    placeholder="nama@domain.go.id"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <InputLabel for="password" value="Kata Sandi" />
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-xs font-medium text-[#1352B8] dark:text-blue-400 hover:underline"
                    >
                        Lupa kata sandi?
                    </Link>
                </div>
                <div class="relative mt-1">
                    <TextInput
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        :uppercase="false"
                        class="block w-full pr-10"
                        required
                        autocomplete="current-password"
                    />
                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 focus:outline-none"
                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        :title="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        @click="showPassword = !showPassword"
                    >
                        <svg v-if="showPassword" class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                        <svg v-else class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </button>
                </div>
                <InputError class="mt-1.5" :message="form.errors.password" />
            </div>

            <div class="flex items-center">
                <label class="flex items-center cursor-pointer">
                    <Checkbox v-model:checked="form.remember" name="remember" />
                    <span class="ms-2 text-xs text-slate-600 dark:text-slate-400">Ingat sesi saya</span>
                </label>
            </div>

            <div v-if="hcaptchaEnabled" class="pt-1">
                <HcaptchaWidget
                    ref="hcaptchaRef"
                    v-model="form['h-captcha-response']"
                    :site-key="hcaptchaSiteKey"
                />
                <InputError class="mt-1.5 text-center" :message="form.errors['h-captcha-response']" />
            </div>

            <PrimaryButton class="w-full py-3 text-sm normal-case tracking-normal font-semibold" :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                Masuk
            </PrimaryButton>
        </form>

        <div class="mt-6">
            <template v-if="$page.props.authFeatures?.google_enabled === true">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-slate-200 dark:border-slate-700" />
                    </div>
                    <div class="relative flex justify-center text-xs">
                        <span class="bg-white dark:bg-slate-900 px-3 text-slate-500 dark:text-slate-400">
                            Atau untuk Mitra Perpustakaan
                        </span>
                    </div>
                </div>

                <a
                    :href="route('auth.google.redirect')"
                    class="mt-4 w-full inline-flex items-center justify-center gap-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-100 shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" />
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" />
                    </svg>
                    <span>Masuk dengan Google</span>
                </a>
                <p class="mt-2.5 text-center text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                    Khusus Mitra Perpustakaan. Akun Superadmin, Admin Bidang Perpustakaan, dan Pustakawan masuk menggunakan email &amp; kata sandi.
                </p>
            </template>

            <p class="mt-5 text-center text-xs text-slate-500 dark:text-slate-400">
                Belum punya akun Mitra?
                <a :href="route('register')" class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline">
                    Daftar sekarang
                </a>
            </p>
        </div>
    </AuthenticationCard>
</template>
