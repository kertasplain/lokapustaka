<script setup>
import { computed, onMounted, ref, useAttrs } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    modelValue: [String, Number],
    uppercase: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:modelValue']);

const attrs = useAttrs();
const input = ref(null);

const shouldUppercase = computed(() => {
    if (!props.uppercase) {
        return false;
    }

    const type = String(attrs.type ?? 'text').toLowerCase();

    return ['text', 'search', 'tel'].includes(type);
});

const handleInput = (event) => {
    const el = event.target;
    let value = el.value;

    if (shouldUppercase.value && typeof value === 'string') {
        const start = el.selectionStart;
        const end = el.selectionEnd;
        const upper = value.toUpperCase();

        if (upper !== value) {
            el.value = upper;
            value = upper;

            try {
                if (start !== null && end !== null) {
                    el.setSelectionRange(start, end);
                }
            } catch {
                // Abaikan jika tipe input tidak mendukung setSelectionRange
            }
        }
    }

    emit('update:modelValue', value);
};

onMounted(() => {
    if (input.value?.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <input
        ref="input"
        v-bind="attrs"
        :class="[
            'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#1352B8] dark:focus:border-[#3B82F6] focus:ring-[#1352B8] dark:focus:ring-[#3B82F6] rounded-lg shadow-sm text-sm transition',
            shouldUppercase ? 'uppercase' : '',
            attrs.class,
        ]"
        :value="modelValue"
        @input="handleInput"
    >
</template>
