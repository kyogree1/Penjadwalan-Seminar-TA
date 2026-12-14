export type AvailabilityWindow = {
    hari?: number;
    tanggal?: string;
    jam_mulai: string;
    jam_selesai: string;
};

export type LecturerDirectoryEntry = {
    id: number;
    name: string;
    email: string;
    nip: string | null;
    prodi: string;
    jabatan: string | null;
    role: string;
    keahlian: string[];
    kuota_menguji: number | null;
    ketersediaan_waktu?: AvailabilityWindow[] | null;
    beban_menguji: number;
};

export type LecturerDirectoryProps = {
    dosenList: LecturerDirectoryEntry[];
    flash: { success?: string | null; error?: string | null };
};
