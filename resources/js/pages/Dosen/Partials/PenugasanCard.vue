<script setup lang="ts">
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { FileText } from 'lucide-vue-next';
import Button from '@/Components/Button.vue';
import BerhalanganForm from '@/Components/BerhalanganForm.vue';
import type { ScheduleRecord } from '@/types/r2-read-contracts';

const props = defineProps<{ schedule: ScheduleRecord }>();

const date = computed(() =>
    props.schedule.tanggal
        ? new Date(`${props.schedule.tanggal.slice(0, 10)}T00:00:00`)
        : null,
);
const day = computed(() => date.value?.getDate() ?? '–');
const month = computed(
    () => date.value?.toLocaleDateString('id-ID', { month: 'short' }) ?? '',
);
const fullDate = computed(
    () =>
        date.value?.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric',
        }) ?? 'Tanggal belum ditentukan',
);
const time = (value: string) => value?.slice(0, 5).replace(':', '.') ?? '';
const isPast = computed(
    () => !!date.value && date.value < new Date(new Date().toDateString()),
);

const statusStyle: Record<string, string> = {
    terpublikasi:
        'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-900',
    selesai:
        'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-700',
    draft: 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:ring-amber-900',
    dibatalkan:
        'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:ring-rose-900',
};
const statusLabel: Record<string, string> = {
    terpublikasi: 'Terpublikasi',
    selesai: 'Selesai',
    draft: 'Draft',
    dibatalkan: 'Dibatalkan',
};
const absenceStatus = {
    menunggu: 'Menunggu keputusan koordinator',
    disetujui: 'Disetujui',
    ditolak: 'Ditolak',
} as const;

const grading = ref(false);
const form = useForm({ nilai: null as number | null, catatan: '' });
const submit = () => {
    if (form.processing || !props.schedule.dapat_menilai) return;
    form.post(`/dosen/penilaian/${props.schedule.id}`, {
        preserveScroll: true,
        onSuccess: () => (grading.value = false),
    });
};
</script>

