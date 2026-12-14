export interface RegistrationRecord {
    id: number;
    judul_ta: string;
    status: string;
    created_at?: string;
    pembimbing1?: { name: string } | null;
    pembimbing2?: { name: string } | null;
    catatan?: string | null;
}
export interface ScheduleRecord {
    id: number;
    mahasiswa_id: number;
    tipe: 'sempro' | 'sidang';
    tanggal: string;
    jam_mulai: string;
    jam_selesai: string;
    gelombang: number;
    status: string;
    mode?: string | null;
    link_online?: string | null;
    catatan: string | null;
    penilaian_saya?: { nilai: number; catatan: string | null } | null;
    penilaian_penguji?: {
        dosen_id: number;
        nama: string;
        peran: 'Penguji 1' | 'Penguji 2';
        nilai: number;
        catatan: string | null;
        is_saya: boolean;
    }[];
    jumlah_penilaian?: number;
    nilai_akhir?: number | null;
    dapat_menilai?: boolean;
    peran_saya?: 'penguji' | 'pembimbing';
    pengajuan_berhalangan?: {
        jenis: 'pindah_jadwal' | 'ganti_penguji';
        status: 'menunggu' | 'disetujui' | 'ditolak';
        catatan_kaprodi: string | null;
    } | null;
    documents?: { label: string; url: string }[];
    mahasiswa?: {
        id: number;
        name: string;
        nim_nip: string | null;
        username?: string | null;
    } | null;
    pembimbing1?: { name: string } | null;
    pembimbing2?: { name: string } | null;
    penguji1?: { name: string } | null;
    penguji2?: { name: string } | null;
}
