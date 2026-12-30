<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    gowa: {
        type: Object,
        default: () => ({}),
    },
});

const placeholders = [
    { key: '{nama_pemohon}', desc: 'Nama lengkap pendaftar' },
    { key: '{email_pemohon}', desc: 'Email pemohon' },
    { key: '{nama_perpustakaan}', desc: 'Nama perpustakaan' },
    { key: '{npp}', desc: 'Nomor NPP perpustakaan' },
    { key: '{wilayah}', desc: 'Desa & Kecamatan' },
    { key: '{catatan}', desc: 'Keterangan/jabatan pemohon' },
    { key: '{link_persetujuan}', desc: 'Tautan panel persetujuan' },
];

const form = useForm({
    gowa_enabled: Boolean(props.gowa?.gowa_enabled),
    gowa_base_url: props.gowa?.gowa_base_url ?? '',
    gowa_username: props.gowa?.gowa_username ?? '',
    gowa_password: '',
    clear_password: false,
    gowa_device_id: props.gowa?.gowa_device_id ?? '',
    gowa_admin_bidang_phones: props.gowa?.gowa_admin_bidang_phones ?? '',
    gowa_message_template: props.gowa?.gowa_message_template ?? props.gowa?.default_template ?? '',
    gowa_timeout: props.gowa?.gowa_timeout ?? 10,
});

const testForm = useForm({
    test_phone: '',
    test_message: 'Uji coba notifikasi GOWA dari SITEMO NPP DISPUSPA Kabupaten Magelang berhasil.',
});

const copiedKey = ref('');
const editingServerUrl = ref(false);
const checkingStatus = ref(false);
const statusNotice = ref(null);

const liveAccount = reactive({
    connected: Boolean(props.gowa?.account_connected),
    name: props.gowa?.account_name ?? '',
    phone: props.gowa?.account_phone ?? '',
    checked_at: props.gowa?.account_checked_at ?? '',
});

watch(() => props.gowa, (val) => {
    liveAccount.connected = Boolean(val?.account_connected);
    liveAccount.name = val?.account_name ?? '';
    liveAccount.phone = val?.account_phone ?? '';
    liveAccount.checked_at = val?.account_checked_at ?? '';
});

const fetchAccountStatus = async (notify = true) => {
    checkingStatus.value = true;
    if (notify) {
        statusNotice.value = null;
    }

    try {
        const res = await fetch(route('superadmin.gowa.status'), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });
        const data = await res.json();

        liveAccount.connected = Boolean(data.connected);
        liveAccount.name = data.account_name ?? '';
        liveAccount.phone = data.phone ?? '';
        liveAccount.checked_at = data.checked_at ?? '';

        if (data.connected) {
            editingServerUrl.value = false;
        }

        if (notify) {
            statusNotice.value = {
                type: data.connected ? 'success' : 'error',
                message: data.message ?? '',
            };
        }
    } catch {
        if (notify) {
            statusNotice.value = { type: 'error', message: 'Gagal memeriksa status akun WhatsApp di server GOWA.' };
        }
    } finally {
        checkingStatus.value = false;
    }
};

const checkAccountStatus = () => fetchAccountStatus(true);

onMounted(() => {
    if (props.gowa?.gowa_base_url) {
        fetchAccountStatus(false);
    }
});

const insertPlaceholder = (key) => {
    const current = form.gowa_message_template || '';
    form.gowa_message_template = current ? `${current} ${key}` : key;
    copiedKey.value = key;
    setTimeout(() => {
        if (copiedKey.value === key) {
            copiedKey.value = '';
        }
    }, 1500);
};

const resetTemplate = () => {
    form.gowa_message_template = props.gowa?.default_template ?? '';
};

const submitSettings = () => {
    form.put(route('superadmin.gowa.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.gowa_password = '';
            form.clear_password = false;
            if (form.gowa_base_url) {
                fetchAccountStatus(true);
            }
        },
    });
};

