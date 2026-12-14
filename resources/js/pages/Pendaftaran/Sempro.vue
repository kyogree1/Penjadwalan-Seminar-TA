<script setup lang="ts">
import BerhalanganForm from '@/Components/BerhalanganForm.vue';
import type { Auth } from '@/types/auth';
import { computed, nextTick, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { AlertCircle, Send, X } from 'lucide-vue-next';

import BimbinganProgressCard, {
    type BimbinganProgressData,
} from '@/Components/BimbinganProgressCard.vue';
import CollapsibleCard from '@/Components/CollapsibleCard.vue';
import DosenTeamSection from '@/Components/DosenTeamSection.vue';
import PageHeaderBox from '@/Components/PageHeaderBox.vue';
import ProfileHeaderCard from '@/Components/ProfileHeaderCard.vue';
import RiwayatTimelineCard from '@/Components/RiwayatTimelineCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import TemplateDownloadCard from '@/Components/TemplateDownloadCard.vue';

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
        .map((word: string) => word[0]?.toUpperCase())
        .join('');
});

interface Props {
    sempro?: {
        id?: number;
        catatan?: string | null;
        catatan_kaprodi?: string | null;
        status_akademik?: string;
        diverifikasi_tendik_at?: string | null;
        created_at?: string;
        judul_ta?: string;
        bentuk_ta?: string;
        lokasi_mitra?: string;
        skor_iaet?: number | string | null;
        status?: string;
        lembar_kehadiran_file?: string;
        proposal_file?: string;
        turnitin_file?: string;
        iaet_file?: string;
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
        !props.sempro &&
        Boolean(props.bimbinganProgress?.has_supervisors) &&
        !props.bimbinganProgress?.sempro_ready,
);
const feedback = computed(
    () => (page.props.flash as { success?: string; error?: string }) ?? {},
);

type SemproStatus =
    | 'draft'
    | 'diajukan'
    | 'revisi'
    | 'diverifikasi'
    | 'siap_jadwal'
    | 'selesai'
    | 'ditolak';

type FileField = 'lembar_kehadiran_file' | 'proposal_file' | 'turnitin_file';

const initialStatus = (): SemproStatus => {
    if (!props.sempro) return 'draft';
    const s = props.sempro.status;
    if (
        !['terjadwal', 'selesai'].includes(s ?? '') &&
        (s === 'ditolak' || props.sempro.status_akademik === 'ditolak')
    )
        return 'ditolak';
    if (
        !['terjadwal', 'selesai'].includes(s ?? '') &&
        props.sempro.status_akademik === 'revisi'
    )
        return 'revisi';
    if (
        s === 'verifikasi_tendik' ||
        props.sempro.status_akademik === 'disetujui'
    )
        return 'diverifikasi';
    if (s === 'menunggu') return 'diajukan';
    if (s === 'terjadwal') return 'siap_jadwal';
    if (s === 'selesai') return 'selesai';
    return 'draft';
};

const status = computed<SemproStatus>(initialStatus);
const revisionNote = computed(() => props.sempro?.catatan ?? '');
const academicNote = computed(() => props.sempro?.catatan_kaprodi ?? '');
const showRevisionNote = ref(false);
const maxFileSize = (field: FileField) =>
    (field === 'proposal_file' ? 10 : 5) * 1024 * 1024;
const fileErrors = ref<Partial<Record<FileField, string>>>({});

const form = useForm({
    judul_ta: props.sempro?.judul_ta || props.defaultJudul || '',
    bentuk_ta: props.sempro?.bentuk_ta || 'Skripsi',
    lembar_kehadiran_file: null as File | null,
    proposal_file: null as File | null,
    turnitin_file: null as File | null,
    lokasi_mitra: props.sempro?.lokasi_mitra || '',
    skor_iaet: (props.sempro?.skor_iaet ?? '') as number | '',
});

const riwayatPendaftaran = computed(() => {
    if (!props.sempro) return [];
    const dateFormatted = props.sempro.created_at
        ? new Date(props.sempro.created_at).toLocaleDateString('id-ID', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : 'Baru saja';

    return [
        {
            title: 'Pendaftaran Seminar Proposal Diajukan',
            subtitle: props.sempro.judul_ta || 'Seminar Proposal',
            date: dateFormatted,
            status: statusLabel.value,
        },
    ];
});

const riwayatPelaksanaan = computed(() => {
    if (!props.pelaksanaan) return [];
    const items = [];
    if (props.pelaksanaan.tanggal) {
        items.push({
            title: `Jadwal Seminar Proposal (${props.pelaksanaan.mode || 'Offline'})`,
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
            title: 'Hasil Seminar Proposal Selesai',
            subtitle: `Nilai Rata-rata: ${props.pelaksanaan.nilai_akhir}${props.pelaksanaan.catatan ? ` • Catatan: ${props.pelaksanaan.catatan}` : ''}`,
            date: props.pelaksanaan.tanggal || 'Selesai',
        });
    }
    return items;
});

watch(
    () => [props.sempro, props.defaultJudul] as const,
    ([record, title]) => {
        form.judul_ta = record?.judul_ta ?? title ?? '';
        form.bentuk_ta = record?.bentuk_ta || 'Skripsi';
        form.lokasi_mitra = record?.lokasi_mitra ?? '';
        form.skor_iaet = (record?.skor_iaet ?? '') as number | '';
    },
);
const statusLabel = computed(() => {
    const labels: Record<SemproStatus, string> = {
        draft: 'Belum Mengisi',
        diajukan: 'Menunggu Validasi',
        revisi: 'Perlu Revisi',
        diverifikasi: 'Berkas Diverifikasi',
        siap_jadwal: 'Siap Jadwal',
        selesai: 'Selesai',
        ditolak: 'Ditolak',
    };
    return labels[status.value];
});

const validatorActorLabel = computed(() => {
    const byTendik = Boolean(props.sempro?.diverifikasi_tendik_at);
    const byKoor = props.sempro?.status_akademik === 'disetujui';
    if (byTendik && byKoor) return 'Tendik & Kaprodi';
    if (byTendik) return 'Tendik';
    if (byKoor) return 'Kaprodi';
    return null;
});

const canEdit = computed(
    () =>
        status.value === 'draft' ||
        status.value === 'revisi' ||
        status.value === 'ditolak',
);
const requiredFiles = computed(
    () =>
        !!(form.lembar_kehadiran_file || props.sempro?.lembar_kehadiran_file) &&
        !!(form.proposal_file || props.sempro?.proposal_file) &&
        !!(form.turnitin_file || props.sempro?.turnitin_file),
);
const isIaetValid = computed(
    () =>
        form.skor_iaet === '' ||
        (typeof form.skor_iaet === 'number' &&
            Number.isFinite(form.skor_iaet) &&
            form.skor_iaet >= 0),
);

const isFormValid = computed(
    () =>
        requiredFiles.value &&
        isIaetValid.value &&
        Object.keys(fileErrors.value).length === 0,
);

const formatFileSize = (bytes: number) => {
    if (bytes < 1024 * 1024) return `${Math.ceil(bytes / 1024)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

const fileName = (file: File | null) => file?.name || '';

const setFile = (field: FileField, event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] || null;
    fileErrors.value[field] = '';

    if (!file) {
        form[field] = null;
        delete fileErrors.value[field];
        return;
    }

    if (
        file.type !== 'application/pdf' &&
        !file.name.toLowerCase().endsWith('.pdf')
    ) {
        fileErrors.value[field] = 'File harus berformat PDF.';
        form[field] = null;
        input.value = '';
        return;
    }

    if (file.size > maxFileSize(field)) {
        fileErrors.value[field] =
            `Ukuran file maksimal ${field === 'proposal_file' ? 10 : 5} MB.`;
        form[field] = null;
        input.value = '';
        return;
    }

    form[field] = file;
    delete fileErrors.value[field];
};

const removeFile = (field: FileField, inputId: string) => {
    form[field] = null;
    delete fileErrors.value[field];
    const input = document.getElementById(inputId) as HTMLInputElement | null;
    if (input) input.value = '';
};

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

const submitSempro = () => {
    if (!canEdit.value || !isFormValid.value || form.processing) return;
    form.post('/pendaftaran/sempro', {
        preserveScroll: true,
        onSuccess: () => {
            showRevisionNote.value = false;
        },
        onError: () => {
            void triggerErrorScroll();
        },
    });
};
</script>

<template>
    <Head title="Seminar Proposal TA - SIPTA IF" />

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
        <PageHeaderBox title="Seminar Proposal TA" />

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
                Status Sempro
            </span>
            <StatusBadge
                :status="status === 'siap_jadwal' ? 'diajukan' : status"
                :text="statusLabel"
            />
            <span
                v-if="validatorActorLabel"
                class="mt-1 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
            >
                Divalidasi oleh: {{ validatorActorLabel }}
            </span>
        </ProfileHeaderCard>

        <div
            v-if="status === 'diajukan'"
            role="status"
            class="flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50/90 p-4 text-sm text-blue-900 shadow-xs dark:border-blue-900/60 dark:bg-blue-950/30 dark:text-blue-200"
        >
            <AlertCircle
                class="mt-0.5 h-5 w-5 shrink-0 text-blue-600 dark:text-blue-400"
            />
            <div>
                <p class="font-bold">Menunggu Validasi</p>
                <p class="mt-1 text-xs">
                    Pendaftaran Seminar Proposal Anda telah berhasil diajukan
                    dan sedang menunggu validasi berkas dari Tendik atau
                    persetujuan Kaprodi sebelum dijadwalkan.
                </p>
            </div>
        </div>

        <div
            v-if="academicNote"
            role="note"
            class="rounded-2xl border border-amber-200 p-4 text-sm"
        >
            <p class="font-bold">Catatan akademik Kaprodi</p>
            <p class="mt-1">{{ academicNote }}</p>
        </div>
        <div
            v-if="revisionNote"
            class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200"
        >
            <AlertCircle class="mt-0.5 h-5 w-5 shrink-0" />
            <div>
                <p class="font-bold">
                    {{
                        props.sempro?.status_akademik === 'ditolak'
                            ? 'Ditolak oleh Kaprodi'
                            : props.sempro?.status === 'ditolak'
                              ? 'Ditolak oleh Tendik'
                              : 'Catatan administrasi'
                    }}
                </p>
                <p class="mt-1">{{ revisionNote }}</p>
            </div>
        </div>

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
                <DosenTeamSection
                    :pembimbing-list="props.pembimbingList ?? []"
                    :penguji-list="props.pengujiList ?? []"
                />

                <BimbinganProgressCard
                    :progress="props.bimbinganProgress"
                    stage="sempro"
                />

                <TemplateDownloadCard
                    :templates="[
                        { code: 'TA-01A', label: 'Kesediaan Membimbing' },
                        {
                            code: 'TA-02',
                            label: 'Persetujuan Seminar Proposal',
                        },
                        { code: 'TA-04', label: 'Monitoring Bimbingan' },
                    ]"
                />

                <CollapsibleCard
                    title="Formulir Pendaftaran Seminar Proposal"
                    :default-open="true"
                >
                    <form class="space-y-6" @submit.prevent="submitSempro">
                        <div
                            class="space-y-3 rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm dark:border-slate-800 dark:bg-slate-900/40"
                        >
                            <div>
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
                            <div
                                class="border-t border-slate-200/60 pt-2 dark:border-slate-800/60"
                            >
                                <label
                                    for="bentuk_ta"
                                    class="block font-bold text-slate-700 dark:text-slate-300"
                                >
                                    Bentuk TA:
                                    <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="bentuk_ta"
                                    v-model="form.bentuk_ta"
                                    :disabled="!canEdit"
                                    class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-500 focus:outline-hidden dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                >
                                    <option value="Skripsi">Skripsi</option>
                                    <option value="Proyek">Proyek Akhir</option>
                                    <option value="Prototipe">
                                        Karya Desain / Rancang Bangun
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div class="grid gap-5">
                            <div
                                v-for="document in [
                                    {
                                        field: 'lembar_kehadiran_file',
                                        id: 'file-kehadiran',
                                        label: 'Lembar Bukti Kehadiran Seminar Proposal TA',
                                        code: 'Form TA-03D',
                                        model: form.lembar_kehadiran_file,
                                    },
                                    {
                                        field: 'proposal_file',
                                        id: 'file-proposal',
                                        label: 'Proposal Tugas Akhir',
                                        code: '',
                                        model: form.proposal_file,
                                    },
                                    {
                                        field: 'turnitin_file',
                                        id: 'file-turnitin',
                                        label: 'Bukti Plagiasi (Turnitin)',
                                        code: '',
                                        model: form.turnitin_file,
                                    },
                                ]"
                                :key="document.field"
                                class="space-y-2"
                            >
                                <label
                                    :for="document.id"
                                    class="block text-sm font-bold text-slate-800 dark:text-slate-200"
                                >
                                    {{ document.label }}
                                    <span
                                        v-if="document.code"
                                        class="font-normal text-slate-500"
                                        >({{ document.code }})</span
                                    >
                                    <span class="text-rose-500">*</span>
                                </label>
                                <div
                                    class="rounded-xl border border-slate-300 bg-slate-50/50 p-3 dark:border-slate-700 dark:bg-slate-900"
                                >
                                    <div
                                        v-if="document.model"
                                        class="flex flex-wrap items-center justify-between gap-3"
                                    >
                                        <div class="min-w-0">
                                            <p
                                                class="truncate text-xs font-semibold text-slate-800 dark:text-slate-200"
                                            >
                                                {{ fileName(document.model) }}
                                            </p>
                                            <p
                                                class="mt-1 text-[11px] text-slate-500"
                                            >
                                                {{
                                                    formatFileSize(
                                                        document.model.size,
                                                    )
                                                }}
                                            </p>
                                        </div>
                                        <button
                                            v-if="canEdit"
                                            type="button"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600 dark:text-rose-400"
                                            @click="
                                                removeFile(
                                                    document.field as FileField,
                                                    document.id,
                                                )
                                            "
                                        >
                                            <X class="h-3.5 w-3.5" /> Hapus
                                        </button>
                                    </div>
                                    <div
                                        v-else
                                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <input
                                            :id="document.id"
                                            type="file"
                                            accept="application/pdf,.pdf"
                                            :disabled="!canEdit"
                                            class="max-w-full text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-100 disabled:opacity-50"
                                            @change="
                                                setFile(
                                                    document.field as FileField,
                                                    $event,
                                                )
                                            "
                                        />
                                        <span class="text-[11px] text-slate-500"
                                            >PDF, maks.
                                            {{
                                                document.field ===
                                                'proposal_file'
                                                    ? 10
                                                    : 5
                                            }}
                                            MB</span
                                        >
                                    </div>
                                </div>
                                <p
                                    v-if="
                                        props.sempro?.id &&
                                        (
                                            props.sempro as Record<
                                                string,
                                                unknown
                                            >
                                        )[document.field]
                                    "
                                    class="text-xs text-slate-600 dark:text-slate-300"
                                >
                                    Berkas tersimpan:
                                    <a
                                        :href="`/dokumen/sempro/${props.sempro.id}/${document.field}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-semibold text-blue-600 underline hover:text-blue-700 dark:text-blue-400"
                                    >
                                        Lihat PDF Tersimpan
                                    </a>
                                </p>
                                <p
                                    v-if="
                                        fileErrors[document.field as FileField]
                                    "
                                    class="text-xs text-rose-600 dark:text-rose-400"
                                >
                                    {{
                                        fileErrors[document.field as FileField]
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label
                                for="lokasi_mitra"
                                class="block text-sm font-bold text-slate-800 dark:text-slate-200"
                                >Lokasi/Mitra Penelitian
                                <span class="text-xs font-normal text-slate-500"
                                    >(Opsional)</span
                                ></label
                            >
                            <input
                                id="lokasi_mitra"
                                v-model="form.lokasi_mitra"
                                :readonly="!canEdit"
                                type="text"
                                placeholder="Contoh: PT Lorem Ipsum / Laboratorium Universitas / Balikpapan"
                                class="w-full rounded-xl border border-slate-300 bg-slate-50/50 px-3 py-2.5 text-xs text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-hidden disabled:opacity-60 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                                :class="{
                                    'cursor-not-allowed opacity-60': !canEdit,
                                }"
                            />
                        </div>

                        <div class="space-y-2">
                            <label
                                for="skor_iaet"
                                class="block text-sm font-bold text-slate-800 dark:text-slate-200"
                                >Skor IAET
                                <span class="text-xs font-normal text-slate-500"
                                    >(Opsional)</span
                                ></label
                            >
                            <input
                                id="skor_iaet"
                                v-model.number="form.skor_iaet"
                                type="number"
                                min="0"
                                step="any"
                                :readonly="!canEdit"
                                placeholder="Masukkan skor IAET"
                                class="w-full rounded-xl border bg-white px-3 py-2.5 text-sm dark:bg-slate-900 dark:text-slate-100"
                                :class="
                                    form.errors.skor_iaet || !isIaetValid
                                        ? 'border-rose-500 ring-2 ring-rose-500/20 dark:border-rose-500'
                                        : 'border-slate-300 dark:border-slate-700'
                                "
                            />
                            <p
                                v-if="form.errors.skor_iaet"
                                class="text-xs font-semibold text-rose-600 dark:text-rose-400"
                                role="alert"
                            >
                                {{ form.errors.skor_iaet }}
                            </p>
                            <p
                                v-else-if="!isIaetValid"
                                class="text-xs text-rose-600"
                                role="alert"
                            >
                                Skor IAET harus berupa angka nol atau lebih.
                            </p>
                        </div>

                        <div
                            v-if="canEdit && !isFormValid"
                            class="flex items-start gap-2 rounded-xl bg-blue-50/60 p-3 text-xs text-blue-700 dark:bg-blue-950/30 dark:text-blue-300"
                        >
                            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                            <span
                                >Lengkapi tiga dokumen wajib dalam format PDF
                                sebelum mengajukan Seminar Proposal.</span
                            >
                        </div>

                        <div
                            class="flex flex-col justify-between gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center dark:border-slate-800"
                        >
                            <span
                                v-if="!canEdit"
                                class="text-xs text-slate-500 dark:text-slate-400"
                                >Form terkunci karena status
                                {{ statusLabel }}.</span
                            >
                            <span
                                v-else-if="bimbinganBlocked"
                                class="text-xs font-medium text-amber-700 dark:text-amber-300"
                                >Penuhi minimal 5x bimbingan disetujui per
                                pembimbing sebelum mendaftar Sempro.</span
                            >
                            <span
                                v-else
                                class="text-xs text-slate-500 dark:text-slate-400"
                                >Dokumen wajib bertanda
                                <span class="font-bold text-rose-500">*</span
                                >.</span
                            >
                            <button
                                type="submit"
                                :disabled="
                                    !canEdit ||
                                    !isFormValid ||
                                    bimbinganBlocked ||
                                    form.processing
                                "
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-2.5 text-xs font-bold text-white transition-all hover:bg-blue-500 active:scale-95 disabled:pointer-events-none disabled:opacity-40"
                            >
                                <Send class="h-3.5 w-3.5" />
                                {{
                                    status === 'revisi' || status === 'ditolak'
                                        ? 'Ajukan Ulang'
                                        : 'Ajukan Seminar Proposal'
                                }}
                            </button>
                        </div>
                    </form>
                </CollapsibleCard>
            </div>

            <div class="space-y-6">
                <RiwayatTimelineCard
                    title="Riwayat Pendaftaran"
                    :items="riwayatPendaftaran"
                    empty-text="Belum ada riwayat pendaftaran"
                    empty-subtext="Riwayat akan muncul setelah pengajuan dikirim."
                />
                <RiwayatTimelineCard
                    title="Riwayat Pelaksanaan & Hasil"
                    :items="riwayatPelaksanaan"
                    empty-text="Belum ada pelaksanaan"
                    empty-subtext="Jadwal dan hasil Seminar Proposal akan muncul di sini."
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
