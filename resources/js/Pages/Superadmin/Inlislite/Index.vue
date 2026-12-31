<script setup>
import { computed, nextTick, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    inlislite: {
        type: Object,
        default: () => ({}),
    },
    schedulerStatus: {
        type: Object,
        default: () => ({ active: false, last_heartbeat_at: '' }),
    },
    gowaReady: {
        type: Boolean,
        default: false,
    },
    gowaPhone: {
        type: String,
        default: '',
    },
    adminBidangRecipientsCount: {
        type: Number,
        default: 0,
    },
    defaultDueDate: {
        type: String,
        default: '',
    },
    todayDate: {
        type: String,
        default: '',
    },
    targetPerpustakaan: {
        type: Object,
        default: null,
    },
    logs: {
        type: Array,
        default: () => [],
    },
    dailyReportLogs: {
        type: Array,
        default: () => [],
    },
});

const activeTab = ref('pengaturan');
const sirkulasiSubView = ref('loan'); // 'loan' | 'return'

const tabs = computed(() => [
    { id: 'pengaturan', label: 'Pengaturan & Koneksi' },
    { id: 'sinkronisasi', label: 'Sinkronisasi Data' },
    { id: 'reminder', label: 'Pratinjau & Reminder H-1' },
    { id: 'sirkulasi', label: 'Buku Terpinjam & Kembali' },
    { id: 'laporan', label: 'Laporan Harian' },
    { id: 'riwayat', label: 'Riwayat Pengiriman', badge: filteredLogs.value.length },
]);

const tabButtonClass = (id) =>
    activeTab.value === id
        ? 'bg-[#082558] text-white dark:bg-blue-600 shadow-sm'
        : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800';

const placeholders = [
    { key: '{nama_instansi}', desc: 'Nama instansi perpustakaan' },
    { key: '{salam_waktu}', desc: 'Sapaan otomatis WIB (Selamat pagi/siang/sore/malam)' },
    { key: '{nama_anggota}', desc: 'Nama lengkap peminjam' },
    { key: '{nomor_anggota}', desc: 'Nomor anggota INLISLite' },
    { key: '{sisa_hari}', desc: 'Keterangan waktu relatif (hari ini/besok/lusa/dll.)' },
    { key: '{hari_jatuh_tempo}', desc: 'Hari & tanggal lengkap (contoh: Jumat, 1 Januari 2027)' },
    { key: '{tanggal_jatuh_tempo}', desc: 'Tanggal jatuh tempo ringkas (dd/mm/yyyy)' },
    { key: '{tanggal_pinjam}', desc: 'Tanggal peminjaman buku (dd/mm/yyyy)' },
    { key: '{jumlah_buku}', desc: 'Jumlah buku jatuh tempo' },
    { key: '{daftar_buku}', desc: 'Daftar judul buku & barcode' },
    { key: '{alamat_perpustakaan}', desc: 'Alamat perpustakaan dari Pengaturan Website' },
    { key: '{telepon_perpustakaan}', desc: 'Nomor telepon perpustakaan' },
    { key: '{email_perpustakaan}', desc: 'Alamat email perpustakaan' },
    { key: '{website}', desc: 'Alamat URL website portal' },
];

const whatsappEmojis = [
    { char: '📚', label: 'Buku' },
    { char: '📖', label: 'Buku terbuka' },
    { char: '👋', label: 'Sapaan' },
    { char: '😊', label: 'Senyum ramah' },
    { char: '✨', label: 'Semangat' },
    { char: '🙌', label: 'Apresiasi' },
    { char: '🌟', label: 'Bintang' },
    { char: '📅', label: 'Kalender' },
    { char: '⏰', label: 'Pengingat' },
    { char: '🔔', label: 'Lonceng' },
    { char: '✅', label: 'Selesai' },
    { char: '📍', label: 'Lokasi' },
    { char: '📞', label: 'Telepon' },
    { char: '💡', label: 'Tips' },
    { char: '🎉', label: 'Ceria' },
    { char: '🙏', label: 'Terima kasih' },
];

const dailyReportPlaceholders = [
    { key: '{nama_instansi}', desc: 'Nama instansi' },
    { key: '{tanggal}', desc: 'Tanggal laporan (dd/mm/yyyy)' },
    { key: '{jam_laporan}', desc: 'Jam kirim laporan (WIB)' },
    { key: '{kunjungan_hari_ini}', desc: 'Total kunjungan anggota + non anggota + rombongan' },
    { key: '{kunjungan_anggota_hari_ini}', desc: 'Kunjungan anggota' },
    { key: '{kunjungan_non_anggota_hari_ini}', desc: 'Kunjungan non anggota' },
    { key: '{kunjungan_perorangan_hari_ini}', desc: 'Kunjungan perorangan (anggota + non anggota)' },
    { key: '{kunjungan_rombongan_hari_ini}', desc: 'Total orang rombongan' },
    { key: '{jumlah_rombongan_hari_ini}', desc: 'Jumlah grup rombongan' },
    { key: '{peminjaman_hari_ini}', desc: 'Jumlah buku dipinjam hari ini' },
    { key: '{peminjam_hari_ini}', desc: 'Jumlah peminjam unik hari ini' },
    { key: '{pendaftar_hari_ini}', desc: 'Anggota baru INLISLite hari ini' },
    { key: '{pendaftar_mitra_hari_ini}', desc: 'Pendaftar akun Mitra SITEMO hari ini' },
];

const circulationPlaceholders = [
    { key: '{nama_instansi}', desc: 'Nama instansi perpustakaan' },
    { key: '{salam_waktu}', desc: 'Sapaan otomatis WIB (Selamat pagi/siang/sore/malam)' },
    { key: '{nama_anggota}', desc: 'Nama lengkap anggota' },
    { key: '{nomor_anggota}', desc: 'Nomor anggota INLISLite' },
    { key: '{hari_transaksi}', desc: 'Hari & tanggal transaksi lengkap' },
    { key: '{tanggal_transaksi}', desc: 'Tanggal transaksi (dd/mm/yyyy)' },
    { key: '{tanggal_pinjam}', desc: 'Tanggal peminjaman buku' },
    { key: '{tanggal_jatuh_tempo}', desc: 'Tanggal jatuh tempo pengembalian' },
    { key: '{jumlah_buku}', desc: 'Jumlah buku dalam transaksi' },
    { key: '{daftar_buku}', desc: 'Daftar judul buku & barcode' },
    { key: '{alamat_perpustakaan}', desc: 'Alamat perpustakaan' },
    { key: '{telepon_perpustakaan}', desc: 'Nomor telepon perpustakaan' },
    { key: '{email_perpustakaan}', desc: 'Email perpustakaan' },
    { key: '{website}', desc: 'URL website portal' },
];

const syncIntervalOptions = computed(() => {
    const allowed = Array.isArray(props.inlislite?.allowed_sync_intervals) && props.inlislite.allowed_sync_intervals.length > 0
        ? props.inlislite.allowed_sync_intervals
        : [5, 10, 15, 30, 60];

    return allowed.map((mins) => ({
        value: Number(mins),
        label: Number(mins) === 60 ? 'Setiap 1 jam (menit :00)' : `Setiap ${mins} menit`,
    }));
});

const form = useForm({
    inlislite_enabled: Boolean(props.inlislite?.inlislite_enabled),
    inlislite_send_time: props.inlislite?.inlislite_send_time ?? '07:30',
    inlislite_days_before: props.inlislite?.inlislite_days_before ?? 1,
    inlislite_message_template: props.inlislite?.inlislite_message_template ?? props.inlislite?.default_template ?? '',
    inlislite_sync_enabled: Boolean(props.inlislite?.inlislite_sync_enabled),
    inlislite_sync_interval_minutes: Number(props.inlislite?.inlislite_sync_interval_minutes ?? 10),
    inlislite_target_perpustakaan_id: props.targetPerpustakaan?.id ?? props.inlislite?.inlislite_target_perpustakaan_id ?? '',
    inlislite_sync_months: props.inlislite?.inlislite_sync_months ?? 12,
    inlislite_loan_notif_enabled: Boolean(props.inlislite?.inlislite_loan_notif_enabled),
    inlislite_loan_notif_template: props.inlislite?.inlislite_loan_notif_template ?? props.inlislite?.default_loan_template ?? '',
    inlislite_return_notif_enabled: Boolean(props.inlislite?.inlislite_return_notif_enabled),
    inlislite_return_notif_template: props.inlislite?.inlislite_return_notif_template ?? props.inlislite?.default_return_template ?? '',
    inlislite_daily_report_enabled: Boolean(props.inlislite?.inlislite_daily_report_enabled ?? true),
    inlislite_daily_report_time: props.inlislite?.inlislite_daily_report_time ?? '15:30',
    inlislite_daily_report_template: props.inlislite?.inlislite_daily_report_template ?? props.inlislite?.default_daily_report_template ?? '',
});

const formatNumber = (val) => Number(val ?? 0).toLocaleString('id-ID');
const syncSummary = computed(() => props.inlislite?.last_sync_summary ?? null);
const syncingData = ref(false);
const sendingDailyReport = ref(false);
const copiedDailyKey = ref('');

const insertDailyPlaceholder = (key) => {
    const current = form.inlislite_daily_report_template || '';
    form.inlislite_daily_report_template = current ? `${current} ${key}` : key;
    copiedDailyKey.value = key;
    setTimeout(() => {
        if (copiedDailyKey.value === key) {
            copiedDailyKey.value = '';
        }
    }, 1500);
};

const resetDailyReportTemplate = () => {
    form.inlislite_daily_report_template = props.inlislite?.default_daily_report_template ?? '';
};

const sendDailyReportNow = () => {
    if (!window.confirm('Kirim laporan harian hari ini ke nomor WhatsApp / grup Admin Bidang sekarang?')) {
        return;
    }

    router.post(route('superadmin.inlislite.send-daily-report'), {}, {
        preserveScroll: true,
        onStart: () => {
            sendingDailyReport.value = true;
        },
        onFinish: () => {
            sendingDailyReport.value = false;
        },
    });
};

const runSyncData = () => {
    router.post(route('superadmin.inlislite.sync-data'), {}, {
        preserveScroll: true,
        onStart: () => {
            syncingData.value = true;
        },
        onFinish: () => {
            syncingData.value = false;
        },
    });
};

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const copiedKey = ref('');
const reminderTemplateEl = ref(null);
const testingConnection = ref(false);
const testResult = ref(null);

const previewDate = ref(props.defaultDueDate ?? '');
const loadingPreview = ref(false);
const previewData = ref(null);
const previewError = ref('');
const sendingReminder = ref(false);
const forceResend = ref(false);

const insertAtReminderCursor = async (snippet, confirmKey = null) => {
    const el = reminderTemplateEl.value;
    const current = form.inlislite_message_template || '';

    if (el && typeof el.selectionStart === 'number' && typeof el.selectionEnd === 'number') {
        const start = el.selectionStart;
        const end = el.selectionEnd;
        form.inlislite_message_template = current.slice(0, start) + snippet + current.slice(end);
        await nextTick();
        el.focus();
        const nextPos = start + snippet.length;
        el.setSelectionRange(nextPos, nextPos);
    } else {
        form.inlislite_message_template = current ? `${current}${snippet}` : snippet;
    }

    if (confirmKey) {
        copiedKey.value = confirmKey;
        setTimeout(() => {
            if (copiedKey.value === confirmKey) {
                copiedKey.value = '';
            }
        }, 1200);
    }
};

const insertPlaceholder = (key) => insertAtReminderCursor(key, key);
const insertEmoji = (emoji) => insertAtReminderCursor(emoji);

