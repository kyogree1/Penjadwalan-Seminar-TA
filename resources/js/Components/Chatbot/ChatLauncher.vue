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
        class="fixed right-6 bottom-6 z-40 inline-flex h-14 w-14 cursor-pointer items-center justify-center rounded-full border border-transparent bg-blue-600 text-white shadow-lg transition-colors hover:bg-blue-700 active:bg-blue-800"
        aria-label="Butuh bantuan?"
        aria-controls="chatbot-panel"
        aria-expanded="false"
        title="Butuh bantuan?"
        :style="{
            right: 'max(1.5rem, env(safe-area-inset-right))',
            bottom: 'max(1.5rem, env(safe-area-inset-bottom))',
        }"
        @click="emit('open')"
    >
        <MessageCircle class="h-5 w-5 shrink-0" aria-hidden="true" />
    </button>
</template>
