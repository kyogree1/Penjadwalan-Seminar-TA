<script setup lang="ts">
interface Props {
    suggestions: readonly string[];
    mode: 'compact' | 'fullscreen';
}

defineProps<Props>();

const emit = defineEmits<{
    (e: 'select-suggestion', label: string): void;
}>();
</script>

<template>
    <div
        class="mx-auto flex w-full max-w-[800px] flex-col items-center justify-center px-1 py-4"
        :class="mode === 'fullscreen' ? 'min-h-full py-8' : ''"
    >
        <div class="max-w-xl text-center">
            <h2
                class="text-[24px] leading-tight font-semibold text-slate-900 sm:text-[28px] dark:text-white"
                :class="mode === 'compact' ? 'text-[18px]!' : ''"
            >
                Ada yang bisa dibantu?
            </h2>
            <p
                class="mt-3 text-base leading-relaxed text-slate-600 dark:text-slate-300"
            >
                Pilih topik atau tulis pertanyaan. Periksa isi pesan sebelum
                mengirim.
            </p>
        </div>

        <div
            class="mt-5 grid w-full max-w-[800px] grid-cols-1 gap-2"
            :class="mode === 'fullscreen' ? 'md:grid-cols-2' : ''"
        >
            <button
                v-for="suggestion in suggestions"
                :key="suggestion"
                type="button"
                class="dark:bg-navy-surface min-h-11 cursor-pointer rounded-xl border border-slate-500 bg-white px-4 py-3 text-left text-base leading-relaxed text-slate-800 transition-colors hover:border-blue-600 hover:bg-slate-50 active:bg-slate-100 dark:border-slate-400 dark:text-slate-100 dark:hover:border-blue-400 dark:hover:bg-slate-800 dark:active:bg-slate-700"
                @click="emit('select-suggestion', suggestion)"
            >
                {{ suggestion }}
            </button>
        </div>
    </div>
</template>
