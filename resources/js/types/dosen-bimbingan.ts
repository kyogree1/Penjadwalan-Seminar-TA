export interface LiveBimbinganSession {
    id: number;
    no: number;
    tanggal: string;
    rangkuman: string;
    keterangan: string;
    status: 'process' | 'delivered' | 'ditolak';
    tahap?: 'sempro' | 'sidang';
    catatanDosen: string | null;
}
export interface AdviseeSupervisorProgress {
    id: number;
    role: string;
    nama: string;
    sempro_count: number;
    sidang_count: number;
    current_count: number;
    sempro_met: boolean;
    sidang_met: boolean;
}
export interface LiveAdvisee {
    id: number;
    nama: string;
    nim: string | null;
    judul: string;
    roleAs: 'Pembimbing 1' | 'Pembimbing 2';
    pembimbing1: string | null;
    pembimbing2: string | null;
    currentTahap?: 'sempro' | 'sidang';
    progressSupervisors?: AdviseeSupervisorProgress[];
    sesiList: LiveBimbinganSession[];
}
export interface LogbookProps {
    advisees: LiveAdvisee[];
    flash: { success?: string | null; error?: string | null };
}
