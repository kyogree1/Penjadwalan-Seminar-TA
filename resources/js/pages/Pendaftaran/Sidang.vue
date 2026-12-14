<script setup lang="ts">
import BerhalanganForm from '@/Components/BerhalanganForm.vue';
import type { Auth } from '@/types/auth';
import { computed, nextTick, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { AlertCircle } from 'lucide-vue-next';

import BimbinganProgressCard, {
    type BimbinganProgressData,
} from '@/Components/BimbinganProgressCard.vue';
import CollapsibleCard from '@/Components/CollapsibleCard.vue';
import DosenTeamSection from '@/Components/DosenTeamSection.vue';
import TemplateDownloadCard from '@/Components/TemplateDownloadCard.vue';
import PageHeaderBox from '@/Components/PageHeaderBox.vue';
import ProfileHeaderCard from '@/Components/ProfileHeaderCard.vue';
import RiwayatTimelineCard from '@/Components/RiwayatTimelineCard.vue';

interface Props {
    sidang?: {
        id?: number;
        judul_ta?: string;
        lokasi_mitra?: string;
        skor_iaet?: number | string | null;
        status?: string;
        status_akademik?: string | null;
        diverifikasi_tendik_at?: string | null;
        skor_iaet_file?: string;
        draft_laporan_file?: string;
        turnitin_file?: string;
        created_at?: string;
        catatan?: string | null;
        catatan_kaprodi?: string | null;
    } | null;
    defaultJudul?: string | null;
    pembimbingList?: Array<{
        nama: string;
        role: string;
        variant?: 'rose' | 'blue' | 'indigo' | 'emerald';
    }>;
    pengujiList?: Array<{
        nama: string;
        role: string;
        variant?: 'rose' | 'blue' | 'indigo' | 'emerald';
    }>;
    pelaksanaan?: {
        tanggal?: string | null;
        jam?: string | null;
        ruangan?: string | null;
        mode?: string | null;
        status?: string | null;
        nilai_akhir?: number | null;
        catatan?: string | null;
        id?: number;
        reschedule?: {
            status: 'menunggu' | 'disetujui' | 'ditolak';
            catatan_kaprodi: string | null;
        } | null;
    } | null;
    bimbinganProgress?: BimbinganProgressData | null;
}

const props = defineProps<Props>();
const bimbinganBlocked = computed(
    () =>
        !props.sidang &&
        Boolean(props.bimbinganProgress?.has_supervisors) &&
        !props.bimbinganProgress?.sidang_ready,
);
const feedback = computed(
    () => (page.props.flash as { success?: string; error?: string }) ?? {},
);

const page = usePage();
const authUser = computed(() => (page.props.auth as Auth | undefined)?.user);
const studentName = computed(() => authUser.value?.name ?? '');
const studentNim = computed(
    () => authUser.value?.nim_nip ?? 'NIM belum tersedia',
);
const studentAngkatan = computed(() => {
    if (authUser.value?.angkatan) return String(authUser.value.angkatan);
    const nim = authUser.value?.nim_nip;
    return typeof nim === 'string' && /^\d{4}/.test(nim)
        ? `20${nim.slice(2, 4)}`
        : 'Angkatan belum tersedia';
});
const studentProdi = computed(() => authUser.value?.prodi || 'Informatika');
const studentInitials = computed(() => {
    if (!authUser.value?.name) return '';
    return authUser.value.name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w: string) => w[0]?.toUpperCase())
        .join('');
});

const form = useForm({
    judul_ta: props.sidang?.judul_ta || props.defaultJudul || '',
    skor_iaet: (props.sidang?.skor_iaet ?? '') as number | string,
    lokasi_mitra: props.sidang?.lokasi_mitra || '',
    draft_laporan_file: null as File | null,
    turnitin_file: null as File | null,
});

