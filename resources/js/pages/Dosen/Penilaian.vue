<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageHeaderBox from '@/Components/PageHeaderBox.vue';
import PenugasanCard from './Partials/PenugasanCard.vue';
import type { ScheduleRecord } from '@/types/r2-read-contracts';

const props = defineProps<{ dbJadwalUji: ScheduleRecord[] }>();
const page = usePage();
const tipe = computed(() =>
    new URLSearchParams(page.url.split('?')[1] ?? '').get('tipe'),
);
const schedules = computed(() =>
    (props.dbJadwalUji ?? []).filter(
        (exam) => !tipe.value || exam.tipe === tipe.value,
    ),
);
const title = computed(() =>
    tipe.value === 'sempro'
        ? 'Seminar Proposal'
        : tipe.value === 'sidang'
          ? 'Sidang Tugas Akhir'
          : 'Seminar & Sidang',
);
const feedback = computed(
    () => (page.props.flash ?? {}) as { success?: string; error?: string },
);
</script>

<template>
    <Head title="Penugasan Penilaian • SIPTA IF" />
    <div class="space-y-5">
        <PageHeaderBox
            :title="`Penugasan ${title}`"
            subtitle="Jadwal Anda sebagai pembimbing atau penguji. Penguji mengisi satu nilai 0–100; nilai akhir adalah rata-rata dua penguji."
        />

        <p
            v-if="feedback.success"
            role="status"
            class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200"
        >
            {{ feedback.success }}
        </p>
        <p
            v-if="feedback.error"
            role="alert"
            class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:bg-rose-950/40 dark:text-rose-200"
        >
            {{ feedback.error }}
        </p>

        <p
            v-if="!schedules.length"
            class="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:text-slate-400"
        >
            Belum ada penugasan {{ title.toLowerCase() }}. Jadwal muncul di sini
            setelah koordinator mempublikasikannya.
        </p>

        <PenugasanCard
            v-for="schedule in schedules"
            :key="schedule.id"
            :schedule="schedule"
        />
    </div>
</template>
