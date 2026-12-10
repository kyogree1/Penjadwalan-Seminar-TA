<script setup lang="ts">
import { Send } from 'lucide-vue-next';
import { ref } from 'vue';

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

function updateValue(event: Event) {
    emit('update:modelValue', (event.target as HTMLTextAreaElement).value);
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

function focus() {
    textareaRef.value?.focus();
}

defineExpose({ focus });
</script>

<template>
    <form class="shrink-0" @submit.prevent="submit">
        <label
            for="chatbot-composer"
            class="mb-2 block text-sm font-semibold text-slate-800 dark:text-slate-100"
        >
            Pesan untuk Asisten SIPTA
        </label>
        <div class="flex items-end gap-2">
            <textarea
                id="chatbot-composer"
                ref="textareaRef"
                name="message"
                :value="modelValue"
                rows="3"
                class="dark:bg-navy-surface max-h-40 min-h-12 min-w-0 flex-1 resize-y rounded-xl border border-slate-500 bg-white px-3 py-2.5 text-base leading-relaxed text-slate-900 placeholder:text-slate-600 focus:border-blue-600 dark:border-slate-400 dark:text-slate-100 dark:placeholder:text-slate-300 dark:focus:border-blue-400"
                placeholder="Tulis pertanyaan Anda"
                autocomplete="off"
                aria-describedby="chatbot-status chatbot-composer-help"
                @input="updateValue"
                @keydown="onKeydown"
            />
            <button
                type="submit"
                class="inline-flex min-h-11 min-w-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-blue-600 px-3 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 active:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="!canSend"
            >
                <Send class="h-4 w-4 shrink-0" aria-hidden="true" />
                <span>Kirim</span>
            </button>
        </div>
        <p
            id="chatbot-composer-help"
            class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300"
        >
            Enter untuk kirim saat tersedia, Shift+Enter untuk baris baru.
        </p>
    </form>
</template>