watch(
    () => [props.sidang, props.defaultJudul] as const,
    ([record, title]) => {
        form.judul_ta = record?.judul_ta ?? title ?? '';
        form.skor_iaet = record?.skor_iaet ?? '';
        form.lokasi_mitra = record?.lokasi_mitra ?? '';
    },
);
const statusSidangConfig = computed(() => {
    if (!props.sidang) {
        return {
            label: 'Belum Isi Formulir',
            bg: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200',
        };
    }
    if (
        !['terjadwal', 'selesai'].includes(props.sidang.status ?? '') &&
        (props.sidang.status === 'ditolak' ||
            props.sidang.status_akademik === 'ditolak')
    ) {
        return {
            label: 'Ditolak',
            bg: 'bg-rose-600 text-white',
        };
    }
    if (
        !['terjadwal', 'selesai'].includes(props.sidang.status ?? '') &&
        props.sidang.status_akademik === 'revisi'
    ) {
        return {
            label: 'Perlu Revisi',
            bg: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
        };
    }
    switch (props.sidang.status) {
        case 'menunggu':
            if (props.sidang.status_akademik === 'disetujui') {
                return {
                    label: 'Berkas Diverifikasi',
                    bg: 'bg-blue-600 text-white',
                };
            }
            return {
                label: 'Menunggu Validasi',
                bg: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
            };
        case 'verifikasi_tendik':
            return {
                label: 'Berkas Diverifikasi',
                bg: 'bg-blue-600 text-white',
            };
        case 'terjadwal':
            return {
                label: 'Jadwal Telah Ditetapkan',
                bg: 'bg-emerald-600 text-white',
            };
        case 'selesai':
            return { label: 'Sidang Selesai', bg: 'bg-emerald-700 text-white' };
        case 'ditolak':
            return {
                label: 'Ditolak',
                bg: 'bg-rose-600 text-white',
            };
        default:
            return {
                label: 'Diajukan',
                bg: 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
            };
    }
});

const validatorActorLabel = computed(() => {
    const byTendik = Boolean(props.sidang?.diverifikasi_tendik_at);
    const byKoor = props.sidang?.status_akademik === 'disetujui';
    if (byTendik && byKoor) return 'Tendik & Kaprodi';
    if (byTendik) return 'Tendik';
    if (byKoor) return 'Kaprodi';
    return null;
});

const riwayatItems = computed(() => {
    if (!props.sidang) return [];
    return [
        {
            title: 'Pendaftaran Sidang Diajukan',
            subtitle: props.sidang.judul_ta,
            date: props.sidang.created_at
                ? new Date(props.sidang.created_at).toLocaleDateString(
                      'id-ID',
                      { day: 'numeric', month: 'short', year: 'numeric' },
                  )
                : 'Baru saja',
        },
    ];
});

const riwayatPelaksanaanSidang = computed(() => {
    if (!props.pelaksanaan) return [];
    const items = [];
    if (props.pelaksanaan.tanggal) {
        items.push({
            title: `Jadwal Sidang Tugas Akhir (${props.pelaksanaan.mode || 'Offline'})`,
            subtitle: props.pelaksanaan.jam
                ? `Pukul ${props.pelaksanaan.jam} WITA`
                : 'Jadwal telah ditentukan',
            date: props.pelaksanaan.tanggal,
        });
    }
    if (
        props.pelaksanaan.nilai_akhir !== null &&
        props.pelaksanaan.nilai_akhir !== undefined
    ) {
        items.push({
            title: 'Hasil Sidang Tugas Akhir Selesai',
            subtitle: `Nilai Rata-rata: ${props.pelaksanaan.nilai_akhir}${props.pelaksanaan.catatan ? ` • Catatan: ${props.pelaksanaan.catatan}` : ''}`,
            date: props.pelaksanaan.tanggal || 'Selesai',
        });
    }
    return items;
});

