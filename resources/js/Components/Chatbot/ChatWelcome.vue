<script setup lang="ts">
import {
    BookOpen,
    CalendarClock,
    CalendarDays,
    CalendarPlus,
    CalendarRange,
    CircleCheckBig,
    CircleHelp,
    ClipboardCheck,
    FileCheck,
    FileSearch,
    FileSpreadsheet,
    ListChecks,
    NotebookPen,
    Users,
} from 'lucide-vue-next';
import type { Component } from 'vue';

interface Props {
    suggestions: readonly string[];
    mode: 'compact' | 'fullscreen';
}

defineProps<Props>();

const emit = defineEmits<{
    (e: 'select-suggestion', label: string): void;
}>();

const suggestionIcons: Record<string, Component> = {
    'Cara daftar Sempro': FileCheck,
    'Persyaratan Sidang TA': ListChecks,
    'Cara mengisi logbook': NotebookPen,
    'Informasi jadwal': CalendarDays,
    'Cara memberikan penilaian': ClipboardCheck,
    'Cara menyetujui logbook': CircleCheckBig,
    'Informasi jadwal ujian': CalendarClock,
    'Membuat periode': CalendarPlus,
    'Plotting jadwal': CalendarRange,
    'Meninjau pengajuan': FileSearch,
    'Verifikasi berkas': FileCheck,
    'Mengelola akun mahasiswa': Users,
    'Import data mahasiswa': FileSpreadsheet,
    'Cara menggunakan layanan': CircleHelp,
    'Panduan layanan': BookOpen,
};

function iconForSuggestion(label: string): Component {
    return suggestionIcons[label] ?? CircleHelp;
}
</script>

<template>
    <div
        class="mx-auto flex w-full max-w-[800px] flex-col items-center justify-center px-1"
        :class="mode === 'fullscreen' ? 'min-h-full py-8' : 'py-3'"
    >
        <div class="max-w-xl text-center">
            <h2
                class="text-[24px] leading-tight font-semibold text-slate-900 sm:text-[28px] dark:text-white"
                :class="mode === 'compact' ? 'text-[18px]!' : ''"
            >
                Ada yang bisa dibantu?
            </h2>
            <p
                class="mt-2 text-base leading-relaxed text-slate-600 dark:text-slate-300"
            >
                Tanyakan seputar Tugas Akhir dan layanan akademik.
            </p>
        </div>

        <div
            class="mt-4 grid w-full max-w-[800px] grid-cols-1 gap-2"
            :class="mode === 'fullscreen' ? 'md:grid-cols-2' : ''"
        >
            <button
                v-for="suggestion in suggestions"
                :key="suggestion"
                type="button"
                class="dark:bg-navy-surface flex min-h-12 cursor-pointer items-center gap-2 rounded-xl border border-slate-500 bg-white px-3 py-2 text-left text-base leading-relaxed text-slate-800 transition-colors hover:border-blue-600 hover:bg-slate-50 active:bg-slate-100 dark:border-slate-400 dark:text-slate-100 dark:hover:border-blue-400 dark:hover:bg-slate-800 dark:active:bg-slate-700"
                @click="emit('select-suggestion', suggestion)"
            >
                <component
                    :is="iconForSuggestion(suggestion)"
                    class="h-4 w-4 shrink-0 text-blue-600 dark:text-blue-400"
                    aria-hidden="true"
                />
                <span class="min-w-0 break-words">{{ suggestion }}</span>
            </button>
        </div>
    </div>
</template>