const escapeHtml = (str) =>
    String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

const previewMessageHtml = computed(() => {
    const sample = {
        '{nama_instansi}': 'DISPUSPA KABUPATEN MAGELANG',
        '{salam_waktu}': 'Selamat pagi',
        '{nama_anggota}': 'Budi Santoso',
        '{nomor_anggota}': '23041500012',
        '{sisa_hari}': 'besok',
        '{hari_jatuh_tempo}': 'Jumat, 1 Januari 2027',
        '{tanggal_jatuh_tempo}': '01/01/2027',
        '{tanggal_pinjam}': '25/12/2026',
        '{jumlah_buku}': '2',
        '{daftar_buku}': '1. Laskar Pelangi (Barcode: 0001234, Tgl Pinjam: 25/12/2026)\n2. Negeri 5 Menara (Barcode: 0005678, Tgl Pinjam: 25/12/2026)',
        '{alamat_perpustakaan}': 'Jl. Letnan Tukiyat No. 2, Kota Mungkid, Kab. Magelang',
        '{telepon_perpustakaan}': '(0293) 788240',
        '{email_perpustakaan}': 'dispuspa@magelangkab.go.id',
        '{website}': 'https://lokapustaka.dispuspa.my.id',
    };

    let text = form.inlislite_message_template || '';
    for (const [token, value] of Object.entries(sample)) {
        text = text.split(token).join(value);
    }

    let safe = escapeHtml(text);
    safe = safe.replace(/\*([^*\n]+)\*/g, '<strong class="font-bold text-slate-900 dark:text-white">$1</strong>');
    safe = safe.replace(/_([^_\n]+)_/g, '<em class="italic">$1</em>');
    return safe.replace(/\n/g, '<br>');
});

const previewSummary = computed(() => {
    const items = previewData.value?.items ?? [];
    return {
        ready: items.filter((i) => !i.already_sent && i.has_valid_phone).length,
        alreadySent: items.filter((i) => i.already_sent).length,
        invalidPhone: items.filter((i) => !i.has_valid_phone).length,
    };
});

const resetTemplate = () => {
    form.inlislite_message_template = props.inlislite?.default_template ?? '';
};

const renderWhatsappBubbleHtml = (rawTemplate, sample) => {
    let text = rawTemplate || '';
    for (const [token, value] of Object.entries(sample)) {
        text = text.split(token).join(value);
    }

    let safe = escapeHtml(text);
    safe = safe.replace(/\*([^*\n]+)\*/g, '<strong class="font-bold text-slate-900 dark:text-white">$1</strong>');
    safe = safe.replace(/_([^_\n]+)_/g, '<em class="italic">$1</em>');
    return safe.replace(/\n/g, '<br>');
};

const loanDate = ref(props.todayDate || props.defaultDueDate || '');
const loadingLoanPreview = ref(false);
const loanPreviewData = ref(null);
const loanPreviewError = ref('');
const sendingLoan = ref(false);
const forceLoanResend = ref(false);

const returnDate = ref(props.todayDate || props.defaultDueDate || '');
const loadingReturnPreview = ref(false);
const returnPreviewData = ref(null);
const returnPreviewError = ref('');
const sendingReturn = ref(false);
const forceReturnResend = ref(false);

const copiedCircKey = ref('');
const loanTemplateEl = ref(null);
const returnTemplateEl = ref(null);

const resetLoanTemplate = () => {
    form.inlislite_loan_notif_template = props.inlislite?.default_loan_template ?? '';
};

const resetReturnTemplate = () => {
    form.inlislite_return_notif_template = props.inlislite?.default_return_template ?? '';
};

const insertAtCirculationCursor = async (type, snippet, confirmKey = null) => {
    const field = type === 'return' ? 'inlislite_return_notif_template' : 'inlislite_loan_notif_template';
    const el = type === 'return' ? returnTemplateEl.value : loanTemplateEl.value;
    const current = form[field] || '';

    if (el && typeof el.selectionStart === 'number' && typeof el.selectionEnd === 'number') {
        const start = el.selectionStart;
        const end = el.selectionEnd;
        form[field] = current.slice(0, start) + snippet + current.slice(end);
        await nextTick();
        el.focus();
        const nextPos = start + snippet.length;
        el.setSelectionRange(nextPos, nextPos);
    } else {
        form[field] = current ? `${current}${snippet}` : snippet;
    }

    if (confirmKey) {
        copiedCircKey.value = `${type}:${confirmKey}`;
        setTimeout(() => {
            if (copiedCircKey.value === `${type}:${confirmKey}`) {
                copiedCircKey.value = '';
            }
        }, 1200);
    }
};

const loanPreviewHtml = computed(() => renderWhatsappBubbleHtml(form.inlislite_loan_notif_template, {
    '{nama_instansi}': 'DISPUSPA KABUPATEN MAGELANG',
    '{salam_waktu}': 'Selamat siang',
    '{nama_anggota}': 'Budi Santoso',
    '{nomor_anggota}': '23041500012',
    '{hari_transaksi}': 'Kamis, 31 Desember 2026',
    '{tanggal_transaksi}': '31/12/2026',
    '{tanggal_pinjam}': '31/12/2026',
    '{tanggal_jatuh_tempo}': '07/01/2027',
    '{jumlah_buku}': '2',
    '{daftar_buku}': '1. Laskar Pelangi (Barcode: 0001234, Jatuh Tempo: 07/01/2027)\n2. Negeri 5 Menara (Barcode: 0005678, Jatuh Tempo: 07/01/2027)',
    '{alamat_perpustakaan}': 'Jl. Letnan Tukiyat No. 2, Kota Mungkid, Kab. Magelang',
    '{telepon_perpustakaan}': '(0293) 788240',
    '{email_perpustakaan}': 'dispuspa@magelangkab.go.id',
    '{website}': 'https://lokapustaka.dispuspa.my.id',
}));

const returnPreviewHtml = computed(() => renderWhatsappBubbleHtml(form.inlislite_return_notif_template, {
    '{nama_instansi}': 'DISPUSPA KABUPATEN MAGELANG',
    '{salam_waktu}': 'Selamat sore',
    '{nama_anggota}': 'Budi Santoso',
    '{nomor_anggota}': '23041500012',
    '{hari_transaksi}': 'Kamis, 31 Desember 2026',
    '{tanggal_transaksi}': '31/12/2026',
    '{tanggal_pinjam}': '24/12/2026',
    '{tanggal_jatuh_tempo}': '-',
    '{jumlah_buku}': '2',
    '{daftar_buku}': '1. Laskar Pelangi (Barcode: 0001234, Tgl Pinjam: 24/12/2026)\n2. Negeri 5 Menara (Barcode: 0005678, Tgl Pinjam: 24/12/2026)',
    '{alamat_perpustakaan}': 'Jl. Letnan Tukiyat No. 2, Kota Mungkid, Kab. Magelang',
    '{telepon_perpustakaan}': '(0293) 788240',
    '{email_perpustakaan}': 'dispuspa@magelangkab.go.id',
    '{website}': 'https://lokapustaka.dispuspa.my.id',
}));

const buildPreviewSummary = (data) => {
    const items = data?.items ?? [];
    return {
        ready: items.filter((i) => !i.already_sent && i.has_valid_phone).length,
        alreadySent: items.filter((i) => i.already_sent).length,
        invalidPhone: items.filter((i) => !i.has_valid_phone).length,
    };
};

const loanPreviewSummary = computed(() => buildPreviewSummary(loanPreviewData.value));
const returnPreviewSummary = computed(() => buildPreviewSummary(returnPreviewData.value));

const loadCirculationPreview = async (type) => {
    const isReturn = type === 'return';
    const loadingRef = isReturn ? loadingReturnPreview : loadingLoanPreview;
    const errorRef = isReturn ? returnPreviewError : loanPreviewError;
    const dataRef = isReturn ? returnPreviewData : loanPreviewData;
    const dateRef = isReturn ? returnDate : loanDate;

    loadingRef.value = true;
    errorRef.value = '';
    dataRef.value = null;

    try {
        const res = await fetch(route('superadmin.inlislite.circulation.preview'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                type: isReturn ? 'return' : 'loan',
                date: dateRef.value || null,
            }),
        });
        const data = await res.json();
        if (!res.ok || data.ok === false) {
            errorRef.value = data.message ?? 'Gagal memuat data transaksi dari INLISLite.';
        } else {
            dataRef.value = data;
        }
    } catch {
        errorRef.value = 'Tidak dapat terhubung ke server untuk memuat pratinjau.';
    } finally {
        loadingRef.value = false;
    }
};

const sendCirculationNow = (type) => {
    const isReturn = type === 'return';
    const label = isReturn ? 'Buku Kembali' : 'Buku Terpinjam';
    const dateVal = isReturn ? returnDate.value : loanDate.value;
    const forceVal = isReturn ? forceReturnResend.value : forceLoanResend.value;
    const sendingRef = isReturn ? sendingReturn : sendingLoan;

    if (!window.confirm(`Kirim notifikasi WhatsApp ${label} tanggal ${dateVal || 'hari ini'} sekarang?`)) {
        return;
    }

    router.post(
        route('superadmin.inlislite.circulation.send'),
        {
            type: isReturn ? 'return' : 'loan',
            date: dateVal || null,
            force: forceVal,
        },
        {
            preserveScroll: true,
            onStart: () => {
                sendingRef.value = true;
            },
            onFinish: () => {
                sendingRef.value = false;
            },
        },
    );
};

const historyTypeFilter = ref('all'); // 'all' | 'due_reminder' | 'loan' | 'return' | 'daily_report'
const activeMessageModal = ref(null);

const allHistoryLogs = computed(() => {
    const combined = [
        ...(props.logs ?? []),
        ...(props.dailyReportLogs ?? []),
    ];
    return combined.sort((a, b) => Number(b.timestamp_sort ?? 0) - Number(a.timestamp_sort ?? 0));
});

const dueReminderLogs = computed(() =>
    (props.logs ?? [])
        .filter((log) => (log.notification_type || 'due_reminder') === 'due_reminder')
        .slice(0, 10),
);

const loanHistoryLogs = computed(() =>
    (props.logs ?? [])
        .filter((log) => log.notification_type === 'loan')
        .slice(0, 10),
);

const returnHistoryLogs = computed(() =>
    (props.logs ?? [])
        .filter((log) => log.notification_type === 'return')
        .slice(0, 10),
);

const dailyReportHistoryLogs = computed(() => (props.dailyReportLogs ?? []).slice(0, 10));

const logCountStats = (list) => ({
    sent: list.filter((l) => l.status === 'sent').length,
    failed: list.filter((l) => l.status !== 'sent').length,
});

const openHistoryTab = (type) => {
    historyTypeFilter.value = type;
    activeTab.value = 'riwayat';
};

const filteredLogs = computed(() => {
    const all = allHistoryLogs.value;
    if (historyTypeFilter.value === 'all') {
        return all;
    }
    return all.filter((log) => (log.notification_type || 'due_reminder') === historyTypeFilter.value);
});

const historyTypeBadgeClass = (type) => {
    switch (type) {
        case 'loan':
            return 'bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 ring-blue-600/20';
        case 'return':
            return 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20';
        case 'daily_report':
            return 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 ring-indigo-600/20';
        default:
            return 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20';
    }
};