const fileError = (file: File | null, limitMb = 10, hasExisting = false) => {
    if (!file) return hasExisting ? '' : 'Berkas wajib diunggah.';
    if (
        !/\.pdf$/i.test(file.name) ||
        (file.type && file.type !== 'application/pdf')
    )
        return 'Berkas harus berupa PDF.';
    if (file.size === 0) return 'Berkas tidak boleh kosong.';
    if (file.size > limitMb * 1024 * 1024)
        return `Ukuran berkas maksimal ${limitMb} MB.`;
    return '';
};
const validationErrors = computed(() => ({
    draft_laporan_file: fileError(
        form.draft_laporan_file,
        10,
        Boolean(props.sidang?.draft_laporan_file),
    ),
    turnitin_file: fileError(
        form.turnitin_file,
        5,
        Boolean(
            props.sidang?.turnitin_file || props.sidang?.status === 'ditolak',
        ),
    ),
    skor_iaet:
        form.skor_iaet === '' || form.skor_iaet === null
            ? 'Skor IAET wajib diisi.'
            : !Number.isFinite(Number(form.skor_iaet)) ||
                Number(form.skor_iaet) < 0 ||
                Number(form.skor_iaet) > 677
              ? 'Skor IAET harus berupa angka antara 0 hingga 677.'
              : '',
}));
const isFormValid = computed(() =>
    Object.values(validationErrors.value).every((error) => !error),
);
const errorAlertRef = ref<HTMLElement | null>(null);
const highlightErrorAlert = ref(false);

const triggerErrorScroll = async () => {
    highlightErrorAlert.value = true;
    await nextTick();
    errorAlertRef.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
    });
    window.setTimeout(() => {
        highlightErrorAlert.value = false;
    }, 3500);
};

const submitSidang = () => {
    if (form.processing) return;
    form.clearErrors();
    if (!isFormValid.value) {
        for (const field of [
            'draft_laporan_file',
            'turnitin_file',
            'skor_iaet',
        ] as const) {
            if (validationErrors.value[field])
                form.setError(field, validationErrors.value[field]);
        }
        void triggerErrorScroll();
        return;
    }
    if (
        form.skor_iaet === '' ||
        form.skor_iaet === null ||
        !Number.isFinite(Number(form.skor_iaet)) ||
        Number(form.skor_iaet) < 0 ||
        Number(form.skor_iaet) > 677
    ) {
        form.setError(
            'skor_iaet',
            form.skor_iaet === '' || form.skor_iaet === null
                ? 'Skor IAET wajib diisi.'
                : 'Skor IAET harus berupa angka antara 0 hingga 677.',
        );
        void triggerErrorScroll();
        return;
    }
    form.post('/pendaftaran/sidang', {
        forceFormData: true,
        preserveScroll: true,
        onError: () => {
            void triggerErrorScroll();
        },
    });
};
</script>

