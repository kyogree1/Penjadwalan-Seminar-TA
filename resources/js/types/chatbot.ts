export type ChatMode = 'closed' | 'compact' | 'fullscreen';

export type ChatStatus = 'idle' | 'pending' | 'error' | 'unavailable';

export type ChatSender = 'user' | 'assistant';

export interface ChatMessage {
    id: string;
    sender: ChatSender;
    text: string;
}

export type ChatbotRole = 'mahasiswa' | 'dosen' | 'kaprodi' | 'tendik';
