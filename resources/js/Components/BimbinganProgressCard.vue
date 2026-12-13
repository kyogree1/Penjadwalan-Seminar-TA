<script setup lang="ts">
import { computed } from 'vue';
import { CheckCircle2, Clock } from 'lucide-vue-next';

export interface SupervisorProgressItem {
    id: number;
    role: string;
    nama: string;
    sempro_count: number;
    sidang_count: number;
    current_count: number;
    sempro_met: boolean;
    sidang_met: boolean;
}

export interface BimbinganProgressData {
    required: number;
    has_supervisors: boolean;
    current_tahap: 'sempro' | 'sidang';
    sempro_selesai: boolean;
    supervisors: SupervisorProgressItem[];
    sempro_ready: boolean;
    sidang_ready: boolean;
}

interface Props {
    progress?: BimbinganProgressData | null;
    stage?: 'auto' | 'sempro' | 'sidang';
}

const props = withDefaults(defineProps<Props>(), {
    progress: null,
    stage: 'auto',
});

const effectiveStage = computed<'sempro' | 'sidang'>(() => {
    if (props.stage === 'sempro' || props.stage === 'sidang') {
        return props.stage;
    }
    return props.progress?.current_tahap ?? 'sempro';
});

const requiredCount = computed(() => props.progress?.required ?? 5);

const stageLabel = computed(() =>
    effectiveStage.value === 'sidang'
        ? 'Syarat Sidang TA (Pasca Seminar Proposal)'
        : 'Syarat Seminar Proposal',
);

const isStageReady = computed(() => {
    if (!props.progress) return false;
    return effectiveStage.value === 'sidang'
        ? props.progress.sidang_ready
        : props.progress.sempro_ready;
});

const getCount = (sup: SupervisorProgressItem) =>
    effectiveStage.value === 'sidang' ? sup.sidang_count : sup.sempro_count;

const isMet = (sup: SupervisorProgressItem) =>
    effectiveStage.value === 'sidang' ? sup.sidang_met : sup.sempro_met;

const getPercent = (sup: SupervisorProgressItem) =>
    Math.min(100, Math.round((getCount(sup) / requiredCount.value) * 100));
</script>

<template>
    <div
        v-if="progress && progress.has_supervisors"
        class="dark:bg-navy-surface rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs dark:border-slate-800"
    >
        <div
            class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 dark:border-slate-800"
        >
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                    Progress Bimbingan ({{ stageLabel }})
                </h3>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Minimal {{ requiredCount }}x bimbingan disetujui oleh
                    masing-masing dosen pembimbing.
                </p>
            </div>
            <span
                class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold"
                :class="
                    isStageReady
                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300'
                        : 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'
                "
            >
                <CheckCircle2 v-if="isStageReady" class="h-3.5 w-3.5" />
                <Clock v-else class="h-3.5 w-3.5" />
                {{ isStageReady ? 'Syarat Terpenuhi' : 'Belum Terpenuhi' }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div
                v-for="sup in progress.supervisors"
                :key="sup.id"
                class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 dark:border-slate-800 dark:bg-slate-900/50"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <span
                            class="text-[11px] font-bold tracking-wide text-slate-500 uppercase dark:text-slate-400"
                        >
                            {{ sup.role }}
                        </span>
                        <p
                            class="truncate text-xs font-bold text-slate-900 dark:text-white"
                            :title="sup.nama"
                        >
                            {{ sup.nama }}
                        </p>
                    </div>
                    <span
                        class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-bold"
                        :class="
                            isMet(sup)
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'
                                : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'
                        "
                    >
                        {{ getCount(sup) }} / {{ requiredCount }}
                    </span>
                </div>

                <div
                    class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                >
                    <div
                        class="h-full rounded-full transition-all duration-300"
                        :class="isMet(sup) ? 'bg-emerald-500' : 'bg-blue-600'"
                        :style="{ width: `${getPercent(sup)}%` }"
                    />
                </div>

                <p
                    class="mt-1.5 text-[11px]"
                    :class="
                        isMet(sup)
                            ? 'font-medium text-emerald-700 dark:text-emerald-400'
                            : 'text-slate-500 dark:text-slate-400'
                    "
                >
                    <template v-if="isMet(sup)">
                        Terpenuhi ({{ getCount(sup) }} kali disetujui)
                    </template>
                    <template v-else>
                        Kurang {{ requiredCount - getCount(sup) }}x bimbingan
                        lagi yang disetujui dosen
                    </template>
                </p>
            </div>
        </div>
    </div>
</template>
