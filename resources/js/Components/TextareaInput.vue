<script setup>
import { onMounted, ref, useAttrs } from 'vue';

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
const textarea = ref(null);

const handleInput = (event) => {
    const el = event.target;
    let value = el.value;

    if (props.uppercase && typeof value === 'string') {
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
                // Abaikan jika browser tidak mendukung setSelectionRange
            }
        }
    }

    emit('update:modelValue', value);
};

onMounted(() => {
    if (textarea.value?.hasAttribute('autofocus')) {
        textarea.value.focus();
    }
});

defineExpose({ focus: () => textarea.value?.focus() });
</script>

<template>
    <textarea
        ref="textarea"
        v-bind="attrs"
        :class="[
            'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder-slate-400 focus:border-[#1352B8] dark:focus:border-[#3B82F6] focus:ring-[#1352B8] dark:focus:ring-[#3B82F6] rounded-lg shadow-sm text-sm transition',
            props.uppercase ? 'uppercase' : '',
            attrs.class,
        ]"
        :value="modelValue"
        @input="handleInput"
    />
</template>