<template>
    <Head title="Sidang Tugas Akhir - SIPTA IF" />

    <div class="mx-auto max-w-7xl space-y-6">
        <p
            v-if="feedback.success"
            role="status"
            class="text-sm text-emerald-700"
        >
            {{ feedback.success }}
        </p>
        <p v-if="feedback.error" role="alert" class="text-sm text-rose-700">
            {{ feedback.error }}
        </p>
        <!-- 1. Header Box (Reusable Component) -->
        <PageHeaderBox title="Sidang Tugas Akhir" />

        <!-- 2. Profile Card (Reusable Component) -->
        <ProfileHeaderCard
            :name="studentName"
            :nim="studentNim"
            :angkatan="studentAngkatan"
            :prodi="studentProdi"
            :avatar-initials="studentInitials"
        >
            <span
                class="mb-1 text-xs font-bold text-slate-500 dark:text-slate-400"
            >
                Status Sidang
            </span>
            <span
                class="rounded-xl px-4 py-2 text-xs font-bold shadow-2xs"
                :class="statusSidangConfig.bg"
            >
                {{ statusSidangConfig.label }}
            </span>
            <span
                v-if="validatorActorLabel"
                class="mt-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
            >
                Divalidasi oleh: {{ validatorActorLabel }}
            </span>
        </ProfileHeaderCard>

        <div
            v-if="
                props.sidang &&
                !['terjadwal', 'selesai'].includes(props.sidang.status ?? '') &&
                (props.sidang.status === 'ditolak' ||
                    props.sidang.status_akademik === 'ditolak' ||
                    props.sidang.status_akademik === 'revisi') &&
                (props.sidang.catatan || props.sidang.catatan_kaprodi)
            "
            role="alert"
            class="flex items-start gap-3 rounded-2xl border p-4 text-sm"
            :class="
                props.sidang.status === 'ditolak' ||
                props.sidang.status_akademik === 'ditolak'
                    ? 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200'
                    : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200'
            "
        >
            <AlertCircle class="mt-0.5 h-5 w-5 shrink-0" />
            <div>
                <p class="font-bold">
                    {{
                        props.sidang.status === 'ditolak' ||
                        props.sidang.status_akademik === 'ditolak'
                            ? 'Pendaftaran Ditolak — Silakan Perbaiki & Ajukan Ulang'
                            : 'Catatan Revisi Berkas'
                    }}
                </p>
                <p v-if="props.sidang.catatan" class="mt-1">
                    Tendik: {{ props.sidang.catatan }}
                </p>
                <p v-if="props.sidang.catatan_kaprodi" class="mt-1">
                    Kaprodi: {{ props.sidang.catatan_kaprodi }}
                </p>
            </div>
        </div>

        <!-- 3. Two Column Layout -->
        <div
            v-if="Object.keys(form.errors).length > 0"
            ref="errorAlertRef"
            role="alert"
            class="flex items-start gap-3 rounded-2xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 shadow-xs transition-all duration-300 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200"
            :class="{
                'ring-4 ring-rose-400/50 dark:ring-rose-500/40':
                    highlightErrorAlert,
            }"
        >
            <AlertCircle
                class="mt-0.5 h-5 w-5 shrink-0 text-rose-600 dark:text-rose-400"
            />
            <div class="space-y-1">
                <p class="font-bold">Pengajuan Gagal</p>
                <p v-for="(error, key) in form.errors" :key="key">
                    {{ error }}
                </p>
            </div>
        </div>
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <!-- Dosen Pembimbing & Penguji (Reusable Component) -->
                <DosenTeamSection
                    :pembimbing-list="props.pembimbingList ?? []"
                    :penguji-list="props.pengujiList ?? []"
                />

                <BimbinganProgressCard
                    :progress="props.bimbinganProgress"
                    stage="sidang"
                />

                <TemplateDownloadCard
                    :templates="[
                        { label: 'Lembar Persetujuan Revisi Proposal TA' },
                        { code: 'TA-04', label: 'Monitoring Bimbingan' },
                        { code: 'TA-05', label: 'Persetujuan Sidang TA' },
                    ]"
                />

                <!-- Formulir Pendaftaran Sidang TA (Reusable CollapsibleCard) -->
                <CollapsibleCard
                    title="Formulir Pendaftaran Sidang TA"
                    :default-open="true"
                >
                    <form class="space-y-6" @submit.prevent="submitSidang">
                        <!-- Judul TA -->
                        <div
                            class="rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900/40"
                        >
                            <span
                                class="font-bold text-slate-700 dark:text-slate-300"
                                >Judul TA:</span
                            >
                            <p
                                class="mt-1 leading-relaxed font-medium text-slate-900 dark:text-slate-100"
                            >
                                {{
                                    form.judul_ta ||
                                    'Belum ada judul tugas akhir'
                                }}
                            </p>
                        </div>

                        <!-- Input Skor IAET Terbaru -->
                        <div class="space-y-2">
                            <label
                                for="skor-iaet"
                                class="block text-sm font-bold text-slate-800 dark:text-slate-200"
                            >
                                Skor IAET Terbaru
                                <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="skor-iaet"
                                v-model="form.skor_iaet"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                placeholder="Masukkan skor IAET (contoh: 450, maks 677)"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:outline-hidden dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                :aria-invalid="
                                    !!form.errors.skor_iaet ||
                                    !!validationErrors.skor_iaet
                                "
                                @input="
                                    (e: any) =>
                                        (form.skor_iaet =
                                            e.target.value.replace(/\D/g, ''))
                                "
                            />
                            <p
                                v-if="
                                    form.errors.skor_iaet ||
                                    (form.skor_iaet !== '' &&
                                        validationErrors.skor_iaet)
                                "
                                class="text-xs text-rose-600"
                            >
                                {{
                                    form.errors.skor_iaet ||
                                    validationErrors.skor_iaet
                                }}
                            </p>
                        </div>

                        <!-- Input Lokasi/Mitra Penelitian -->
                        <div class="space-y-2">
                            <label
                                class="block text-sm font-bold text-slate-800 dark:text-slate-200"
                            >
                                Lokasi/Mitra Penelitian (Opsional)
                            </label>
                            <input
                                v-model="form.lokasi_mitra"
                                type="text"
                                placeholder="Contoh: PT Lorem Ipsum / Laboratorium Universitas / Balikpapan"
                                class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-hidden dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                            />
                        </div>

                        <!-- Input Draft Laporan TA -->
                        <div class="space-y-2">
                            <label
                                class="block text-sm font-bold text-slate-800 dark:text-slate-200"
                            >
                                Draft Laporan Tugas Akhir
                                <span class="text-rose-500">*</span>
                            </label>
                            <div
                                class="flex flex-col items-stretch gap-2 rounded-xl border border-slate-300 bg-slate-50/50 p-2.5 sm:flex-row sm:items-center dark:border-slate-700 dark:bg-slate-900"
                            >
                                <input
                                    type="file"
                                    :required="
                                        !props.sidang?.draft_laporan_file
                                    "
                                    accept=".pdf"
                                    class="w-full min-w-0 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-1 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-100"
                                    @change="
                                        (e: any) =>
                                            (form.draft_laporan_file =
                                                e.target.files?.[0] ?? null)
                                    "
                                />
                                <p
                                    v-if="
                                        form.draft_laporan_file &&
                                        validationErrors.draft_laporan_file
                                    "
                                    class="text-xs text-rose-600"
                                    role="alert"
                                >
                                    {{ validationErrors.draft_laporan_file }}
                                </p>
                                <span class="shrink-0 text-xs text-slate-500"
                                    >PDF, maks. 10 MB</span
                                >
                            </div>
                            <p
                                v-if="
                                    props.sidang?.id &&
                                    props.sidang?.draft_laporan_file
                                "
                                class="text-xs text-slate-600 dark:text-slate-300"
                            >
                                Berkas tersimpan:
                                <a
                                    :href="`/dokumen/sidang/${props.sidang.id}/draft_laporan_file`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-semibold text-blue-600 underline hover:text-blue-700 dark:text-blue-400"
                                >
                                    Lihat PDF Tersimpan
                                </a>
                            </p>
                        </div>

                        <!-- Input Bukti Plagiasi Turnitin -->
                        <div class="space-y-2">
                            <label
                                class="block text-sm font-bold text-slate-800 dark:text-slate-200"
                            >
                                Bukti Plagiasi (Turnitin)
                                <span class="text-rose-500">*</span>
                            </label>
                            <div
                                class="flex flex-col items-stretch gap-2 rounded-xl border border-slate-300 bg-slate-50/50 p-2.5 sm:flex-row sm:items-center dark:border-slate-700 dark:bg-slate-900"
                            >
                                <input
                                    type="file"
                                    :required="
                                        !props.sidang?.turnitin_file &&
                                        props.sidang?.status !== 'ditolak'
                                    "
                                    accept=".pdf"
                                    class="w-full min-w-0 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-1 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-100"
                                    @change="
                                        (e: any) =>
                                            (form.turnitin_file =
                                                e.target.files?.[0] ?? null)
                                    "
                                />
                                <p
                                    v-if="
                                        form.turnitin_file &&
                                        validationErrors.turnitin_file
                                    "
                                    class="text-xs text-rose-600"
                                    role="alert"
                                >
                                    {{ validationErrors.turnitin_file }}
                                </p>
                                <span class="shrink-0 text-xs text-slate-500"
                                    >PDF, maks. 10 MB</span
                                >
                            </div>
                            <p
                                v-if="
                                    props.sidang?.id &&
                                    props.sidang?.turnitin_file
                                "
                                class="text-xs text-slate-600 dark:text-slate-300"
                            >
                                Berkas tersimpan:
                                <a
                                    :href="`/dokumen/sidang/${props.sidang.id}/turnitin_file`"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="font-semibold text-blue-600 underline hover:text-blue-700 dark:text-blue-400"
                                >
                                    Lihat PDF Tersimpan
                                </a>
                            </p>
                        </div>

                        <p
                            v-if="bimbinganBlocked"
                            class="rounded-xl bg-amber-50 p-3 text-sm font-medium text-amber-800 dark:bg-amber-950/30 dark:text-amber-200"
                            role="alert"
                        >
                            Syarat bimbingan Sidang TA belum terpenuhi: minimal
                            5x bimbingan pasca seminar proposal disetujui oleh
                            masing-masing dosen pembimbing.
                        </p>
                        <p
                            v-else-if="!isFormValid"
                            class="rounded-xl bg-blue-50 p-3 text-sm text-blue-800 dark:bg-blue-950/30 dark:text-blue-200"
                            role="status"
                        >
                            Lengkapi skor IAET dan berkas bertanda * dengan PDF
                            yang valid (maksimal 10 MB) sebelum mengajukan.
                        </p>
                        <!-- Submit Button -->
                        <div class="flex justify-end pt-2">
                            <button
                                type="submit"
                                :disabled="
                                    !isFormValid ||
                                    bimbinganBlocked ||
                                    form.processing
                                "
                                class="w-full rounded-xl bg-blue-600 px-6 py-3 text-sm font-bold text-white transition-all hover:bg-blue-500 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                            >
                                {{
                                    props.sidang?.status === 'ditolak'
                                        ? 'Ajukan Ulang Pendaftaran Sidang'
                                        : 'Ajukan Pendaftaran Sidang'
                                }}
                            </button>
                        </div>
                    </form>
                </CollapsibleCard>
            </div>

            <!-- Right Column: Riwayat Pendaftaran & Pelaksanaan -->
            <div class="space-y-6">
                <RiwayatTimelineCard
                    title="Riwayat Pendaftaran"
                    :items="riwayatItems"
                    empty-text="Belum ada riwayat pendaftaran"
                    empty-subtext="Riwayat akan muncul setelah pengajuan dikirim."
                />
                <RiwayatTimelineCard
                    title="Riwayat Pelaksanaan & Hasil"
                    :items="riwayatPelaksanaanSidang"
                    empty-text="Belum ada pelaksanaan"
                    empty-subtext="Jadwal dan hasil Sidang Tugas Akhir akan muncul di sini."
                />
                <section
                    v-if="
                        pelaksanaan?.id && pelaksanaan.status === 'terpublikasi'
                    "
                    class="dark:bg-navy-surface space-y-3 rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800"
                >
                    <h3
                        class="text-sm font-bold text-slate-900 dark:text-white"
                    >
                        Perubahan jadwal
                    </h3>
                    <p
                        v-if="pelaksanaan.reschedule?.status === 'menunggu'"
                        class="text-xs text-amber-700 dark:text-amber-300"
                    >
                        Pengajuan perubahan jadwal menunggu keputusan Kaprodi.
                    </p>
                    <p
                        v-else-if="pelaksanaan.reschedule?.status === 'ditolak'"
                        class="text-xs text-rose-700 dark:text-rose-300"
                    >
                        Pengajuan sebelumnya ditolak{{
                            pelaksanaan.reschedule.catatan_kaprodi
                                ? `: ${pelaksanaan.reschedule.catatan_kaprodi}`
                                : '.'
                        }}
                    </p>
                    <BerhalanganForm
                        v-if="pelaksanaan.reschedule?.status !== 'menunggu'"
                        :key="`reschedule-${pelaksanaan.reschedule?.status ?? 'baru'}`"
                        :schedule="{ id: pelaksanaan.id }"
                    />
                </section>
            </div>
        </div>
    </div>
</template>