const submitTest = () => {
    testForm.post(route('superadmin.gowa.test'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout title="Notifikasi WhatsApp (GOWA)">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Notifikasi WhatsApp (GOWA)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Kirim notifikasi otomatis kepada Admin Bidang Perpustakaan saat pendaftar baru mengajukan penghubungan akun ke perpustakaan.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="gowa.gowa_enabled
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                    >
                        <span class="size-2 rounded-full" :class="gowa.gowa_enabled ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ gowa.gowa_enabled ? 'Aktif' : 'Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="liveAccount.connected
                            ? 'bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 ring-teal-600/20'
                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20'"
                    >
                        <span class="size-2 rounded-full" :class="liveAccount.connected ? 'bg-teal-500' : 'bg-amber-500'" />
                        {{ liveAccount.connected ? 'WA Terhubung' : 'WA Belum Terhubung' }}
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
                    v-if="statusNotice"
                    class="rounded-xl border p-4 text-sm"
                    :class="statusNotice.type === 'success'
                        ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'
                        : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200'"
                >
                    {{ statusNotice.message }}
                </div>

                <form class="space-y-6" @submit.prevent="submitSettings">
                    <!-- STACK 1: Koneksi Server GOWA -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    1. Koneksi Server GOWA
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Endpoint REST API Go-WhatsApp-Web-MultiDevice (<code class="text-[11px]">POST /send/message</code>).
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                Single Device &middot; Basic Auth
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            <label class="flex items-start gap-3 rounded-xl border border-blue-200 dark:border-blue-800/70 bg-blue-50/50 dark:bg-blue-950/30 p-4 cursor-pointer">
                                <input
                                    id="gowa_enabled"
                                    v-model="form.gowa_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-[#082558] dark:text-blue-100">Aktifkan Notifikasi WhatsApp Otomatis (GOWA)</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Bila aktif, sistem akan mengirim pesan WhatsApp ke daftar Admin Bidang setiap kali ada permohonan penghubungan perpustakaan baru (registrasi manual, Google, maupun dari dashboard Mitra).
                                    </div>
                                </div>
                            </label>
                            <InputError :message="form.errors.gowa_enabled" />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <!-- Tampilan Nomor WhatsApp Terhubung (menggantikan Base URL) -->
                                    <div
                                        v-if="liveAccount.connected && !editingServerUrl"
                                        class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/70 dark:bg-emerald-950/30 p-4 space-y-3"
                                    >
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="space-y-1">
                                                <div class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 dark:bg-emerald-900/60 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:text-emerald-200">
                                                    <span class="size-1.5 rounded-full bg-emerald-500" />
                                                    Nomor WhatsApp Terhubung
                                                </div>
                                                <div class="font-mono text-base font-extrabold text-emerald-800 dark:text-emerald-300 pt-1">
                                                    {{ liveAccount.phone || '-' }}
                                                </div>
                                                <div v-if="liveAccount.name" class="text-xs text-slate-700 dark:text-slate-300">
                                                    Nama Akun: <span class="font-semibold text-slate-900 dark:text-white">{{ liveAccount.name }}</span>
                                                </div>
                                                <div v-if="liveAccount.checked_at" class="text-[11px] text-slate-500 dark:text-slate-400">
                                                    Terakhir dicek: {{ liveAccount.checked_at }}
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                <SecondaryButton
                                                    type="button"
                                                    class="!py-1.5 !px-3 !text-xs"
                                                    :disabled="checkingStatus"
                                                    @click="checkAccountStatus"
                                                >
                                                    {{ checkingStatus ? 'Memeriksa...' : 'Cek Status Akun' }}
                                                </SecondaryButton>
                                                <button
                                                    type="button"
                                                    class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline px-2 py-1"
                                                    @click="editingServerUrl = true"
                                                >
                                                    Ubah URL Server
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Input Base URL Server GOWA (saat belum terhubung atau mode ubah) -->
                                    <template v-else>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <InputLabel for="gowa_base_url" value="Base URL Server GOWA" />
                                            <div class="flex items-center gap-2">
                                                <SecondaryButton
                                                    v-if="gowa.gowa_base_url || form.gowa_base_url"
                                                    type="button"
                                                    class="!py-1 !px-2.5 !text-xs"
                                                    :disabled="checkingStatus"
                                                    @click="checkAccountStatus"
                                                >
                                                    {{ checkingStatus ? 'Memeriksa...' : 'Cek Status Akun' }}
                                                </SecondaryButton>
                                                <button
                                                    v-if="liveAccount.connected && editingServerUrl"
                                                    type="button"
                                                    class="text-xs font-semibold text-slate-600 dark:text-slate-300 hover:underline"
                                                    @click="editingServerUrl = false"
                                                >
                                                    Batal Ubah
                                                </button>
                                            </div>
                                        </div>
                                        <TextInput
                                            id="gowa_base_url"
                                            v-model="form.gowa_base_url"
                                            :uppercase="false"
                                            type="url"
                                            class="mt-1 block w-full"
                                            placeholder="http://localhost:3000 atau https://gowa.domain.go.id"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Tanpa garis miring di akhir dan tanpa <code>/send/message</code>. Setelah disimpan, sistem otomatis memeriksa dan menampilkan nomor WhatsApp yang terhubung.
                                        </p>
                                        <p v-if="liveAccount.checked_at && !liveAccount.connected" class="mt-1 text-[11px] text-amber-700 dark:text-amber-300">
                                            Pengecekan terakhir ({{ liveAccount.checked_at }}): belum ada nomor WhatsApp yang terhubung.
                                        </p>
                                        <InputError :message="form.errors.gowa_base_url" class="mt-1" />
                                    </template>
                                </div>

                                <div>
                                    <InputLabel for="gowa_username" value="Username Basic Auth (Opsional)" />
                                    <TextInput
                                        id="gowa_username"
                                        v-model="form.gowa_username"
                                        :uppercase="false"
                                        type="text"
                                        class="mt-1 block w-full"
                                        placeholder="admin"
                                        autocomplete="off"
                                    />
                                    <InputError :message="form.errors.gowa_username" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="gowa_password" value="Password Basic Auth (Opsional)" />
                                    <TextInput
                                        id="gowa_password"
                                        v-model="form.gowa_password"
                                        :uppercase="false"
                                        type="password"
                                        class="mt-1 block w-full"
                                        :placeholder="gowa.has_password ? '•••••••• (biarkan kosong jika tidak diubah)' : 'Masukkan password Basic Auth'"
                                        autocomplete="new-password"
                                    />
                                    <div v-if="gowa.has_password" class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="text-emerald-600 dark:text-emerald-400 font-medium">Password tersimpan terenkripsi.</span>
                                        <label class="inline-flex items-center gap-1.5 text-rose-600 dark:text-rose-400 cursor-pointer">
                                            <input v-model="form.clear_password" type="checkbox" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                            <span>Hapus password</span>
                                        </label>
                                    </div>
                                    <InputError :message="form.errors.gowa_password" class="mt-1" />
                                </div>

                                <div class="md:col-span-2">
                                    <InputLabel for="gowa_timeout" value="Timeout Koneksi (detik)" />
                                    <TextInput
                                        id="gowa_timeout"
                                        v-model="form.gowa_timeout"
                                        :uppercase="false"
                                        type="number"
                                        min="3"
                                        max="30"
                                        class="mt-1 block w-full"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        Nilai antara 3 sampai 30 detik (bawaan: 10 detik).
                                    </p>
                                    <InputError :message="form.errors.gowa_timeout" class="mt-1" />
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- STACK 2: Penerima Admin Bidang & Template Pesan -->
                    <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    2. Penerima Admin Bidang &amp; Template Pesan
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Tentukan nomor WhatsApp personal atau ID grup WhatsApp Admin Bidang Perpustakaan.
                                </p>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetTemplate">
                                Reset Template Default
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <div>
                                <InputLabel for="gowa_admin_bidang_phones" value="Nomor WhatsApp / ID Grup Admin Bidang" />
                                <TextareaInput
                                    id="gowa_admin_bidang_phones"
                                    v-model="form.gowa_admin_bidang_phones"
                                    :uppercase="false"
                                    rows="4"
                                    class="mt-1 block w-full font-mono text-xs"
                                    placeholder="081234567890&#10;6289876543210&#10;120363021234567890@g.us"
                                />
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    Pisahkan beberapa tujuan dengan baris baru atau koma. Format yang didukung: <code>08...</code>, <code>628...</code>, atau ID grup <code>...@g.us</code>.
                                </p>
                                <InputError :message="form.errors.gowa_admin_bidang_phones" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="gowa_message_template" value="Template Pesan Notifikasi" />
                                <TextareaInput
                                    id="gowa_message_template"
                                    v-model="form.gowa_message_template"
                                    :uppercase="false"
                                    rows="9"
                                    class="mt-1 block w-full font-mono text-xs leading-relaxed"
                                />
                                <InputError :message="form.errors.gowa_message_template" class="mt-1" />

                                <div class="mt-3">
                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                                        Variabel tersedia (klik untuk menyisipkan ke template):
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            v-for="item in placeholders"
                                            :key="item.key"
                                            type="button"
                                            :title="item.desc"
                                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 transition"
                                            @click="insertPlaceholder(item.key)"
                                        >
                                            <span>{{ item.key }}</span>
                                            <span v-if="copiedKey === item.key" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan GOWA
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>

                <!-- STACK 3: Uji Coba Kirim WhatsApp -->
                <section class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40">
                        <h3 class="text-base font-bold text-[#082558] dark:text-white">
                            3. Uji Coba Kirim WhatsApp
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Simpan pengaturan terlebih dahulu sebelum mengirim pesan uji coba menggunakan konfigurasi GOWA yang tersimpan.
                        </p>
                    </div>

                    <form class="p-6 space-y-4" @submit.prevent="submitTest">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <InputLabel for="test_phone" value="Nomor WhatsApp / ID Grup Tujuan (Opsional)" />
                                <TextInput
                                    id="test_phone"
                                    v-model="testForm.test_phone"
                                    :uppercase="false"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Kosongkan untuk pakai nomor Admin Bidang pertama"
                                />
                                <InputError :message="testForm.errors.test_phone" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="test_message" value="Pesan Uji Coba" />
                                <TextInput
                                    id="test_message"
                                    v-model="testForm.test_message"
                                    :uppercase="false"
                                    type="text"
                                    class="mt-1 block w-full"
                                />
                                <InputError :message="testForm.errors.test_message" class="mt-1" />
                            </div>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-slate-100 dark:border-slate-800">
                            <PrimaryButton type="submit" :disabled="testForm.processing">
                                Kirim Pesan Uji Coba
                            </PrimaryButton>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
