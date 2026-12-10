import type { ChatbotRole } from '@/types/chatbot';

export type SuggestionRole = ChatbotRole | 'generic';

export const chatbotSuggestions: Record<SuggestionRole, readonly string[]> = {
    mahasiswa: [
        'Cara daftar Sempro',
        'Persyaratan Sidang TA',
        'Cara mengisi logbook',
        'Informasi jadwal',
    ],
    dosen: [
        'Cara memberikan penilaian',
        'Cara menyetujui logbook',
        'Informasi jadwal ujian',
    ],
    kaprodi: ['Membuat periode', 'Plotting jadwal', 'Meninjau pengajuan'],
    tendik: [
        'Verifikasi berkas',
        'Mengelola akun mahasiswa',
        'Import data mahasiswa',
    ],
    generic: [
        'Cara menggunakan layanan',
        'Panduan layanan',
        'Informasi jadwal',
    ],
};

export function resolveSuggestionRole(rawRole: unknown): SuggestionRole {
    if (rawRole === 'koordinator' || rawRole === 'kaprodi') return 'kaprodi';
    if (rawRole === 'mahasiswa') return 'mahasiswa';
    if (rawRole === 'dosen') return 'dosen';
    if (rawRole === 'tendik') return 'tendik';
    return 'generic';
}

export function suggestionsForRole(
    rawRole: unknown,
    hasUser = true,
): readonly string[] {
    if (!hasUser) return chatbotSuggestions.generic;
    return chatbotSuggestions[resolveSuggestionRole(rawRole)];
}
