<script setup lang="ts">
import { computed } from 'vue';
import type { AvailabilityWindow } from '@/types/kaprodi-dosen';

const props = withDefaults(
    defineProps<{
        modelValue: AvailabilityWindow[] | null | undefined;
        disabled?: boolean;
    }>(),
    {
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: AvailabilityWindow[] | null): void;
}>();

const days = [
    { hari: 1, label: 'Senin' },
    { hari: 2, label: 'Selasa' },
    { hari: 3, label: 'Rabu' },
    { hari: 4, label: 'Kamis' },
    { hari: 5, label: 'Jumat' },
];

const sessions = [
    { jam_mulai: '08:00:00', jam_selesai: '10:00:00', label: '08:00–10:00' },
    { jam_mulai: '10:20:00', jam_selesai: '12:20:00', label: '10:20–12:20' },
    { jam_mulai: '13:15:00', jam_selesai: '15:15:00', label: '13:15–15:15' },
    { jam_mulai: '16:10:00', jam_selesai: '18:10:00', label: '16:10–18:10' },
];

const isCustom = computed(() => Array.isArray(props.modelValue));
const allSlots = (): AvailabilityWindow[] =>
    days.flatMap((d) =>
        sessions.map((s) => ({
            hari: d.hari,
            jam_mulai: s.jam_mulai,
            jam_selesai: s.jam_selesai,
        })),
    );

const isSelected = (hari: number, jamMulai: string): boolean => {
    if (!Array.isArray(props.modelValue)) return true;
    return props.modelValue.some(
        (w) =>
            w.hari === hari && w.jam_mulai.slice(0, 5) === jamMulai.slice(0, 5),
    );
};

const setMode = (custom: boolean) => {
    if (props.disabled) return;
    emit('update:modelValue', custom ? allSlots() : null);
};

const toggleCell = (hari: number, jamMulai: string, jamSelesai: string) => {
    if (props.disabled) return;
    const current = Array.isArray(props.modelValue)
        ? [...props.modelValue]
        : allSlots();
    const existsIdx = current.findIndex(
        (w) =>
            w.hari === hari && w.jam_mulai.slice(0, 5) === jamMulai.slice(0, 5),
    );
    if (existsIdx >= 0) {
        current.splice(existsIdx, 1);
    } else {
        current.push({ hari, jam_mulai: jamMulai, jam_selesai: jamSelesai });
    }
    emit('update:modelValue', current);
};
</script>

<template>
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    :disabled="disabled"
                    class="cursor-pointer rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors disabled:opacity-50"
                    :class="
                        !isCustom
                            ? 'border-blue-600 bg-blue-50 text-blue-700 dark:border-blue-500 dark:bg-blue-950/60 dark:text-blue-300'
                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'
                    "
                    @click="setMode(false)"
                >
                    Semua Slot (Default)
                </button>
                <button
                    type="button"
                    :disabled="disabled"
                    class="cursor-pointer rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition-colors disabled:opacity-50"
                    :class="
                        isCustom
                            ? 'border-blue-600 bg-blue-50 text-blue-700 dark:border-blue-500 dark:bg-blue-950/60 dark:text-blue-300'
                            : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'
                    "
                    @click="setMode(true)"
                >
                    Atur Jadwal Tersedia (GA)
                </button>
            </div>
            <div v-if="isCustom" class="flex items-center gap-2 text-[11px]">
                <button
                    type="button"
                    :disabled="disabled"
                    class="cursor-pointer font-semibold text-blue-600 hover:underline dark:text-blue-400"
                    @click="emit('update:modelValue', allSlots())"
                >
                    Pilih Semua
                </button>
                <span class="text-slate-300">|</span>
                <button
                    type="button"
                    :disabled="disabled"
                    class="cursor-pointer font-semibold text-rose-600 hover:underline dark:text-rose-400"
                    @click="emit('update:modelValue', [])"
                >
                    Kosongkan
                </button>
            </div>
        </div>

        <p
            v-if="!isCustom"
            class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3 py-2 text-[11px] text-slate-500 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400"
        >
            Dosen dianggap tersedia di seluruh slot periode GA. Pilih
            <strong>Atur Jadwal Tersedia (GA)</strong> untuk menandai jam
            mengajar atau hari berhalangan.
        </p>

        <div
            v-else
            class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800"
        >
            <table class="w-full text-center text-[11px]">
                <thead
                    class="border-b border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300"
                >
                    <tr>
                        <th class="px-2.5 py-2 text-left font-semibold">
                            Sesi
                        </th>
                        <th
                            v-for="d in days"
                            :key="d.hari"
                            class="px-2 py-2 font-semibold"
                        >
                            {{ d.label }}
                        </th>
                    </tr>
                </thead>
                <tbody
                    class="divide-y divide-slate-100 dark:divide-slate-800/70"
                >
                    <tr v-for="s in sessions" :key="s.jam_mulai">
                        <td
                            class="px-2.5 py-1.5 text-left font-mono text-[10px] font-semibold whitespace-nowrap text-slate-700 dark:text-slate-300"
                        >
                            {{ s.label }}
                        </td>
                        <td
                            v-for="d in days"
                            :key="`${d.hari}-${s.jam_mulai}`"
                            class="px-1.5 py-1.5"
                        >
                            <button
                                type="button"
                                :disabled="disabled"
                                :aria-pressed="isSelected(d.hari, s.jam_mulai)"
                                class="w-full cursor-pointer rounded-md border px-1.5 py-1 text-[10px] font-bold transition-colors disabled:opacity-50"
                                :class="
                                    isSelected(d.hari, s.jam_mulai)
                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                                        : 'border-rose-200 bg-rose-50/70 text-rose-600 line-through dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-400'
                                "
                                @click="
                                    toggleCell(
                                        d.hari,
                                        s.jam_mulai,
                                        s.jam_selesai,
                                    )
                                "
                            >
                                {{
                                    isSelected(d.hari, s.jam_mulai)
                                        ? 'Bisa'
                                        : 'Tutup'
                                }}
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
