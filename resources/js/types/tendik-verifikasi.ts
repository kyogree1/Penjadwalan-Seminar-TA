export type VerificationStatus =
    | 'menunggu'
    | 'verifikasi_tendik'
    | 'terjadwal'
    | 'selesai'
    | 'ditolak';

export interface VerificationApplicant {
    id: number;
    tipe: 'sempro' | 'sidang';
    nama: string | null;
    nim: string | null;
    judul: string;
    tanggalDaftar: string | null;
    status: VerificationStatus;
    status_akademik?: string | null;
    validator_label?: string | null;
    rejection_actor?: string | null;
    catatan: string | null;
    catatan_kaprodi?: string | null;
    dokumen: {
        label: string;
        path: string | null;
        url?: string | null;
        skor?: number | null;
    }[];
}

export interface TendikVerificationProps {
    pengajuan: VerificationApplicant[];
    flash?: { success?: string | null; error?: string | null };
}
