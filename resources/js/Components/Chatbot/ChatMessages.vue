<script lang="ts">
import type { ChatMessage } from '@/types/chatbot';

// Mode switches recreate this component, so its setup state dies with the
// instance; keep the reading position at module scope instead.
let savedTranscript: {
    messages: readonly ChatMessage[];
    scrollTop: number;
} | null = null;
</script>

<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface Props {
    messages: readonly ChatMessage[];
}

const props = defineProps<Props>();

const scrollContainer = ref<HTMLElement | null>(null);
let isNearBottom = true;

function saveTranscriptPosition() {
    const element = scrollContainer.value;
    if (element && props.messages.length > 0) {
        savedTranscript = {
            messages: props.messages,
            scrollTop: element.scrollTop,
        };
        return;
    }
    savedTranscript = null;
}

function updateScrollPosition() {
    const element = scrollContainer.value;
    if (!element) return;

    const remaining =
        element.scrollHeight - element.scrollTop - element.clientHeight;
    isNearBottom = remaining < 96;
}

async function scrollToBottom() {
    await nextTick();
    const element = scrollContainer.value;
    if (!element) return;

    element.scrollTop = element.scrollHeight;
    isNearBottom = true;
}

watch(
    () => props.messages.length,
    async (length, previousLength) => {
        if (length <= (previousLength ?? 0)) return;
        if (!isNearBottom) return;
        await scrollToBottom();
    },
);

onMounted(() => {
    const element = scrollContainer.value;
    if (
        element &&
        savedTranscript &&
        savedTranscript.messages === props.messages
    ) {
        element.scrollTop = savedTranscript.scrollTop;
    }
    updateScrollPosition();
});

onBeforeUnmount(saveTranscriptPosition);
</script>

<template>
    <div
        ref="scrollContainer"
        class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-4"
        @scroll="updateScrollPosition"
    >
        <ol class="mx-auto flex w-full max-w-[800px] flex-col gap-4">
            <li
                v-for="message in messages"
                :key="message.id"
                class="flex min-w-0"
                :class="
                    message.sender === 'user' ? 'justify-end' : 'justify-start'
                "
            >
                <article
                    class="max-w-[85%] min-w-0 rounded-2xl px-4 py-3 text-base leading-relaxed"
                    :class="
                        message.sender === 'user'
                            ? 'rounded-br-md bg-blue-600 text-white'
                            : 'dark:bg-navy-surface rounded-bl-md border border-slate-200 bg-slate-50 text-slate-900 dark:border-slate-800 dark:text-slate-100'
                    "
                >
                    <p
                        class="mb-1 text-xs font-semibold"
                        :class="
                            message.sender === 'user'
                                ? 'text-white'
                                : 'text-slate-600 dark:text-slate-300'
                        "
                    >
                        {{
                            message.sender === 'user' ? 'Anda' : 'Asisten SIPTA'
                        }}
                    </p>
                    <p class="[overflow-wrap:anywhere] whitespace-pre-wrap">
                        {{ message.text }}
                    </p>
                </article>
            </li>
        </ol>
    </div>
</template>
