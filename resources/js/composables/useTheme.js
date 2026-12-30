import { ref } from 'vue';

const STORAGE_KEY = 'sitemo_theme';
const isDark = ref(false);
let initialized = false;

const applyDarkClass = (value) => {
    isDark.value = Boolean(value);

    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', isDark.value);
    }
};

export function initTheme() {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        const prefersDark = Boolean(
            window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches,
        );
        applyDarkClass(stored === 'dark' || (stored !== 'light' && prefersDark));
    } catch {
        applyDarkClass(document.documentElement.classList.contains('dark'));
    }

    if (!initialized) {
        initialized = true;
        window.addEventListener('storage', (event) => {
            if (event.key === STORAGE_KEY) {
                applyDarkClass(event.newValue === 'dark');
            }
        });
    }
}

export function setTheme(mode) {
    const nextDark = mode === 'dark';
    applyDarkClass(nextDark);

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(STORAGE_KEY, nextDark ? 'dark' : 'light');
        } catch {
            // Abaikan jika penyimpanan lokal dibatasi browser.
        }
    }
}

export function toggleTheme() {
    setTheme(isDark.value ? 'light' : 'dark');
}

export function useTheme() {
    return {
        isDark,
        initTheme,
        setTheme,
        toggleTheme,
    };
}