const submitSettings = () => {
    form.put(route('superadmin.inlislite.update'), {
        preserveScroll: true,
        onError: (errors) => {
            const keys = Object.keys(errors);
            if (keys.length === 0) {
                return;
            }
            if (keys.some((k) => k.startsWith('inlislite_daily_report_'))) {
                activeTab.value = 'laporan';
            } else if (keys.some((k) => k.startsWith('inlislite_loan_'))) {
                activeTab.value = 'sirkulasi';
                sirkulasiSubView.value = 'loan';
            } else if (keys.some((k) => k.startsWith('inlislite_return_'))) {
                activeTab.value = 'sirkulasi';
                sirkulasiSubView.value = 'return';
            } else if (keys.includes('inlislite_message_template')) {
                activeTab.value = 'reminder';
            } else {
                activeTab.value = 'pengaturan';
            }
        },
    });
};

const runTestConnection = async () => {
    testingConnection.value = true;
    testResult.value = null;

    try {
        const res = await fetch(route('superadmin.inlislite.test-connection'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });
        testResult.value = await res.json();
    } catch {
        testResult.value = {
            ok: false,
            message: 'Gagal memanggil endpoint uji koneksi INLISLite.',
        };
    } finally {
        testingConnection.value = false;
    }
};

const loadPreview = async () => {
    loadingPreview.value = true;
    previewError.value = '';
    previewData.value = null;

    try {
        const res = await fetch(route('superadmin.inlislite.preview'), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ due_date: previewDate.value || null }),
        });
        const data = await res.json();
        if (!res.ok || data.ok === false) {
            previewError.value = data.message ?? 'Gagal mengambil data peminjaman dari INLISLite.';
        } else {
            previewData.value = data;
        }
    } catch {
        previewError.value = 'Tidak dapat terhubung ke server untuk memuat pratinjau.';
    } finally {
        loadingPreview.value = false;
    }
};

const sendNow = () => {
    const confirmText = forceResend.value
        ? `Kirim ulang reminder WhatsApp ke SEMUA peminjam jatuh tempo ${previewDate.value || props.defaultDueDate} (termasuk yang sudah terkirim)?`
        : `Kirim reminder WhatsApp ke peminjam jatuh tempo ${previewDate.value || props.defaultDueDate} melalui GOWA?`;

    if (!window.confirm(confirmText)) {
        return;
    }

    router.post(
        route('superadmin.inlislite.send'),
        {
            due_date: previewDate.value || null,
            force: forceResend.value,
        },
        {
            preserveScroll: true,
            onStart: () => {
                sendingReminder.value = true;
            },
            onFinish: () => {
                sendingReminder.value = false;
            },
        },
    );
};
</script>

