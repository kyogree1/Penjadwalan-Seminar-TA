<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/Button.vue';
import type { ScheduleRecord } from '@/types/r2-read-contracts';

const props = defineProps<{
    schedule: Pick<ScheduleRecord, 'id' | 'peran_saya'>;
}>();

const open = ref(false);
const form = useForm({
    penjadwalan_id: props.schedule.id,
    jenis: 'pindah_jadwal' as 'pindah_jadwal' | 'ganti_penguji',
    alasan: '',
    catatan: '',
    tanggal_usulan: '',
    jam_mulai_usulan: '',
    jam_selesai_usulan: '',
});

const sessions = [
    ['08:00', '10:00'],
    ['10:20', '12:20'],
    ['13:15', '15:15'],
    ['16:10', '18:10'],
];
const pickSession = (event: Event) => {
    const [mulai, selesai] = sessions[
        Number((event.target as HTMLSelectElement).value)
    ] ?? ['', ''];
    form.jam_mulai_usulan = mulai;
    form.jam_selesai_usulan = selesai;
};

const submit = () => {
    if (form.processing) return;
    form.post('/pengajuan/reschedule', {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset(
                'alasan',
                'catatan',
                'tanggal_usulan',
                'jam_mulai_usulan',
                'jam_selesai_usulan',
            );
        },
    });
};
</script>

<template>
    <div :class="open ? 'basis-full' : ''">
        <Button v-if="!open" variant="outline" size="sm" @click="open = true">
            Saya berhalangan
        </Button>
        <form
            v-else
            class="space-y-3 rounded-xl border border-rose-200 bg-rose-50/40 p-4 dark:border-rose-900 dark:bg-rose-950/20"
            @submit.prevent="submit"
        >
            <fieldset class="space-y-1">
                <legend
                    class="mb-1 text-sm font-semibold text-slate-800 dark:text-slate-200"
                >
                    Yang Anda minta
                </legend>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="form.jenis"
                        type="radio"
                        value="pindah_jadwal"
                    />
                    Pindahkan jadwal ke waktu lain
                </label>
                <label
                    v-if="schedule.peran_saya === 'penguji'"
                    class="flex items-center gap-2 text-sm"
                >
                    <input
                        v-model="form.jenis"
                        type="radio"
                        value="ganti_penguji"
                    />
                    Carikan penguji pengganti, jadwal tetap
                </label>
            </fieldset>

            <label
                :for="`alasan-${schedule.id}`"
                class="block text-sm font-semibold text-slate-800 dark:text-slate-200"
                >Alasan</label
            >
            <input
                :id="`alasan-${schedule.id}`"
                v-model="form.alasan"
                type="text"
                required
                maxlength="255"
                placeholder="Contoh: dinas luar kota"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
            />

            <div
                v-if="form.jenis === 'pindah_jadwal'"
                class="grid gap-2 sm:grid-cols-3"
            >
                <label class="text-sm">
                    Usulan tanggal (opsional)
                    <input
                        v-model="form.tanggal_usulan"
                        type="date"
                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 dark:border-slate-700 dark:bg-slate-900"
                    />
                </label>
                <label class="text-sm sm:col-span-2">
                    Usulan sesi (opsional)
                    <select
                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2 py-1.5 dark:border-slate-700 dark:bg-slate-900"
                        @change="pickSession"
                    >
                        <option value="">Pilih sesi</option>
                        <option
                            v-for="([mulai, selesai], index) in sessions"
                            :key="mulai"
                            :value="index"
                        >
                            {{ mulai.replace(':', '.') }}–{{
                                selesai.replace(':', '.')
                            }}
                        </option>
                    </select>
                </label>
            </div>

            <label
                :for="`catatan-berhalangan-${schedule.id}`"
                class="block text-sm font-semibold text-slate-800 dark:text-slate-200"
                >Catatan untuk koordinator (opsional)</label
            >
            <textarea
                :id="`catatan-berhalangan-${schedule.id}`"
                v-model="form.catatan"
                rows="2"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-900"
            />

            <p
                v-for="message in form.errors"
                :key="message"
                role="alert"
                class="text-sm text-rose-700 dark:text-rose-300"
            >
                {{ message }}
            </p>

            <div class="flex gap-2">
                <Button
                    type="submit"
                    variant="danger"
                    size="sm"
                    :loading="form.processing"
                >
                    Kirim ke koordinator
                </Button>
                <Button
                    variant="ghost"
                    size="sm"
                    :disabled="form.processing"
                    @click="open = false"
                >
                    Batal
                </Button>
            </div>
        </form>
    </div>
</template>