<template>
    <article
        class="dark:bg-navy-surface flex gap-4 rounded-2xl border border-slate-200/80 bg-white p-4 sm:gap-5 sm:p-5 dark:border-slate-800/80"
    >
        <div
            class="flex h-16 w-14 shrink-0 flex-col items-center justify-center rounded-xl border sm:h-20 sm:w-16"
            :class="
                isPast
                    ? 'border-slate-200 bg-slate-50 text-slate-400 dark:border-slate-800 dark:bg-slate-900'
                    : 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/40 dark:text-blue-300'
            "
            :aria-label="fullDate"
        >
            <span class="text-2xl leading-none font-bold sm:text-3xl">{{
                day
            }}</span>
            <span class="mt-1 text-xs font-semibold">{{ month }}</span>
        </div>

        <div class="min-w-0 flex-1 space-y-3">
            <header class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <h2
                        class="truncate text-base font-bold text-slate-900 dark:text-white"
                    >
                        {{
                            schedule.mahasiswa?.name ??
                            'Mahasiswa belum tersedia'
                        }}
                    </h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        NIM {{ schedule.mahasiswa?.nim_nip ?? '–' }} ·
                        {{
                            schedule.tipe === 'sempro'
                                ? 'Seminar Proposal'
                                : 'Sidang TA'
                        }}
                    </p>
                </div>
                <span
                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1"
                    :class="statusStyle[schedule.status] ?? statusStyle.selesai"
                >
                    {{ statusLabel[schedule.status] ?? schedule.status }}
                </span>
            </header>

            <dl
                class="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-4"
            >
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">Waktu</dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100">
                        {{ fullDate }}, {{ time(schedule.jam_mulai) }}–{{
                            time(schedule.jam_selesai)
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">
                        Ruangan / Lokasi
                    </dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100">
                        {{
                            schedule.link_online ||
                            (schedule.mode === 'online'
                                ? 'Online (Tautan menyusul)'
                                : 'Ruang Ujian Informatika')
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">
                        Peran Anda
                    </dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100">
                        {{
                            schedule.peran_saya === 'penguji'
                                ? 'Penguji'
                                : 'Pembimbing'
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-500 dark:text-slate-400">
                        Penilaian
                    </dt>
                    <dd class="font-medium text-slate-900 dark:text-slate-100">
                        <template v-if="schedule.nilai_akhir != null"
                            >Nilai akhir {{ schedule.nilai_akhir }}</template
                        >
                        <template v-else
                            >{{ schedule.jumlah_penilaian ?? 0 }} dari 2
                            penguji</template
                        >
                    </dd>
                </div>
            </dl>

            <div
                v-if="schedule.penilaian_penguji?.length"
                class="space-y-1.5 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 text-sm dark:border-slate-800 dark:bg-slate-900/50"
            >
                <p
                    class="text-xs font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400"
                >
                    Rincian Nilai Kedua Penguji
                </p>
                <div
                    v-for="item in schedule.penilaian_penguji"
                    :key="item.dosen_id"
                    class="flex flex-wrap items-baseline justify-between gap-2 text-xs text-slate-700 dark:text-slate-200"
                >
                    <div class="min-w-0">
                        <span class="font-semibold">{{ item.peran }}</span>
                        <span class="text-slate-500 dark:text-slate-400">
                            · {{ item.nama
                            }}<template v-if="item.is_saya"> (Anda)</template>
                        </span>
                        <p
                            v-if="item.catatan"
                            class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400"
                        >
                            Catatan: {{ item.catatan }}
                        </p>
                    </div>
                    <span
                        class="shrink-0 rounded-md bg-blue-50 px-2 py-0.5 font-bold text-blue-700 tabular-nums dark:bg-blue-950/60 dark:text-blue-300"
                    >
                        {{ item.nilai }}
                    </span>
                </div>
            </div>
            <p
                v-else-if="schedule.penilaian_saya"
                class="text-sm text-slate-600 dark:text-slate-300"
            >
                Nilai Anda: <strong>{{ schedule.penilaian_saya.nilai }}</strong>
                <template v-if="schedule.penilaian_saya.catatan">
                    — {{ schedule.penilaian_saya.catatan }}</template
                >
            </p>
            <p
                v-else-if="schedule.peran_saya !== 'penguji'"
                class="text-sm text-slate-500 dark:text-slate-400"
            >
                Nilai diisi oleh kedua penguji.
            </p>

            <p
                v-if="schedule.pengajuan_berhalangan"
                class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800 dark:bg-rose-950/40 dark:text-rose-200"
            >
                Pengajuan berhalangan ({{
                    schedule.pengajuan_berhalangan.jenis === 'ganti_penguji'
                        ? 'penguji pengganti'
                        : 'pindah jadwal'
                }}): {{ absenceStatus[schedule.pengajuan_berhalangan.status]
                }}<template
                    v-if="schedule.pengajuan_berhalangan.catatan_kaprodi"
                    >. Catatan:
                    {{
                        schedule.pengajuan_berhalangan.catatan_kaprodi
                    }}</template
                >
            </p>

            <div
                v-if="schedule.documents?.length"
                class="flex flex-wrap gap-x-4 gap-y-1"
            >
                <a
                    v-for="document in schedule.documents"
                    :key="document.url"
                    :href="document.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:underline dark:text-blue-400"
                >
                    <FileText class="h-4 w-4" /> {{ document.label }}
                </a>
            </div>

            <div class="flex flex-wrap items-start gap-2 pt-1">
                <Button
                    v-if="schedule.dapat_menilai && !grading"
                    size="sm"
                    @click="grading = true"
                >
                    Isi nilai
                </Button>
                <BerhalanganForm
                    v-if="
                        schedule.status === 'terpublikasi' &&
                        schedule.pengajuan_berhalangan?.status !== 'menunggu' &&
                        !grading
                    "
                    :key="`berhalangan-${schedule.id}-${schedule.pengajuan_berhalangan?.status ?? 'baru'}`"
                    :schedule="schedule"
                />
            </div>

            <form
                v-if="grading && schedule.dapat_menilai"
                class="space-y-3 rounded-xl border border-blue-200 bg-blue-50/40 p-4 dark:border-blue-900 dark:bg-blue-950/20"
                @submit.prevent="submit"
            >
                <div class="grid gap-3 sm:grid-cols-[10rem_1fr]">
                    <label
                        class="text-sm font-semibold text-slate-800 dark:text-slate-200"
                    >
                        Nilai (0–100)
                        <input
                            v-model.number="form.nilai"
                            type="number"
                            min="0"
                            max="100"
                            step="0.01"
                            required
                            :disabled="form.processing"
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-900"
                        />
                    </label>
                    <label
                        class="text-sm font-semibold text-slate-800 dark:text-slate-200"
                    >
                        Catatan penguji
                        <textarea
                            v-model="form.catatan"
                            rows="2"
                            :disabled="form.processing"
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-900"
                        />
                    </label>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Nilai tidak bisa diubah setelah disimpan.
                </p>
                <p
                    v-for="message in form.errors"
                    :key="message"
                    role="alert"
                    class="text-sm text-rose-700 dark:text-rose-300"
                >
                    {{ message }}
                </p>
                <div class="flex gap-2">
                    <Button type="submit" size="sm" :loading="form.processing"
                        >Simpan nilai</Button
                    >
                    <Button
                        variant="ghost"
                        size="sm"
                        :disabled="form.processing"
                        @click="grading = false"
                        >Batal</Button
                    >
                </div>
            </form>
        </div>
    </article>
</template>