<template>
    <AppLayout title="Reminder INLISLite v3.3 (SSH)">
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-xl text-[#082558] dark:text-white leading-tight tracking-tight">
                        Reminder Peminjaman H-1 (INLISLite v3.3 via SSH)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Sinkronisasi data, pratinjau sirkulasi jatuh tempo, pengingat H-1, dan laporan harian via GOWA.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="inlislite.inlislite_enabled
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                    >
                        <span class="size-2 rounded-full" :class="inlislite.inlislite_enabled ? 'bg-emerald-500' : 'bg-slate-400'" />
                        {{ inlislite.inlislite_enabled ? `Jadwal Aktif (${inlislite.inlislite_send_time} WIB)` : 'Jadwal Nonaktif' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :class="inlislite.is_configured
                            ? 'bg-blue-50 dark:bg-blue-950/60 text-[#1352B8] dark:text-blue-300 ring-blue-600/20'
                            : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 ring-amber-600/20'"
                    >
                        {{ inlislite.is_configured ? 'SSH Siap' : 'Konfigurasi Belum Lengkap' }}
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                        :title="schedulerStatus.active ? `Detak terakhir: ${schedulerStatus.last_heartbeat_at} WIB` : 'Jalankan php artisan schedule:work atau cron schedule:run'"
                        :class="schedulerStatus.active
                            ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                            : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 ring-rose-600/20'"
                    >
                        <span class="size-2 rounded-full" :class="schedulerStatus.active ? 'bg-emerald-500' : 'bg-rose-500'" />
                        {{ schedulerStatus.active ? 'Scheduler Aktif' : 'Scheduler Belum Jalan' }}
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
                    v-if="!schedulerStatus.active && (inlislite.inlislite_sync_enabled || inlislite.inlislite_enabled || inlislite.inlislite_daily_report_enabled || inlislite.inlislite_loan_notif_enabled || inlislite.inlislite_return_notif_enabled)"
                    class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-4 text-sm text-rose-800 dark:text-rose-200"
                >
                    <strong>Scheduler Laravel belum berjalan.</strong> Sinkronisasi otomatis {{ form.inlislite_sync_interval_minutes || 10 }} menit, pengingat H-1, notifikasi buku terpinjam/kembali, dan laporan harian tidak akan dieksekusi otomatis sampai <code>php artisan schedule:work</code> (atau cron <code>php artisan schedule:run</code> tiap menit) dijalankan di server.
                </div>

                <div
                    v-if="!gowaReady"
                    class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-800 dark:text-amber-200"
                >
                    Server GOWA belum dikonfigurasi. Atur Base URL dan nomor pengirim terlebih dahulu di menu <strong>Notifikasi WhatsApp (GOWA)</strong> agar reminder dapat terkirim.
                </div>

                <!-- Tab Bar -->
                <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm p-1.5 overflow-x-auto">
                    <nav class="flex items-center gap-1 min-w-max" aria-label="Tab Reminder INLISLite">
                        <button
                            v-for="tab in tabs"
                            :key="tab.id"
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold whitespace-nowrap transition"
                            :class="tabButtonClass(tab.id)"
                            @click="activeTab = tab.id"
                        >
                            <span>{{ tab.label }}</span>
                            <span
                                v-if="tab.badge !== undefined"
                                class="inline-flex items-center justify-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                :class="activeTab === tab.id
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200'"
                            >
                                {{ tab.badge }}
                            </span>
                        </button>
                    </nav>
                </div>

                <!-- Form-backed tabs -->
                <form v-show="activeTab === 'pengaturan' || activeTab === 'reminder' || activeTab === 'sirkulasi' || activeTab === 'laporan'" class="space-y-6" @submit.prevent="submitSettings">
                    <!-- TAB 1: Pengaturan & Koneksi -->
                    <section
                        v-show="activeTab === 'pengaturan'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Koneksi &amp; Jadwal INLISLite v3.3
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Status koneksi server INLISLite, jadwal pengingat H-1, dan sinkronisasi otomatis.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                                Dikelola di .env
                            </span>
                        </div>

                        <div class="p-6 space-y-5">
                            <!-- Kartu Status Koneksi Server INLISLite (selaras dengan kartu GOWA) -->
                            <div
                                class="rounded-xl border p-4"
                                :class="inlislite.is_configured
                                    ? 'border-emerald-200 dark:border-emerald-800/80 bg-gradient-to-r from-emerald-50/90 to-teal-50/60 dark:from-emerald-950/40 dark:to-teal-950/30'
                                    : 'border-amber-200 dark:border-amber-800/80 bg-gradient-to-r from-amber-50/90 to-orange-50/50 dark:from-amber-950/40 dark:to-orange-950/20'"
                            >
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div
                                            class="size-11 rounded-xl text-white flex items-center justify-center shrink-0 shadow-sm"
                                            :class="inlislite.is_configured ? 'bg-emerald-500' : 'bg-amber-500'"
                                        >
                                            <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Zm-3 6h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Z" />
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span
                                                    class="text-base font-extrabold leading-tight"
                                                    :class="inlislite.is_configured ? 'text-emerald-900 dark:text-emerald-200' : 'text-amber-900 dark:text-amber-200'"
                                                >
                                                    Server INLISLite v3.3
                                                </span>
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold"
                                                    :class="inlislite.is_configured
                                                        ? 'bg-emerald-100 dark:bg-emerald-900/70 text-emerald-800 dark:text-emerald-200'
                                                        : 'bg-amber-100 dark:bg-amber-900/70 text-amber-800 dark:text-amber-200'"
                                                >
                                                    <span class="size-1.5 rounded-full" :class="inlislite.is_configured ? 'bg-emerald-500' : 'bg-amber-500'" />
                                                    {{ inlislite.is_configured ? 'Siap Digunakan' : 'Belum Lengkap' }}
                                                </span>
                                            </div>
                                            <div class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">
                                                SSH ({{ inlislite.ssh_auth_type_label || 'Password SSH' }}):
                                                <strong :class="(inlislite.ssh_ready ?? (inlislite.has_ssh_host && inlislite.has_ssh_username && inlislite.has_ssh_auth)) ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-400'">
                                                    {{ (inlislite.ssh_ready ?? (inlislite.has_ssh_host && inlislite.has_ssh_username && inlislite.has_ssh_auth)) ? 'Tersimpan' : 'Belum' }}
                                                </strong>
                                                <span class="mx-1.5 text-slate-400">&middot;</span>
                                                Database MySQL:
                                                <strong :class="(inlislite.db_ready ?? (inlislite.has_db_host && inlislite.has_db_database && inlislite.has_db_username)) ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-600 dark:text-rose-400'">
                                                    {{ (inlislite.db_ready ?? (inlislite.has_db_host && inlislite.has_db_database && inlislite.has_db_username)) ? 'Tersimpan' : 'Belum' }}
                                                </strong>
                                                <span class="mx-1.5 text-slate-400">&middot;</span>
                                                <span class="text-[11px] text-slate-500 dark:text-slate-400">Dikelola melalui file .env server</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0 sm:justify-end">
                                        <SecondaryButton
                                            v-if="inlislite.is_configured"
                                            type="button"
                                            class="!py-1.5 !px-3 !text-xs"
                                            :disabled="testingConnection"
                                            @click="runTestConnection"
                                        >
                                            {{ testingConnection ? 'Menguji...' : 'Uji Koneksi' }}
                                        </SecondaryButton>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="testResult"
                                class="rounded-xl border p-3.5 text-xs"
                                :class="testResult.ok
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200'
                                    : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200'"
                            >
                                {{ testResult.message }}
                            </div>

                            <!-- Toggle Switches -->
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <label for="inlislite_enabled" class="text-sm font-bold text-[#082558] dark:text-white cursor-pointer">
                                            Pengiriman Reminder Otomatis Harian
                                        </label>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            Kirim pengingat jatuh tempo via WhatsApp setiap hari. Pengirim: <strong>{{ gowaPhone || (gowaReady ? 'GOWA Terkonfigurasi' : 'Belum diatur') }}</strong>.
                                        </p>
                                    </div>
                                    <button
                                        id="inlislite_enabled"
                                        type="button"
                                        role="switch"
                                        :aria-checked="form.inlislite_enabled"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#1352B8] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                                        :class="form.inlislite_enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                                        @click="form.inlislite_enabled = !form.inlislite_enabled"
                                    >
                                        <span
                                            aria-hidden="true"
                                            class="pointer-events-none inline-block size-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                            :class="form.inlislite_enabled ? 'translate-x-5' : 'translate-x-0'"
                                        />
                                    </button>
                                </div>

                                <div class="flex items-center justify-between gap-4 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <label for="inlislite_sync_enabled" class="text-sm font-bold text-[#082558] dark:text-white cursor-pointer">
                                            Sinkronisasi Otomatis Setiap {{ form.inlislite_sync_interval_minutes || 10 }} Menit
                                        </label>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            Perbarui data pengunjung, koleksi, anggota, dan rekap bulanan secara otomatis sesuai interval menit WIB yang dipilih.
                                            <span v-if="schedulerStatus?.next_sync_at" class="font-semibold text-teal-700 dark:text-teal-300">
                                                Jadwal berikutnya: {{ schedulerStatus.next_sync_at }} WIB.
                                            </span>
                                        </p>
                                    </div>
                                    <button
                                        id="inlislite_sync_enabled"
                                        type="button"
                                        role="switch"
                                        :aria-checked="form.inlislite_sync_enabled"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#1352B8] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                                        :class="form.inlislite_sync_enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                                        @click="form.inlislite_sync_enabled = !form.inlislite_sync_enabled"
                                    >
                                        <span
                                            aria-hidden="true"
                                            class="pointer-events-none inline-block size-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                            :class="form.inlislite_sync_enabled ? 'translate-x-5' : 'translate-x-0'"
                                        />
                                    </button>
                                </div>
                            </div>

                            <!-- Sub-panel Jadwal & Target Sinkronisasi -->
                            <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/40 dark:bg-slate-800/20 p-4 space-y-4">
                                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Jadwal &amp; Target Sinkronisasi
                                </div>

                                <div
                                    v-if="targetPerpustakaan"
                                    class="rounded-lg border border-teal-200 dark:border-teal-800/70 bg-teal-50/50 dark:bg-teal-950/30 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs"
                                >
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-teal-700 dark:text-teal-300">Perpustakaan Target</div>
                                        <div class="font-bold text-[#082558] dark:text-white truncate">{{ targetPerpustakaan.nama }}</div>
                                        <div class="font-mono text-[11px] text-[#1352B8] dark:text-blue-400">NPP: {{ targetPerpustakaan.npp }}</div>
                                    </div>
                                    <Link
                                        :href="route('superadmin.perpustakaan.show', targetPerpustakaan.id)"
                                        class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline shrink-0"
                                    >
                                        Lihat Profil &rarr;
                                    </Link>
                                </div>
                                <div
                                    v-else
                                    class="rounded-lg border border-amber-200 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/30 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-300"
                                >
                                    Data DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG (NPP 3308083E1019857) belum ditemukan di database SITEMO.
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                    <div>
                                        <InputLabel for="inlislite_sync_interval_minutes" value="Interval Sinkronisasi (Menit)" />
                                        <select
                                            id="inlislite_sync_interval_minutes"
                                            v-model.number="form.inlislite_sync_interval_minutes"
                                            class="mt-1 block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-800 dark:text-slate-100 focus:border-[#1352B8] focus:ring-[#1352B8] py-2"
                                        >
                                            <option v-for="opt in syncIntervalOptions" :key="opt.value" :value="opt.value">
                                                {{ opt.label }}
                                            </option>
                                        </select>
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Berlaku untuk sinkronisasi &amp; cek notif pinjam/kembali.
                                        </p>
                                        <InputError :message="form.errors.inlislite_sync_interval_minutes" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_send_time" value="Jam Kirim Reminder H-1 (WIB)" />
                                        <TextInput
                                            id="inlislite_send_time"
                                            v-model="form.inlislite_send_time"
                                            :uppercase="false"
                                            type="time"
                                            class="mt-1 block w-full text-xs"
                                        />
                                        <InputError :message="form.errors.inlislite_send_time" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_days_before" value="Jarak Pengingat (Hari)" />
                                        <TextInput
                                            id="inlislite_days_before"
                                            v-model="form.inlislite_days_before"
                                            :uppercase="false"
                                            type="number"
                                            min="1"
                                            max="7"
                                            class="mt-1 block w-full text-xs"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Isi <code>1</code> untuk H-1 (1–7 hari).
                                        </p>
                                        <InputError :message="form.errors.inlislite_days_before" class="mt-1" />
                                    </div>

                                    <div>
                                        <InputLabel for="inlislite_sync_months" value="Rentang Rekap (Bulan)" />
                                        <TextInput
                                            id="inlislite_sync_months"
                                            v-model="form.inlislite_sync_months"
                                            :uppercase="false"
                                            type="number"
                                            min="1"
                                            max="24"
                                            class="mt-1 block w-full text-xs"
                                        />
                                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                            Rekap kunjungan terakhir (1–24 bulan).
                                        </p>
                                        <InputError :message="form.errors.inlislite_sync_months" class="mt-1" />
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Reminder:
                                    <strong :class="form.inlislite_enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300'">
                                        {{ form.inlislite_enabled ? 'Aktif' : 'Nonaktif' }}
                                    </strong>
                                    <span class="mx-1.5">&middot;</span>
                                    Sinkron {{ form.inlislite_sync_interval_minutes || 10 }}m:
                                    <strong :class="form.inlislite_sync_enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-600 dark:text-slate-300'">
                                        {{ form.inlislite_sync_enabled ? 'Aktif' : 'Nonaktif' }}
                                    </strong>
                                </span>
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan INLISLite
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- TAB 3 (bagian template): Template Pesan WhatsApp Pengingat H-1 -->
                    <section
                        v-show="activeTab === 'reminder'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Template Pesan WhatsApp Pengingat H-1
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Beberapa buku milik anggota yang sama pada tanggal jatuh tempo yang sama otomatis digabung menjadi 1 pesan WhatsApp.
                                </p>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetTemplate">
                                Reset Template Default
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                                <!-- Editor Kolom Kiri -->
                                <div class="lg:col-span-7 space-y-3">
                                    <!-- Bar Emoji WhatsApp -->
                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-3 py-2">
                                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                                            Sisipkan Emoji (kompatibel WhatsApp):
                                        </div>
                                        <div class="flex flex-wrap gap-1">
                                            <button
                                                v-for="emoji in whatsappEmojis"
                                                :key="emoji.char"
                                                type="button"
                                                :title="emoji.label"
                                                class="size-8 rounded-lg border border-transparent hover:border-slate-200 dark:hover:border-slate-600 hover:bg-white dark:hover:bg-slate-700 text-base flex items-center justify-center transition"
                                                @click="insertEmoji(emoji.char)"
                                            >
                                                {{ emoji.char }}
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <textarea
                                            id="inlislite_message_template"
                                            ref="reminderTemplateEl"
                                            v-model="form.inlislite_message_template"
                                            rows="14"
                                            class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs leading-relaxed shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] font-mono"
                                            placeholder="Tulis template pesan pengingat WhatsApp di sini..."
                                        />
                                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                                            <span>Format WhatsApp: <code>*tebal*</code>, <code>_miring_</code></span>
                                            <span>{{ (form.inlislite_message_template || '').length }} karakter</span>
                                        </div>
                                        <InputError :message="form.errors.inlislite_message_template" class="mt-1" />
                                    </div>

                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/30 p-3">
                                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">
                                            Variabel otomatis (klik untuk menyisipkan di posisi kursor):
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button
                                                v-for="item in placeholders"
                                                :key="item.key"
                                                type="button"
                                                :title="item.desc"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 hover:border-blue-300 dark:hover:border-blue-700 transition"
                                                @click="insertPlaceholder(item.key)"
                                            >
                                                <span>{{ item.key }}</span>
                                                <span v-if="copiedKey === item.key" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pratinjau Bubble WhatsApp Kolom Kanan -->
                                <div class="lg:col-span-5">
                                    <div class="rounded-2xl overflow-hidden border border-emerald-200/80 dark:border-emerald-900/60 shadow-sm">
                                        <div class="bg-[#075E54] dark:bg-[#0B4F47] px-4 py-2.5 flex items-center gap-2.5 text-white">
                                            <div class="size-8 rounded-full bg-white/20 flex items-center justify-center text-sm shrink-0">
                                                📚
                                            </div>
                                            <div class="min-w-0 leading-tight">
                                                <div class="text-xs font-bold truncate">DISPUSPA Kab. Magelang</div>
                                                <div class="text-[10px] text-emerald-100">Pratinjau pesan WhatsApp (data contoh)</div>
                                            </div>
                                        </div>
                                        <div class="bg-[#EFEAE2] dark:bg-slate-950 p-4 min-h-[260px]">
                                            <div class="rounded-2xl rounded-tl-sm bg-[#D9FDD3] dark:bg-[#005C4B] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 shadow-sm text-xs leading-relaxed break-words">
                                                <div v-html="previewMessageHtml" />
                                                <div class="mt-1.5 text-right text-[10px] text-slate-500 dark:text-emerald-200/70">
                                                    07:30 ✓✓
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Simpan perubahan template agar langsung dipakai pada pengiriman otomatis berikutnya.
                                </span>
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Template Pengingat
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- TAB 4: Status & Pilihan Mode Buku Terpinjam / Buku Kembali -->
                    <div
                        v-show="activeTab === 'sirkulasi'"
                        class="grid grid-cols-1 md:grid-cols-2 gap-4"
                    >
                        <div
                            role="button"
                            tabindex="0"
                            class="rounded-2xl border p-4 transition cursor-pointer flex items-center justify-between gap-4 bg-white dark:bg-slate-900 shadow-sm"
                            :class="sirkulasiSubView === 'loan'
                                ? 'border-[#1352B8] ring-2 ring-[#1352B8]/20 dark:border-blue-500 dark:ring-blue-500/20'
                                : 'border-slate-200/80 dark:border-slate-800 hover:border-blue-300 dark:hover:border-blue-700'"
                            @click="sirkulasiSubView = 'loan'"
                            @keydown.enter.prevent="sirkulasiSubView = 'loan'"
                            @keydown.space.prevent="sirkulasiSubView = 'loan'"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="size-10 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-xl flex items-center justify-center shrink-0">
                                    📖
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-extrabold text-[#082558] dark:text-white">Buku Terpinjam</span>
                                        <span
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                            :class="form.inlislite_loan_notif_enabled
                                                ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                                                : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                                        >
                                            {{ form.inlislite_loan_notif_enabled ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                        Notif otomatis saat buku dipinjam &middot; jeda 20 detik/anggota
                                    </p>
                                </div>
                            </div>
                            <button
                                id="inlislite_loan_notif_enabled"
                                type="button"
                                role="switch"
                                :aria-checked="form.inlislite_loan_notif_enabled"
                                aria-label="Aktifkan Notifikasi Otomatis Buku Terpinjam"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#1352B8] focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                                :class="form.inlislite_loan_notif_enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                                @click.stop="form.inlislite_loan_notif_enabled = !form.inlislite_loan_notif_enabled"
                            >
                                <span
                                    aria-hidden="true"
                                    class="pointer-events-none inline-block size-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                    :class="form.inlislite_loan_notif_enabled ? 'translate-x-5' : 'translate-x-0'"
                                />
                            </button>
                        </div>

                        <div
                            role="button"
                            tabindex="0"
                            class="rounded-2xl border p-4 transition cursor-pointer flex items-center justify-between gap-4 bg-white dark:bg-slate-900 shadow-sm"
                            :class="sirkulasiSubView === 'return'
                                ? 'border-emerald-500 ring-2 ring-emerald-500/20 dark:border-emerald-500 dark:ring-emerald-500/20'
                                : 'border-slate-200/80 dark:border-slate-800 hover:border-emerald-300 dark:hover:border-emerald-700'"
                            @click="sirkulasiSubView = 'return'"
                            @keydown.enter.prevent="sirkulasiSubView = 'return'"
                            @keydown.space.prevent="sirkulasiSubView = 'return'"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="size-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-xl flex items-center justify-center shrink-0">
                                    ✅
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-extrabold text-[#082558] dark:text-white">Buku Kembali</span>
                                        <span
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                            :class="form.inlislite_return_notif_enabled
                                                ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20'
                                                : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 ring-slate-500/20'"
                                        >
                                            {{ form.inlislite_return_notif_enabled ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                        Notif otomatis saat buku kembali &middot; jeda 20 detik/anggota
                                    </p>
                                </div>
                            </div>
                            <button
                                id="inlislite_return_notif_enabled"
                                type="button"
                                role="switch"
                                :aria-checked="form.inlislite_return_notif_enabled"
                                aria-label="Aktifkan Notifikasi Otomatis Buku Kembali"
                                class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                                :class="form.inlislite_return_notif_enabled ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"
                                @click.stop="form.inlislite_return_notif_enabled = !form.inlislite_return_notif_enabled"
                            >
                                <span
                                    aria-hidden="true"
                                    class="pointer-events-none inline-block size-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                    :class="form.inlislite_return_notif_enabled ? 'translate-x-5' : 'translate-x-0'"
                                />
                            </button>
                        </div>
                    </div>

                    <!-- TAB 4 (bagian template): Template Pesan WhatsApp Buku Terpinjam -->
                    <section
                        v-show="activeTab === 'sirkulasi' && sirkulasiSubView === 'loan'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Template Pesan WhatsApp Buku Terpinjam
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Beberapa buku milik anggota yang sama pada tanggal yang sama otomatis digabung menjadi 1 pesan WhatsApp.
                                </p>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetLoanTemplate">
                                Reset Template Default
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                                <!-- Editor Kolom Kiri -->
                                <div class="lg:col-span-7 space-y-3">
                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-3 py-2">
                                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                                            Sisipkan Emoji (kompatibel WhatsApp):
                                        </div>
                                        <div class="flex flex-wrap gap-1">
                                            <button
                                                v-for="emoji in whatsappEmojis"
                                                :key="`loan-${emoji.char}`"
                                                type="button"
                                                :title="emoji.label"
                                                class="size-8 rounded-lg border border-transparent hover:border-slate-200 dark:hover:border-slate-600 hover:bg-white dark:hover:bg-slate-700 text-base flex items-center justify-center transition"
                                                @click="insertAtCirculationCursor('loan', emoji.char)"
                                            >
                                                {{ emoji.char }}
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <textarea
                                            id="inlislite_loan_notif_template"
                                            ref="loanTemplateEl"
                                            v-model="form.inlislite_loan_notif_template"
                                            rows="14"
                                            class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs leading-relaxed shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] font-mono"
                                            placeholder="Tulis template pesan buku terpinjam WhatsApp di sini..."
                                        />
                                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                                            <span>Format WhatsApp: <code>*tebal*</code>, <code>_miring_</code></span>
                                            <span>{{ (form.inlislite_loan_notif_template || '').length }} karakter</span>
                                        </div>
                                        <InputError :message="form.errors.inlislite_loan_notif_template" class="mt-1" />
                                    </div>

                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/30 p-3">
                                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">
                                            Variabel otomatis (klik untuk menyisipkan di posisi kursor):
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button
                                                v-for="item in circulationPlaceholders"
                                                :key="`loan-ph-${item.key}`"
                                                type="button"
                                                :title="item.desc"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 hover:border-blue-300 dark:hover:border-blue-700 transition"
                                                @click="insertAtCirculationCursor('loan', item.key, item.key)"
                                            >
                                                <span>{{ item.key }}</span>
                                                <span v-if="copiedCircKey === `loan:${item.key}`" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pratinjau Bubble WhatsApp Kolom Kanan -->
                                <div class="lg:col-span-5">
                                    <div class="rounded-2xl overflow-hidden border border-emerald-200/80 dark:border-emerald-900/60 shadow-sm">
                                        <div class="bg-[#075E54] dark:bg-[#0B4F47] px-4 py-2.5 flex items-center gap-2.5 text-white">
                                            <div class="size-8 rounded-full bg-white/20 flex items-center justify-center text-sm shrink-0">📖</div>
                                            <div class="min-w-0 leading-tight">
                                                <div class="text-xs font-bold truncate">DISPUSPA Kab. Magelang</div>
                                                <div class="text-[10px] text-emerald-100">Pratinjau pesan WhatsApp (data contoh)</div>
                                            </div>
                                        </div>
                                        <div class="bg-[#EFEAE2] dark:bg-slate-950 p-4 min-h-[260px]">
                                            <div class="rounded-2xl rounded-tl-sm bg-[#D9FDD3] dark:bg-[#005C4B] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 shadow-sm text-xs leading-relaxed break-words">
                                                <div v-html="loanPreviewHtml" />
                                                <div class="mt-1.5 text-right text-[10px] text-slate-500 dark:text-emerald-200/70">11:10 ✓✓</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Simpan perubahan template agar langsung dipakai pada pengiriman otomatis berikutnya.
                                </span>
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Template Buku Terpinjam
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- TAB 4 (bagian template): Template Pesan WhatsApp Buku Kembali -->
                    <section
                        v-show="activeTab === 'sirkulasi' && sirkulasiSubView === 'return'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Template Pesan WhatsApp Buku Kembali
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Beberapa buku milik anggota yang sama pada tanggal yang sama otomatis digabung menjadi 1 pesan WhatsApp.
                                </p>
                            </div>
                            <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetReturnTemplate">
                                Reset Template Default
                            </SecondaryButton>
                        </div>

                        <div class="p-6 space-y-5">
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                                <!-- Editor Kolom Kiri -->
                                <div class="lg:col-span-7 space-y-3">
                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 px-3 py-2">
                                        <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                                            Sisipkan Emoji (kompatibel WhatsApp):
                                        </div>
                                        <div class="flex flex-wrap gap-1">
                                            <button
                                                v-for="emoji in whatsappEmojis"
                                                :key="`return-${emoji.char}`"
                                                type="button"
                                                :title="emoji.label"
                                                class="size-8 rounded-lg border border-transparent hover:border-slate-200 dark:hover:border-slate-600 hover:bg-white dark:hover:bg-slate-700 text-base flex items-center justify-center transition"
                                                @click="insertAtCirculationCursor('return', emoji.char)"
                                            >
                                                {{ emoji.char }}
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <textarea
                                            id="inlislite_return_notif_template"
                                            ref="returnTemplateEl"
                                            v-model="form.inlislite_return_notif_template"
                                            rows="14"
                                            class="block w-full rounded-xl border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 text-xs leading-relaxed shadow-sm focus:border-[#1352B8] focus:ring-[#1352B8] font-mono"
                                            placeholder="Tulis template pesan buku kembali WhatsApp di sini..."
                                        />
                                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-slate-400">
                                            <span>Format WhatsApp: <code>*tebal*</code>, <code>_miring_</code></span>
                                            <span>{{ (form.inlislite_return_notif_template || '').length }} karakter</span>
                                        </div>
                                        <InputError :message="form.errors.inlislite_return_notif_template" class="mt-1" />
                                    </div>

                                    <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/50 dark:bg-slate-800/30 p-3">
                                        <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-2">
                                            Variabel otomatis (klik untuk menyisipkan di posisi kursor):
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button
                                                v-for="item in circulationPlaceholders"
                                                :key="`return-ph-${item.key}`"
                                                type="button"
                                                :title="item.desc"
                                                class="inline-flex items-center gap-1 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 hover:border-blue-300 dark:hover:border-blue-700 transition"
                                                @click="insertAtCirculationCursor('return', item.key, item.key)"
                                            >
                                                <span>{{ item.key }}</span>
                                                <span v-if="copiedCircKey === `return:${item.key}`" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pratinjau Bubble WhatsApp Kolom Kanan -->
                                <div class="lg:col-span-5">
                                    <div class="rounded-2xl overflow-hidden border border-emerald-200/80 dark:border-emerald-900/60 shadow-sm">
                                        <div class="bg-[#075E54] dark:bg-[#0B4F47] px-4 py-2.5 flex items-center gap-2.5 text-white">
                                            <div class="size-8 rounded-full bg-white/20 flex items-center justify-center text-sm shrink-0">✅</div>
                                            <div class="min-w-0 leading-tight">
                                                <div class="text-xs font-bold truncate">DISPUSPA Kab. Magelang</div>
                                                <div class="text-[10px] text-emerald-100">Pratinjau pesan WhatsApp (data contoh)</div>
                                            </div>
                                        </div>
                                        <div class="bg-[#EFEAE2] dark:bg-slate-950 p-4 min-h-[260px]">
                                            <div class="rounded-2xl rounded-tl-sm bg-[#D9FDD3] dark:bg-[#005C4B] text-slate-800 dark:text-slate-100 px-3.5 py-2.5 shadow-sm text-xs leading-relaxed break-words">
                                                <div v-html="returnPreviewHtml" />
                                                <div class="mt-1.5 text-right text-[10px] text-slate-500 dark:text-emerald-200/70">14:20 ✓✓</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Simpan perubahan template agar langsung dipakai pada pengiriman otomatis berikutnya.
                                </span>
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Template Buku Kembali
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>

                    <!-- TAB 6: Laporan Harian ke Admin Bidang -->
                    <section
                        v-show="activeTab === 'laporan'"
                        class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                    >
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                            <div>
                                <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                    Laporan Harian ke Admin Bidang ({{ form.inlislite_daily_report_time || '15:30' }} WIB)
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Kirim ringkasan kunjungan hari ini (anggota + non anggota + rombongan), peminjaman hari ini, dan jumlah pendaftar ke Admin Bidang via GOWA ({{ adminBidangRecipientsCount }} penerima terdaftar).
                                    <span v-if="inlislite.daily_report_last_sent_at" class="ms-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                        Terakhir dikirim: {{ inlislite.daily_report_last_sent_at }} WIB
                                    </span>
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="resetDailyReportTemplate">
                                    Reset Template Default
                                </SecondaryButton>
                                <PrimaryButton
                                    type="button"
                                    :disabled="sendingDailyReport || !inlislite.is_configured || !gowaReady || adminBidangRecipientsCount === 0"
                                    @click="sendDailyReportNow"
                                >
                                    {{ sendingDailyReport ? 'Mengirim...' : 'Kirim Laporan Sekarang' }}
                                </PrimaryButton>
                            </div>
                        </div>

                        <div class="p-6 space-y-4">
                            <label class="flex items-start gap-3 rounded-xl border border-indigo-200 dark:border-indigo-800/70 bg-indigo-50/50 dark:bg-indigo-950/30 p-4 cursor-pointer">
                                <input
                                    id="inlislite_daily_report_enabled"
                                    v-model="form.inlislite_daily_report_enabled"
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600"
                                >
                                <div class="text-xs">
                                    <div class="font-bold text-[#082558] dark:text-indigo-100">Aktifkan Pengiriman Laporan Harian Otomatis ke Admin Bidang</div>
                                    <div class="text-slate-600 dark:text-slate-400 mt-0.5">
                                        Berjalan otomatis setiap hari pukul <strong>{{ form.inlislite_daily_report_time || '15:30' }} WIB</strong> ke seluruh nomor WhatsApp / grup Admin Bidang di menu <strong>Notifikasi WhatsApp (GOWA)</strong> (dikirim langsung <strong>tanpa jeda</strong>).
                                    </div>
                                </div>
                            </label>

                            <div class="max-w-xs">
                                <InputLabel for="inlislite_daily_report_time" value="Jam Kirim Laporan Harian (WIB)" />
                                <TextInput
                                    id="inlislite_daily_report_time"
                                    v-model="form.inlislite_daily_report_time"
                                    :uppercase="false"
                                    type="time"
                                    class="mt-1 block w-full"
                                />
                                <InputError :message="form.errors.inlislite_daily_report_time" class="mt-1" />
                            </div>

                            <div>
                                <InputLabel for="inlislite_daily_report_template" value="Template Pesan Laporan Harian" />
                                <TextareaInput
                                    id="inlislite_daily_report_template"
                                    v-model="form.inlislite_daily_report_template"
                                    :uppercase="false"
                                    rows="10"
                                    class="mt-1 block w-full font-mono text-xs leading-relaxed"
                                />
                                <InputError :message="form.errors.inlislite_daily_report_template" class="mt-1" />

                                <div class="mt-3">
                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1.5">
                                        Variabel tersedia (klik untuk menyisipkan):
                                    </div>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            v-for="item in dailyReportPlaceholders"
                                            :key="item.key"
                                            type="button"
                                            :title="item.desc"
                                            class="inline-flex items-center gap-1 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 text-[11px] font-mono text-[#1352B8] dark:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-700 transition"
                                            @click="insertDailyPlaceholder(item.key)"
                                        >
                                            <span>{{ item.key }}</span>
                                            <span v-if="copiedDailyKey === item.key" class="text-emerald-600 dark:text-emerald-400 font-sans font-semibold">✓</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end pt-3 border-t border-slate-100 dark:border-slate-800">
                                <PrimaryButton type="submit" :disabled="form.processing">
                                    Simpan Pengaturan Laporan Harian
                                </PrimaryButton>
                            </div>
                        </div>
                    </section>
                </form>

                <!-- TAB 2: Sinkronisasi Data -->
                <section
                    v-show="activeTab === 'sinkronisasi'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Sinkronisasi Data DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Ambil data pengunjung, koleksi judul/eksemplar/digital, anggota, dan ringkasan sirkulasi langsung dari INLISLite v3.3.
                                <span v-if="inlislite.last_synced_at" class="ms-1 font-semibold text-emerald-700 dark:text-emerald-400">
                                    Terakhir disinkronkan: {{ inlislite.last_synced_at }} WIB
                                </span>
                                <span v-if="schedulerStatus?.next_sync_at" class="ms-1 text-slate-500 dark:text-slate-400">
                                    &middot; Berikutnya: <strong>{{ schedulerStatus.next_sync_at }} WIB</strong> (setiap {{ form.inlislite_sync_interval_minutes || 10 }} menit)
                                </span>
                            </p>
                        </div>
                        <PrimaryButton type="button" :disabled="syncingData || !inlislite.is_configured" @click="runSyncData">
                            {{ syncingData ? 'Menyinkronkan...' : 'Sinkronkan Data Sekarang' }}
                        </PrimaryButton>
                    </div>

                    <div class="p-6 space-y-5">
                        <div v-if="!syncSummary" class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                            Belum ada snapshot sinkronisasi. Klik <strong>Sinkronkan Data Sekarang</strong> untuk menarik metrik terkini dari INLISLite v3.3 dan memperbarui profil <strong>DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG</strong> beserta statistik publik.
                        </div>

                        <template v-else>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div>
                                    Target terhubung:
                                    <strong class="text-slate-900 dark:text-white">{{ syncSummary.perpustakaan_nama }}</strong>
                                    <span class="ms-1.5 font-mono text-[#1352B8] dark:text-blue-400">({{ syncSummary.perpustakaan_npp }})</span>
                                    &bull; {{ syncSummary.bulan_disinkronkan ?? 0 }} bulan rekap diperbarui
                                </div>
                                <Link
                                    v-if="syncSummary.perpustakaan_id"
                                    :href="route('superadmin.perpustakaan.show', syncSummary.perpustakaan_id)"
                                    class="font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                >
                                    Lihat Profil Perpustakaan &rarr;
                                </Link>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Judul Buku</div>
                                    <div class="mt-1 text-xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(syncSummary.judul_buku) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Eksemplar Buku</div>
                                    <div class="mt-1 text-xl font-extrabold text-[#082558] dark:text-white">{{ formatNumber(syncSummary.eksemplar_buku) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Koleksi Digital</div>
                                    <div class="mt-1 text-xl font-extrabold text-[#1352B8] dark:text-blue-400">{{ formatNumber(syncSummary.koleksi_digital) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Total Anggota</div>
                                    <div class="mt-1 text-xl font-extrabold text-emerald-700 dark:text-emerald-400">{{ formatNumber(syncSummary.total_anggota) }}</div>
                                </div>

                                <div class="rounded-xl border border-teal-200 dark:border-teal-800/60 bg-teal-50/50 dark:bg-teal-950/30 p-3.5">
                                    <div class="text-teal-700 dark:text-teal-300">Kunjungan Hari Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-teal-800 dark:text-teal-200">{{ formatNumber(syncSummary.kunjungan_hari_ini) }}</div>
                                    <div v-if="syncSummary.kunjungan_anggota_hari_ini !== undefined || syncSummary.kunjungan_non_anggota_hari_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Anggota: {{ formatNumber(syncSummary.kunjungan_anggota_hari_ini) }} &middot; Non Anggota: {{ formatNumber(syncSummary.kunjungan_non_anggota_hari_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_hari_ini) }}
                                    </div>
                                    <div v-else-if="syncSummary.kunjungan_perorangan_hari_ini !== undefined || syncSummary.kunjungan_rombongan_hari_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Perorangan: {{ formatNumber(syncSummary.kunjungan_perorangan_hari_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_hari_ini) }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-teal-200 dark:border-teal-800/60 bg-teal-50/50 dark:bg-teal-950/30 p-3.5">
                                    <div class="text-teal-700 dark:text-teal-300">Kunjungan Bulan Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-teal-800 dark:text-teal-200">{{ formatNumber(syncSummary.kunjungan_bulan_ini) }}</div>
                                    <div v-if="syncSummary.kunjungan_anggota_bulan_ini !== undefined || syncSummary.kunjungan_non_anggota_bulan_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Anggota: {{ formatNumber(syncSummary.kunjungan_anggota_bulan_ini) }} &middot; Non Anggota: {{ formatNumber(syncSummary.kunjungan_non_anggota_bulan_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_bulan_ini) }}
                                    </div>
                                    <div v-else-if="syncSummary.kunjungan_perorangan_bulan_ini !== undefined || syncSummary.kunjungan_rombongan_bulan_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Perorangan: {{ formatNumber(syncSummary.kunjungan_perorangan_bulan_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_bulan_ini) }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-teal-200 dark:border-teal-800/60 bg-teal-50/50 dark:bg-teal-950/30 p-3.5">
                                    <div class="text-teal-700 dark:text-teal-300">Kunjungan Tahun Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-teal-800 dark:text-teal-200">{{ formatNumber(syncSummary.kunjungan_tahun_ini) }}</div>
                                    <div v-if="syncSummary.kunjungan_anggota_tahun_ini !== undefined || syncSummary.kunjungan_non_anggota_tahun_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Anggota: {{ formatNumber(syncSummary.kunjungan_anggota_tahun_ini) }} &middot; Non Anggota: {{ formatNumber(syncSummary.kunjungan_non_anggota_tahun_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_tahun_ini) }}
                                    </div>
                                    <div v-else-if="syncSummary.kunjungan_perorangan_tahun_ini !== undefined || syncSummary.kunjungan_rombongan_tahun_ini !== undefined" class="mt-1 text-[10px] text-teal-700/80 dark:text-teal-300/80">
                                        Perorangan: {{ formatNumber(syncSummary.kunjungan_perorangan_tahun_ini) }} &middot; Rombongan: {{ formatNumber(syncSummary.kunjungan_rombongan_tahun_ini) }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/50 dark:bg-emerald-950/30 p-3.5">
                                    <div class="text-emerald-700 dark:text-emerald-300">Anggota Baru Bulan Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-emerald-800 dark:text-emerald-200">{{ formatNumber(syncSummary.anggota_baru_bulan_ini) }}</div>
                                </div>

                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Peminjaman Aktif</div>
                                    <div class="mt-1 text-xl font-extrabold text-slate-900 dark:text-white">{{ formatNumber(syncSummary.peminjaman_aktif) }}</div>
                                </div>
                                <div class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/50 dark:bg-amber-950/30 p-3.5">
                                    <div class="text-amber-700 dark:text-amber-300">Jatuh Tempo H-1</div>
                                    <div class="mt-1 text-xl font-extrabold text-amber-800 dark:text-amber-200">{{ formatNumber(syncSummary.jatuh_tempo_h1) }}</div>
                                </div>
                                <div class="rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50/50 dark:bg-rose-950/30 p-3.5">
                                    <div class="text-rose-700 dark:text-rose-300">Terlambat Kembali</div>
                                    <div class="mt-1 text-xl font-extrabold text-rose-800 dark:text-rose-200">{{ formatNumber(syncSummary.terlambat) }}</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 p-3.5">
                                    <div class="text-slate-500 dark:text-slate-400">Sirkulasi Bulan Ini</div>
                                    <div class="mt-1 text-xl font-extrabold text-slate-900 dark:text-white">{{ formatNumber(syncSummary.sirkulasi_bulan_ini) }}</div>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                <!-- TAB 3 (bagian pratinjau): Pratinjau Peminjaman H-1 & Kirim Sekarang -->
                <section
                    v-show="activeTab === 'reminder'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Pratinjau Peminjaman Jatuh Tempo H-1 &amp; Kirim Sekarang
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Muat daftar peminjam jatuh tempo langsung dari INLISLite v3.3 sebelum mengirim pengingat melalui GOWA.
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                            Otomatis {{ form.inlislite_send_time || '07:30' }} WIB &middot; Jeda 10 detik/nomor
                        </span>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/60 dark:bg-slate-800/30 p-4 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                            <div class="flex flex-wrap items-end gap-3">
                                <div>
                                    <InputLabel for="preview_due_date" value="Tanggal Jatuh Tempo Target" />
                                    <TextInput
                                        id="preview_due_date"
                                        v-model="previewDate"
                                        :uppercase="false"
                                        type="date"
                                        class="mt-1 block text-xs"
                                    />
                                </div>
                                <SecondaryButton type="button" class="!py-2 !text-xs" :disabled="loadingPreview || !inlislite.is_configured" @click="loadPreview">
                                    {{ loadingPreview ? 'Memuat...' : 'Muat Daftar dari INLISLite' }}
                                </SecondaryButton>
                            </div>
                            <PrimaryButton type="button" class="!py-2 !text-xs shrink-0" :disabled="sendingReminder || !inlislite.is_configured || !gowaReady" @click="sendNow">
                                {{ sendingReminder ? 'Mengirim...' : 'Kirim Reminder Sekarang' }}
                            </PrimaryButton>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input v-model="forceResend" type="checkbox" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                            <span>Kirim ulang meski anggota sudah pernah menerima reminder untuk tanggal ini</span>
                        </label>

                        <div v-if="previewError" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-800 dark:text-rose-200">
                            {{ previewError }}
                        </div>

                        <div v-if="previewData" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">
                                    {{ previewData.message }}
                                </span>
                                <div v-if="previewData.items.length > 0" class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                    <span class="rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 px-2.5 py-0.5">
                                        Siap kirim: {{ previewSummary.ready }}
                                    </span>
                                    <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">
                                        Sudah terkirim: {{ previewSummary.alreadySent }}
                                    </span>
                                    <span v-if="previewSummary.invalidPhone > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">
                                        HP tidak valid: {{ previewSummary.invalidPhone }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="previewData.items.length > 0" class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                    <thead class="bg-slate-50 dark:bg-slate-800/70">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Anggota</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">No. WhatsApp</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Tgl Pinjam</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Buku Jatuh Tempo</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 uppercase">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="item in previewData.items" :key="item.member_no">
                                            <td class="px-4 py-3 align-top">
                                                <div class="font-bold text-slate-900 dark:text-white">{{ item.member_name }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">{{ item.member_no }}</div>
                                            </td>
                                            <td class="px-4 py-3 align-top font-mono">
                                                <span v-if="item.has_valid_phone" class="text-emerald-700 dark:text-emerald-400">{{ item.normalized_phone }}</span>
                                                <span v-else class="text-rose-600 dark:text-rose-400 font-sans">{{ item.raw_phone || 'Kosong' }} (tidak valid)</span>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <div class="font-semibold text-slate-800 dark:text-slate-200">{{ item.loan_date_formatted || '-' }}</div>
                                                <div class="text-[11px] text-amber-700 dark:text-amber-300">Tempo: {{ item.due_date }}</div>
                                            </td>
                                            <td class="px-4 py-3 align-top">
                                                <ul class="list-disc list-inside space-y-0.5 text-slate-700 dark:text-slate-300">
                                                    <li v-for="(book, idx) in item.books" :key="idx">
                                                        {{ book.title }}
                                                        <span v-if="book.barcode" class="font-mono text-[11px] text-slate-500">({{ book.barcode }})</span>
                                                        <span v-if="book.loan_date_formatted" class="text-[11px] text-slate-500 dark:text-slate-400"> &bull; Pinjam: {{ book.loan_date_formatted }}</span>
                                                    </li>
                                                </ul>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <span
                                                    v-if="item.already_sent"
                                                    class="inline-flex rounded-full bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300"
                                                >
                                                    Sudah Terkirim
                                                </span>
                                                <span
                                                    v-else-if="!item.has_valid_phone"
                                                    class="inline-flex rounded-full bg-rose-100 dark:bg-rose-950/60 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300"
                                                >
                                                    No. HP Tidak Valid
                                                </span>
                                                <span
                                                    v-else
                                                    class="inline-flex rounded-full bg-amber-100 dark:bg-amber-950/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300"
                                                >
                                                    Belum Dikirim
                                                </span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Riwayat Terkirim: Reminder H-1 -->
                <section
                    v-show="activeTab === 'reminder'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-sm font-bold text-[#082558] dark:text-white">
                                Riwayat Terkirim Reminder H-1
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                10 pengiriman reminder jatuh tempo terakhir.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                            <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">
                                Terkirim: {{ logCountStats(dueReminderLogs).sent }}
                            </span>
                            <span v-if="logCountStats(dueReminderLogs).failed > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">
                                Gagal: {{ logCountStats(dueReminderLogs).failed }}
                            </span>
                            <button
                                type="button"
                                class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline ms-1"
                                @click="openHistoryTab('due_reminder')"
                            >
                                Lihat Semua Riwayat &rarr;
                            </button>
                        </div>
                    </div>

                    <div v-if="dueReminderLogs.length === 0" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada riwayat pengiriman Reminder H-1.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Anggota &amp; WA</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Buku</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="log in dueReminderLogs" :key="`rem-log-${log.id}`">
                                    <td class="px-4 py-2.5 whitespace-nowrap align-top">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ log.sent_at || log.created_at }}</div>
                                        <div class="text-[11px] text-slate-500">Tempo: {{ log.due_date }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ log.member_name }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ log.member_no }} &bull; {{ log.phone || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top max-w-xs">
                                        <div class="font-semibold text-slate-700 dark:text-slate-300">{{ log.books_count }} buku</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1">{{ log.books_summary }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="log.status === 'sent'
                                                ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                                        >
                                            {{ log.status === 'sent' ? 'Terkirim' : 'Gagal' }}
                                        </span>
                                        <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 whitespace-normal max-w-[180px]">
                                            {{ log.error_message }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- TAB 4 (bagian pratinjau): Pratinjau Buku Terpinjam & Kirim Sekarang -->
                <section
                    v-show="activeTab === 'sirkulasi' && sirkulasiSubView === 'loan'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Pratinjau Buku Terpinjam &amp; Kirim Sekarang
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Muat daftar buku terpinjam harian langsung dari INLISLite v3.3 sebelum mengirim notifikasi melalui GOWA.
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 dark:bg-blue-950/60 ring-1 ring-inset ring-blue-600/20 px-2.5 py-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-300">
                            Otomatis saat ada buku terpinjam &middot; Jeda 20 detik/anggota
                        </span>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/60 dark:bg-slate-800/30 p-4 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                            <div class="flex flex-wrap items-end gap-3">
                                <div>
                                    <InputLabel for="loan_date" value="Tanggal Pinjam" />
                                    <TextInput id="loan_date" v-model="loanDate" :uppercase="false" type="date" class="mt-1 block text-xs" />
                                </div>
                                <SecondaryButton type="button" class="!py-2 !text-xs" :disabled="loadingLoanPreview || !inlislite.is_configured" @click="loadCirculationPreview('loan')">
                                    {{ loadingLoanPreview ? 'Memuat...' : 'Muat Buku Terpinjam' }}
                                </SecondaryButton>
                            </div>
                            <PrimaryButton type="button" class="!py-2 !text-xs shrink-0" :disabled="sendingLoan || !inlislite.is_configured || !gowaReady" @click="sendCirculationNow('loan')">
                                {{ sendingLoan ? 'Mengirim...' : 'Kirim Notif Buku Terpinjam' }}
                            </PrimaryButton>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input v-model="forceLoanResend" type="checkbox" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                            <span>Kirim ulang meski item buku terpinjam sudah pernah dinotifikasi</span>
                        </label>

                        <div v-if="loanPreviewError" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-800 dark:text-rose-200">
                            {{ loanPreviewError }}
                        </div>

                        <div v-if="loanPreviewData" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ loanPreviewData.message }}</span>
                                <div v-if="loanPreviewData.items.length > 0" class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                    <span class="rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 px-2.5 py-0.5">Siap kirim: {{ loanPreviewSummary.ready }}</span>
                                    <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">Sudah terkirim: {{ loanPreviewSummary.alreadySent }}</span>
                                    <span v-if="loanPreviewSummary.invalidPhone > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">HP tidak valid: {{ loanPreviewSummary.invalidPhone }}</span>
                                </div>
                            </div>

                            <div v-if="loanPreviewData.items.length > 0" class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                    <thead class="bg-slate-50 dark:bg-slate-800/70">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Anggota</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">No. WhatsApp</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Jatuh Tempo</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Buku Terpinjam</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="item in loanPreviewData.items" :key="`loan-${item.member_no}`">
                                            <td class="px-4 py-3 align-top">
                                                <div class="font-bold text-slate-900 dark:text-white">{{ item.member_name }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">{{ item.member_no }}</div>
                                            </td>
                                            <td class="px-4 py-3 align-top font-mono">
                                                <span v-if="item.has_valid_phone" class="text-emerald-700 dark:text-emerald-400">{{ item.normalized_phone }}</span>
                                                <span v-else class="text-rose-600 dark:text-rose-400 font-sans">{{ item.raw_phone || 'Kosong' }} (tidak valid)</span>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">{{ item.due_date_formatted || '-' }}</td>
                                            <td class="px-4 py-3 align-top">
                                                <ul class="list-disc list-inside space-y-0.5 text-slate-700 dark:text-slate-300">
                                                    <li v-for="(book, idx) in item.books" :key="idx">
                                                        {{ book.title }} <span v-if="book.barcode" class="font-mono text-[11px] text-slate-500">({{ book.barcode }})</span>
                                                    </li>
                                                </ul>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <span v-if="item.already_sent" class="inline-flex rounded-full bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Sudah Terkirim</span>
                                                <span v-else-if="!item.has_valid_phone" class="inline-flex rounded-full bg-rose-100 dark:bg-rose-950/60 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300">No. HP Tidak Valid</span>
                                                <span v-else class="inline-flex rounded-full bg-amber-100 dark:bg-amber-950/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">Siap Dikirim ({{ item.unsent_books_count ?? item.books_count }} buku)</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Riwayat Terkirim: Buku Terpinjam -->
                <section
                    v-show="activeTab === 'sirkulasi' && sirkulasiSubView === 'loan'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-sm font-bold text-[#082558] dark:text-white">
                                Riwayat Terkirim Buku Terpinjam
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                10 pengiriman notifikasi buku terpinjam terakhir.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                            <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">
                                Terkirim: {{ logCountStats(loanHistoryLogs).sent }}
                            </span>
                            <span v-if="logCountStats(loanHistoryLogs).failed > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">
                                Gagal: {{ logCountStats(loanHistoryLogs).failed }}
                            </span>
                            <button
                                type="button"
                                class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline ms-1"
                                @click="openHistoryTab('loan')"
                            >
                                Lihat Semua Riwayat &rarr;
                            </button>
                        </div>
                    </div>

                    <div v-if="loanHistoryLogs.length === 0" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada riwayat pengiriman notifikasi Buku Terpinjam.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Anggota &amp; WA</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Buku</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="log in loanHistoryLogs" :key="`loan-log-${log.id}`">
                                    <td class="px-4 py-2.5 whitespace-nowrap align-top">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ log.sent_at || log.created_at }}</div>
                                        <div class="text-[11px] text-slate-500">Transaksi: {{ log.due_date }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ log.member_name }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ log.member_no }} &bull; {{ log.phone || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top max-w-xs">
                                        <div class="font-semibold text-slate-700 dark:text-slate-300">{{ log.books_count }} buku</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1">{{ log.books_summary }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="log.status === 'sent'
                                                ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                                        >
                                            {{ log.status === 'sent' ? 'Terkirim' : 'Gagal' }}
                                        </span>
                                        <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 whitespace-normal max-w-[180px]">
                                            {{ log.error_message }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- TAB 5 (bagian pratinjau): Pratinjau Buku Kembali & Kirim Sekarang -->
                <section
                    v-show="activeTab === 'sirkulasi' && sirkulasiSubView === 'return'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Pratinjau Buku Kembali &amp; Kirim Sekarang
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Muat daftar buku kembali harian langsung dari INLISLite v3.3 sebelum mengirim notifikasi melalui GOWA.
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 ring-1 ring-inset ring-emerald-600/20 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                            Otomatis saat ada buku kembali &middot; Jeda 20 detik/anggota
                        </span>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/60 dark:bg-slate-800/30 p-4 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                            <div class="flex flex-wrap items-end gap-3">
                                <div>
                                    <InputLabel for="return_date" value="Tanggal Kembali" />
                                    <TextInput id="return_date" v-model="returnDate" :uppercase="false" type="date" class="mt-1 block text-xs" />
                                </div>
                                <SecondaryButton type="button" class="!py-2 !text-xs" :disabled="loadingReturnPreview || !inlislite.is_configured" @click="loadCirculationPreview('return')">
                                    {{ loadingReturnPreview ? 'Memuat...' : 'Muat Buku Kembali' }}
                                </SecondaryButton>
                            </div>
                            <PrimaryButton type="button" class="!py-2 !text-xs shrink-0" :disabled="sendingReturn || !inlislite.is_configured || !gowaReady" @click="sendCirculationNow('return')">
                                {{ sendingReturn ? 'Mengirim...' : 'Kirim Notif Buku Kembali' }}
                            </PrimaryButton>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input v-model="forceReturnResend" type="checkbox" class="rounded border-slate-300 text-[#1352B8] focus:ring-[#1352B8]">
                            <span>Kirim ulang meski item buku kembali sudah pernah dinotifikasi</span>
                        </label>

                        <div v-if="returnPreviewError" class="rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 p-3 text-xs text-rose-800 dark:text-rose-200">
                            {{ returnPreviewError }}
                        </div>

                        <div v-if="returnPreviewData" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ returnPreviewData.message }}</span>
                                <div v-if="returnPreviewData.items.length > 0" class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                    <span class="rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 px-2.5 py-0.5">Siap kirim: {{ returnPreviewSummary.ready }}</span>
                                    <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">Sudah terkirim: {{ returnPreviewSummary.alreadySent }}</span>
                                    <span v-if="returnPreviewSummary.invalidPhone > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">HP tidak valid: {{ returnPreviewSummary.invalidPhone }}</span>
                                </div>
                            </div>

                            <div v-if="returnPreviewData.items.length > 0" class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                                    <thead class="bg-slate-50 dark:bg-slate-800/70">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Anggota</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">No. WhatsApp</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Tgl Pinjam</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Buku Kembali</th>
                                            <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="item in returnPreviewData.items" :key="`return-${item.member_no}`">
                                            <td class="px-4 py-3 align-top">
                                                <div class="font-bold text-slate-900 dark:text-white">{{ item.member_name }}</div>
                                                <div class="font-mono text-[11px] text-slate-500">{{ item.member_no }}</div>
                                            </td>
                                            <td class="px-4 py-3 align-top font-mono">
                                                <span v-if="item.has_valid_phone" class="text-emerald-700 dark:text-emerald-400">{{ item.normalized_phone }}</span>
                                                <span v-else class="text-rose-600 dark:text-rose-400 font-sans">{{ item.raw_phone || 'Kosong' }} (tidak valid)</span>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">{{ item.loan_date_formatted || '-' }}</td>
                                            <td class="px-4 py-3 align-top">
                                                <ul class="list-disc list-inside space-y-0.5 text-slate-700 dark:text-slate-300">
                                                    <li v-for="(book, idx) in item.books" :key="idx">
                                                        {{ book.title }} <span v-if="book.barcode" class="font-mono text-[11px] text-slate-500">({{ book.barcode }})</span>
                                                    </li>
                                                </ul>
                                            </td>
                                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                                <span v-if="item.already_sent" class="inline-flex rounded-full bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Sudah Terkirim</span>
                                                <span v-else-if="!item.has_valid_phone" class="inline-flex rounded-full bg-rose-100 dark:bg-rose-950/60 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:text-rose-300">No. HP Tidak Valid</span>
                                                <span v-else class="inline-flex rounded-full bg-amber-100 dark:bg-amber-950/60 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">Siap Dikirim ({{ item.unsent_books_count ?? item.books_count }} buku)</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Riwayat Terkirim: Buku Kembali -->
                <section
                    v-show="activeTab === 'sirkulasi' && sirkulasiSubView === 'return'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-sm font-bold text-[#082558] dark:text-white">
                                Riwayat Terkirim Buku Kembali
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                10 pengiriman notifikasi buku kembali terakhir.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                            <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">
                                Terkirim: {{ logCountStats(returnHistoryLogs).sent }}
                            </span>
                            <span v-if="logCountStats(returnHistoryLogs).failed > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">
                                Gagal: {{ logCountStats(returnHistoryLogs).failed }}
                            </span>
                            <button
                                type="button"
                                class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline ms-1"
                                @click="openHistoryTab('return')"
                            >
                                Lihat Semua Riwayat &rarr;
                            </button>
                        </div>
                    </div>

                    <div v-if="returnHistoryLogs.length === 0" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada riwayat pengiriman notifikasi Buku Kembali.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Anggota &amp; WA</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Buku</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="log in returnHistoryLogs" :key="`return-log-${log.id}`">
                                    <td class="px-4 py-2.5 whitespace-nowrap align-top">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ log.sent_at || log.created_at }}</div>
                                        <div class="text-[11px] text-slate-500">Transaksi: {{ log.due_date }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ log.member_name }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ log.member_no }} &bull; {{ log.phone || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top max-w-xs">
                                        <div class="font-semibold text-slate-700 dark:text-slate-300">{{ log.books_count }} buku</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1">{{ log.books_summary }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="log.status === 'sent'
                                                ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                                        >
                                            {{ log.status === 'sent' ? 'Terkirim' : 'Gagal' }}
                                        </span>
                                        <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 whitespace-normal max-w-[180px]">
                                            {{ log.error_message }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Riwayat Terkirim: Laporan Harian -->
                <section
                    v-show="activeTab === 'laporan'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-sm font-bold text-[#082558] dark:text-white">
                                Riwayat Terkirim Laporan Harian
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                10 pengiriman laporan harian terakhir ke Admin Bidang.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                            <span class="rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-0.5">
                                Terkirim: {{ logCountStats(dailyReportHistoryLogs).sent }}
                            </span>
                            <span v-if="logCountStats(dailyReportHistoryLogs).failed > 0" class="rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 px-2.5 py-0.5">
                                Gagal: {{ logCountStats(dailyReportHistoryLogs).failed }}
                            </span>
                            <button
                                type="button"
                                class="text-xs font-semibold text-[#1352B8] dark:text-blue-400 hover:underline ms-1"
                                @click="openHistoryTab('daily_report')"
                            >
                                Lihat Semua Riwayat &rarr;
                            </button>
                        </div>
                    </div>

                    <div v-if="dailyReportHistoryLogs.length === 0" class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada riwayat pengiriman Laporan Harian.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Waktu</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Penerima &amp; WA</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Ringkasan Laporan</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400 whitespace-nowrap">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="log in dailyReportHistoryLogs" :key="`inline-${log.id}`">
                                    <td class="px-4 py-2.5 whitespace-nowrap align-top">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ log.sent_at || log.created_at }}</div>
                                        <div class="text-[11px] text-slate-400">{{ log.triggered_by_name }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ log.recipient_name || 'Admin Bidang' }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ log.phone || '-' }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 align-top max-w-xs">
                                        <div class="text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2">{{ log.message_excerpt }}</div>
                                        <button
                                            type="button"
                                            class="mt-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                            @click="activeMessageModal = log"
                                        >
                                            Lihat pesan
                                        </button>
                                    </td>
                                    <td class="px-4 py-2.5 align-top whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="log.status === 'sent'
                                                ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                                        >
                                            {{ log.status === 'sent' ? 'Terkirim' : 'Gagal' }}
                                        </span>
                                        <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 whitespace-normal max-w-[180px]">
                                            {{ log.error_message }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- TAB 7: Riwayat Pengiriman Terbaru -->
                <section
                    v-show="activeTab === 'riwayat'"
                    class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden"
                >
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/40">
                        <div>
                            <h3 class="text-base font-bold text-[#082558] dark:text-white">
                                Riwayat Pengiriman Notifikasi Terbaru
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Menampilkan log pengiriman reminder H-1, buku terpinjam, buku kembali, dan laporan harian terakhir.
                            </p>
                        </div>
                        <div class="inline-flex flex-wrap gap-1 rounded-xl bg-slate-200/70 dark:bg-slate-800 p-1">
                            <button
                                v-for="opt in [
                                    { value: 'all', label: 'Semua' },
                                    { value: 'due_reminder', label: 'Reminder H-1' },
                                    { value: 'loan', label: 'Buku Terpinjam' },
                                    { value: 'return', label: 'Buku Kembali' },
                                    { value: 'daily_report', label: 'Laporan Harian' },
                                ]"
                                :key="opt.value"
                                type="button"
                                class="rounded-lg px-2.5 py-1 text-[11px] font-bold transition"
                                :class="historyTypeFilter === opt.value
                                    ? 'bg-[#082558] text-white dark:bg-blue-600 shadow-sm'
                                    : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'"
                                @click="historyTypeFilter = opt.value"
                            >
                                {{ opt.label }}
                            </button>
                        </div>
                    </div>

                    <div v-if="filteredLogs.length === 0" class="p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada riwayat pengiriman untuk filter ini.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-800/70">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Jenis</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Waktu / Tanggal</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Penerima &amp; WA</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Buku / Ringkasan</th>
                                    <th class="px-4 py-2.5 text-left font-bold text-slate-500 dark:text-slate-400">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="log in filteredLogs" :key="log.id">
                                    <td class="px-4 py-3 align-top whitespace-nowrap">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                                            :class="historyTypeBadgeClass(log.notification_type)"
                                        >
                                            {{ log.type_label || 'Reminder H-1' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 align-top whitespace-nowrap">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ log.sent_at || log.created_at }}</div>
                                        <div v-if="log.notification_type !== 'daily_report'" class="text-[11px] text-slate-500">
                                            {{ log.notification_type === 'loan' || log.notification_type === 'return' ? 'Transaksi' : 'Tempo' }}: {{ log.due_date }}
                                        </div>
                                        <div class="text-[11px] text-slate-400">{{ log.triggered_by_name }}</div>
                                    </td>
                                    <td v-if="log.notification_type === 'daily_report'" class="px-4 py-3 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ log.recipient_name || 'Admin Bidang' }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ log.phone || '-' }}</div>
                                    </td>
                                    <td v-else class="px-4 py-3 align-top">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ log.member_name }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ log.member_no }} &bull; {{ log.phone || '-' }}</div>
                                    </td>
                                    <td v-if="log.notification_type === 'daily_report'" class="px-4 py-3 align-top max-w-xs">
                                        <div class="text-[11px] text-slate-600 dark:text-slate-300 line-clamp-2">{{ log.message_excerpt }}</div>
                                        <button
                                            type="button"
                                            class="mt-1 text-[11px] font-semibold text-[#1352B8] dark:text-blue-400 hover:underline"
                                            @click="activeMessageModal = log"
                                        >
                                            Lihat pesan
                                        </button>
                                    </td>
                                    <td v-else class="px-4 py-3 align-top max-w-xs">
                                        <div class="font-semibold text-slate-700 dark:text-slate-300">{{ log.books_count }} buku</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2">{{ log.books_summary }}</div>
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <span
                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                            :class="log.status === 'sent'
                                                ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300'
                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300'"
                                        >
                                            {{ log.status === 'sent' ? 'Terkirim' : 'Gagal' }}
                                        </span>
                                        <div v-if="log.error_message" class="mt-1 text-[11px] text-rose-600 dark:text-rose-400 max-w-xs">
                                            {{ log.error_message }}
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <!-- Modal Pratinjau Isi Pesan Laporan Harian -->
        <div
            v-if="activeMessageModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4"
            @click.self="activeMessageModal = null"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-start justify-between gap-3 bg-slate-50/70 dark:bg-slate-800/40">
                    <div>
                        <span
                            class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold ring-1 ring-inset"
                            :class="historyTypeBadgeClass(activeMessageModal.notification_type)"
                        >
                            {{ activeMessageModal.type_label || 'Laporan Harian' }}
                        </span>
                        <h4 class="mt-2 text-sm font-bold text-[#082558] dark:text-white">
                            {{ activeMessageModal.recipient_name || 'Admin Bidang' }}
                        </h4>
                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                            {{ activeMessageModal.phone || '-' }} &bull; {{ activeMessageModal.sent_at || activeMessageModal.created_at }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200 transition"
                        aria-label="Tutup pratinjau pesan"
                        @click="activeMessageModal = null"
                    >
                        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>
                <div class="p-5 max-h-[60vh] overflow-y-auto space-y-3">
                    <div class="rounded-xl border border-indigo-200/70 dark:border-indigo-900/60 bg-indigo-50/40 dark:bg-indigo-950/30 p-4 text-xs text-slate-800 dark:text-slate-100 whitespace-pre-wrap leading-relaxed font-sans">{{ activeMessageModal.message }}</div>
                    <div v-if="activeMessageModal.error_message" class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 p-3 text-xs text-rose-700 dark:text-rose-300">
                        <strong>Keterangan gagal:</strong> {{ activeMessageModal.error_message }}
                    </div>
                </div>
                <div class="px-5 py-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                    <span>Pengirim: <strong class="text-slate-700 dark:text-slate-200">{{ activeMessageModal.triggered_by_name }}</strong></span>
                    <SecondaryButton type="button" class="!py-1.5 !px-3 !text-xs" @click="activeMessageModal = null">
                        Tutup
                    </SecondaryButton>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
