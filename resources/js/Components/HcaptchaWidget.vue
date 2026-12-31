<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    siteKey: {
        type: String,
        required: true,
    },
    modelValue: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:modelValue', 'expired', 'error']);

const containerRef = ref(null);
const loadError = ref('');
let widgetId = null;
let themeObserver = null;
let lastTheme = null;
let isUnmounted = false;

const loadHcaptchaScript = () => {
    if (window.hcaptcha && typeof window.hcaptcha.render === 'function') {
        return Promise.resolve(window.hcaptcha);
    }

    if (window.__sitemoHcaptchaPromise) {
        return window.__sitemoHcaptchaPromise;
    }

    window.__sitemoHcaptchaPromise = new Promise((resolve, reject) => {
        const existing = document.querySelector('script[data-sitemo-hcaptcha]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.hcaptcha), { once: true });
            existing.addEventListener('error', (err) => reject(err), { once: true });
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://js.hcaptcha.com/1/api.js?render=explicit&hl=id';
        script.async = true;
        script.defer = true;
        script.dataset.sitemoHcaptcha = '1';

        script.onload = () => {
            if (window.hcaptcha && typeof window.hcaptcha.render === 'function') {
                resolve(window.hcaptcha);
            } else {
                window.__sitemoHcaptchaPromise = null;
                reject(new Error('hCaptcha script tidak memuat objek window.hcaptcha.'));
            }
        };

        script.onerror = (err) => {
            window.__sitemoHcaptchaPromise = null;
            reject(err);
        };

        document.head.appendChild(script);
    });

    return window.__sitemoHcaptchaPromise;
};

const currentTheme = () => (document.documentElement.classList.contains('dark') ? 'dark' : 'light');

const destroyWidget = () => {
    if (widgetId !== null && window.hcaptcha && typeof window.hcaptcha.remove === 'function') {
        try {
            window.hcaptcha.remove(widgetId);
        } catch {
            // Abaikan error jika DOM sudah dilepas
        }
    }
    widgetId = null;
    if (containerRef.value) {
        containerRef.value.innerHTML = '';
    }
};

const renderWidget = async () => {
    if (!props.siteKey || !containerRef.value || isUnmounted) {
        return;
    }

    loadError.value = '';

    try {
        const hcaptcha = await loadHcaptchaScript();
        if (isUnmounted || !containerRef.value) {
            return;
        }

        destroyWidget();
        const theme = currentTheme();
        lastTheme = theme;

        widgetId = hcaptcha.render(containerRef.value, {
            sitekey: props.siteKey,
            theme,
            callback: (token) => {
                emit('update:modelValue', token || '');
            },
            'expired-callback': () => {
                emit('update:modelValue', '');
                emit('expired');
            },
            'error-callback': () => {
                emit('update:modelValue', '');
                emit('error');
            },
        });
    } catch {
        loadError.value = 'Gagal memuat widget hCaptcha. Periksa koneksi internet Anda lalu muat ulang halaman.';
    }
};

const reset = () => {
    emit('update:modelValue', '');
    if (widgetId !== null && window.hcaptcha && typeof window.hcaptcha.reset === 'function') {
        try {
            window.hcaptcha.reset(widgetId);
        } catch {
            renderWidget();
        }
    }
};

defineExpose({ reset });

watch(() => props.siteKey, () => {
    renderWidget();
});

onMounted(() => {
    renderWidget();

    themeObserver = new MutationObserver(() => {
        const nextTheme = currentTheme();
        if (nextTheme !== lastTheme) {
            emit('update:modelValue', '');
            renderWidget();
        }
    });

    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
});

onBeforeUnmount(() => {
    isUnmounted = true;
    if (themeObserver) {
        themeObserver.disconnect();
        themeObserver = null;
    }
    destroyWidget();
});
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex justify-center overflow-x-auto py-1">
            <div ref="containerRef" class="min-h-[78px]" />
        </div>
        <p v-if="loadError" class="text-center text-xs text-rose-600 dark:text-rose-400">
            {{ loadError }}
        </p>
    </div>
</template>
