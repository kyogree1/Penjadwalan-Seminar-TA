import {
    computed,
    getCurrentInstance,
    onMounted,
    onUnmounted,
    ref,
    toValue,
    watch,
    type MaybeRefOrGetter,
} from 'vue';

import type { ChatMessage, ChatMode, ChatStatus } from '@/types/chatbot';

export const UNAVAILABLE_MESSAGE = 'Chatbot belum tersedia.';

export interface UseChatbotOptions {
    enabled?: MaybeRefOrGetter<boolean>;
    endpoint?: string;
}

function getXsrfToken(): string {
    if (typeof document === 'undefined') return '';
    const token = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='));
    return token ? decodeURIComponent(token.slice(11)) : '';
}

function createMessageId(prefix: 'user' | 'assistant'): string {
    if (
        typeof crypto !== 'undefined' &&
        typeof crypto.randomUUID === 'function'
    ) {
        return `${prefix}-${crypto.randomUUID()}`;
    }
    return `${prefix}-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
}

export function useChatbot(options: UseChatbotOptions = {}) {
    const isEnabled = () => Boolean(toValue(options.enabled ?? false));
    const endpoint = options.endpoint ?? '/chatbot/message';

    const mode = ref<ChatMode>('closed');
    const status = ref<ChatStatus>(isEnabled() ? 'idle' : 'unavailable');
    const messages = ref<ChatMessage[]>([]);
    const draft = ref('');
    const errorMessage = ref('');
    const confirmingNewConversation = ref(false);
    const isMobile = ref(false);

    let mobileQuery: MediaQueryList | null = null;
    let activeController: AbortController | null = null;

    const canSend = computed(
        () =>
            draft.value.trim().length > 0 &&
            status.value !== 'pending' &&
            status.value !== 'unavailable',
    );

    const canRetry = computed(() => status.value === 'error' && canSend.value);

    const hasConversationContent = computed(
        () => messages.value.length > 0 || draft.value.length > 0,
    );

    const statusMessage = computed(() => {
        if (status.value === 'unavailable') return UNAVAILABLE_MESSAGE;
        if (status.value === 'pending') return 'Sedang memproses.';
        if (status.value === 'error') {
            return errorMessage.value || 'Terjadi kesalahan. Coba lagi.';
        }
        return '';
    });

    function abortPendingRequest() {
        if (activeController) {
            activeController.abort();
            activeController = null;
        }
    }

    function resetConversation() {
        abortPendingRequest();
        messages.value = [];
        draft.value = '';
        errorMessage.value = '';
        status.value = isEnabled() ? 'idle' : 'unavailable';
        confirmingNewConversation.value = false;
    }

    function reset() {
        resetConversation();
        mode.value = 'closed';
    }

    function open() {
        if (mode.value !== 'closed') return;
        mode.value = isMobile.value ? 'fullscreen' : 'compact';
    }

    function close() {
        mode.value = 'closed';
        confirmingNewConversation.value = false;
    }

    function toFullscreen() {
        mode.value = 'fullscreen';
    }

    function minimize() {
        if (isMobile.value) {
            close();
            return;
        }
        mode.value = 'compact';
        confirmingNewConversation.value = false;
    }

    function selectSuggestion(label: string) {
        if (!label) return;

        if (draft.value.length === 0) {
            draft.value = label;
        } else if (draft.value.endsWith('\n')) {
            draft.value += label;
        } else {
            draft.value += `\n${label}`;
        }
    }

    async function sendPrompt(text: string): Promise<boolean> {
        const historyPayload = messages.value.map((item) => ({
            sender: item.sender,
            text: item.text,
        }));

        const userMessage: ChatMessage = {
            id: createMessageId('user'),
            sender: 'user',
            text,
        };

        messages.value = [...messages.value, userMessage];
        draft.value = '';
        errorMessage.value = '';
        status.value = 'pending';

        const controller = new AbortController();
        activeController = controller;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                signal: controller.signal,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': getXsrfToken(),
                },
                body: JSON.stringify({
                    message: text,
                    history: historyPayload,
                }),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok || typeof data?.reply !== 'string') {
                throw new Error(
                    typeof data?.message === 'string' && data.message
                        ? data.message
                        : 'Gagal mendapatkan jawaban dari asisten.',
                );
            }

            messages.value = [
                ...messages.value,
                {
                    id: createMessageId('assistant'),
                    sender: 'assistant',
                    text: data.reply,
                },
            ];
            status.value = 'idle';
            return true;
        } catch (error) {
            if (controller.signal.aborted) {
                return false;
            }

            messages.value = messages.value.filter(
                (item) => item.id !== userMessage.id,
            );
            draft.value = text;
            errorMessage.value =
                error instanceof Error && error.message
                    ? error.message
                    : 'Terjadi kesalahan. Coba lagi.';
            status.value = 'error';
            return false;
        } finally {
            if (activeController === controller) {
                activeController = null;
            }
        }
    }

    function submitMessage(): boolean {
        if (!canSend.value) return false;
        if (!isEnabled() || typeof fetch !== 'function') return false;

        const text = draft.value.trim();
        void sendPrompt(text);
        return true;
    }

    function retry(): boolean {
        if (!canRetry.value) return false;
        if (!isEnabled() || typeof fetch !== 'function') return false;

        const text = draft.value.trim();
        void sendPrompt(text);
        return true;
    }

    function clearConversation() {
        resetConversation();
    }

    function requestNewConversation() {
        if (!hasConversationContent.value) {
            clearConversation();
            return;
        }
        confirmingNewConversation.value = true;
    }

    function confirmNewConversation() {
        clearConversation();
    }

    function cancelNewConversation() {
        confirmingNewConversation.value = false;
    }

    function handleMobileChange(event: MediaQueryListEvent) {
        isMobile.value = event.matches;
    }

    watch(isMobile, (mobile) => {
        if (mobile && mode.value === 'compact') mode.value = 'fullscreen';
    });

    if (options.enabled !== undefined) {
        watch(
            () => isEnabled(),
            (enabledNow) => {
                if (enabledNow && status.value === 'unavailable') {
                    status.value = 'idle';
                } else if (!enabledNow) {
                    abortPendingRequest();
                    status.value = 'unavailable';
                }
            },
        );
    }

    if (getCurrentInstance()) {
        onMounted(() => {
            if (typeof window === 'undefined' || !window.matchMedia) return;

            mobileQuery = window.matchMedia('(max-width: 767px)');
            isMobile.value = mobileQuery.matches;
            mobileQuery.addEventListener('change', handleMobileChange);
        });

        onUnmounted(() => {
            abortPendingRequest();
            mobileQuery?.removeEventListener('change', handleMobileChange);
            mobileQuery = null;
        });
    }

    return {
        mode,
        status,
        messages,
        draft,
        errorMessage,
        confirmingNewConversation,
        isMobile,
        canSend,
        canRetry,
        hasConversationContent,
        statusMessage,
        reset,
        resetConversation,
        open,
        close,
        toFullscreen,
        minimize,
        selectSuggestion,
        submitMessage,
        retry,
        clearConversation,
        requestNewConversation,
        confirmNewConversation,
        cancelNewConversation,
    };
}
