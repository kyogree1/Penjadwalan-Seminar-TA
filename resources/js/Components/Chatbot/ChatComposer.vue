<script setup lang="ts">
import { Send } from 'lucide-vue-next';
import { nextTick, ref, watch } from 'vue';

interface Props {
    modelValue: string;
    canSend: boolean;
    pending?: boolean;
    unavailable?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    pending: false,
    unavailable: false,
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'submit'): void;
}>();

const textareaRef = ref<HTMLTextAreaElement | null>(null);
const maxHeight = 128;

function resizeTextarea(element?: HTMLTextAreaElement) {
    const textarea = element ?? textareaRef.value;
    if (!textarea) return;

    textarea.style.height = 'auto';
    const height = Math.min(Math.max(textarea.scrollHeight, 44), maxHeight);
    textarea.style.height = `${height}px`;
    textarea.style.overflowY =
        textarea.scrollHeight > maxHeight ? 'auto' : 'hidden';
}

function updateValue(event: Event) {
    const textarea = event.target as HTMLTextAreaElement;
    emit('update:modelValue', textarea.value);
    resizeTextarea(textarea);
}

function submit() {
    if (!props.canSend || props.pending || props.unavailable) return;
    emit('submit');
}

function onKeydown(event: KeyboardEvent) {
    if (event.key !== 'Enter' || event.shiftKey) return;
    if (event.isComposing || event.keyCode === 229) return;
    if (!props.canSend) return;

    event.preventDefault();
    if (event.repeat) return;
    if (props.pending || props.unavailable) return;
    emit('submit');
}

watch(
    () => props.modelValue,
    async () => {
        await nextTick();
        resizeTextarea();
    },
    { immediate: true },
);

function focus() {
    textareaRef.value?.focus();
}

defineExpose({ focus });
</script>

<template>
    <form class="shrink-0" @submit.prevent="submit">
        <label for="chatbot-composer" class="sr-only">
            Pesan untuk Asisten SIPTA
        </label>
        <div
            class="dark:bg-navy-surface flex items-end gap-1.5 rounded-2xl border border-slate-400 bg-white p-1.5 transition-colors focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#1d4ed8] dark:border-slate-400 dark:focus-within:outline-[#93c5fd]"
        >
            <textarea
                id="chatbot-composer"
                ref="textareaRef"
                name="message"
                :value="modelValue"
                rows="1"
                class="max-h-32 min-h-11 min-w-0 flex-1 resize-none border-0 bg-transparent px-3 py-2 text-base leading-relaxed text-slate-900 placeholder:text-slate-600 focus-visible:outline-hidden! dark:text-slate-100 dark:placeholder:text-slate-300"
                placeholder="Tulis pertanyaan Anda"
                autocomplete="off"
                aria-describedby="chatbot-status"
                @input="updateValue"
                @keydown="onKeydown"
            />
            <button
                type="submit"
                class="inline-flex min-h-11 min-w-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-blue-600 px-3 py-2 text-sm font-semibold text-white transition-colors hover:bg-blue-700 active:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500 disabled:hover:bg-slate-100 dark:disabled:bg-slate-800 dark:disabled:text-slate-500 dark:disabled:hover:bg-slate-800"
                :disabled="!canSend"
            >
                <Send class="h-4 w-4 shrink-0" aria-hidden="true" />
                <span>Kirim</span>
            </button>
        </div>
    </form>
</template>
