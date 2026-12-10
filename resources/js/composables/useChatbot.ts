import {
    computed,
    getCurrentInstance,
    onMounted,
    onUnmounted,
    ref,
    watch,
} from 'vue';

import type { ChatMessage, ChatMode, ChatStatus } from '@/types/chatbot';

export const UNAVAILABLE_MESSAGE =
    'Layanan chatbot belum tersedia. Untuk saat ini, gunakan Panduan layanan.';

export function useChatbot() {
    const mode = ref<ChatMode>('closed');
    const status = ref<ChatStatus>('unavailable');
    const messages = ref<ChatMessage[]>([]);
    const draft = ref('');
    const errorMessage = ref('');
    const confirmingNewConversation = ref(false);
    const isMobile = ref(false);

    let mobileQuery: MediaQueryList | null = null;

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

    function resetConversation() {
        messages.value = [];
        draft.value = '';
        errorMessage.value = '';
        status.value = 'unavailable';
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

    function submitMessage(): boolean {
        if (!canSend.value) return false;

        // Stage A has no transport. Keep the draft intact and emit no reply.
        return false;
    }

    function retry(): boolean {
        if (!canRetry.value) return false;

        // Retry remains unavailable until an actual failed request exists.
        return false;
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

    if (getCurrentInstance()) {
        onMounted(() => {
            if (typeof window === 'undefined' || !window.matchMedia) return;

            mobileQuery = window.matchMedia('(max-width: 767px)');
            isMobile.value = mobileQuery.matches;
            mobileQuery.addEventListener('change', handleMobileChange);
        });

        onUnmounted(() => {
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
