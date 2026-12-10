<script setup lang="ts">
import { MessageCircle } from 'lucide-vue-next';
import { ref } from 'vue';

const emit = defineEmits<{
    (e: 'open'): void;
}>();

const launcherRef = ref<HTMLButtonElement | null>(null);

function focus() {
    launcherRef.value?.focus();
}

defineExpose({ focus });
</script>

<template>
    <button
        ref="launcherRef"
        type="button"
        class="dark:bg-navy-surface fixed right-6 bottom-6 z-40 inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-800 shadow-lg transition-colors hover:border-blue-300 hover:bg-slate-50 active:bg-slate-100 dark:border-slate-800 dark:text-slate-100 dark:hover:border-blue-800 dark:hover:bg-slate-800 dark:active:bg-slate-700"
        aria-controls="chatbot-panel"
        aria-expanded="false"
        :style="{
            right: 'max(1.5rem, env(safe-area-inset-right))',
            bottom: 'max(1.5rem, env(safe-area-inset-bottom))',
        }"
        @click="emit('open')"
    >
        <MessageCircle
            class="h-5 w-5 shrink-0 text-blue-600"
            aria-hidden="true"
        />
        <span>Butuh bantuan?</span>
    </button>
</template>
