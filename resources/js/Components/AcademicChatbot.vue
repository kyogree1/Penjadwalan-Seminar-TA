<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';

import { useAuth } from '@/composables/useAuth';
import { useChatbot } from '@/composables/useChatbot';
import { suggestionsForRole } from '@/data/chatbotSuggestions';

import ChatLauncher from './Chatbot/ChatLauncher.vue';
import ChatPanel from './Chatbot/ChatPanel.vue';

const page = usePage();
const { user } = useAuth();
const chatbotEnabled = computed(() =>
    Boolean(
        (page.props as { chatbot?: { enabled?: boolean } }).chatbot?.enabled,
    ),
);

const {
    mode,
    status,
    messages,
    draft,
    errorMessage,
    confirmingNewConversation,
    isMobile,
    canSend,
    canRetry,
    statusMessage,
    reset,
    open,
    close,
    toFullscreen,
    minimize,
    selectSuggestion,
    submitMessage,
    retry,
    requestNewConversation,
    confirmNewConversation,
    cancelNewConversation,
} = useChatbot({ enabled: chatbotEnabled });

const launcherRef = ref<InstanceType<typeof ChatLauncher> | null>(null);
const guidanceHref = '/panduan';

const suggestions = computed(() =>
    suggestionsForRole(user.value?.role, Boolean(user.value)),
);

const activeMode = computed(() =>
    mode.value === 'fullscreen' ? 'fullscreen' : 'compact',
);

const userKey = computed(() => {
    const currentUser = user.value;
    if (!currentUser) return null;
    return currentUser.id ?? currentUser.username ?? currentUser.email ?? null;
});

function restoreFocusToLauncher() {
    void nextTick(() => launcherRef.value?.focus());
}

function hasBlockingDialog(): boolean {
    const chatbot = document.getElementById('chatbot-panel');
    const otherDialogs = Array.from(
        document.querySelectorAll<HTMLElement>(
            'dialog[open], [aria-modal="true"], [role="dialog"], .fixed.inset-0',
        ),
    ).filter((element) => element !== chatbot && !chatbot?.contains(element));

    return otherDialogs.length > 0;
}

function onOpen() {
    if (hasBlockingDialog()) return;
    open();
}

function onClose() {
    close();
    restoreFocusToLauncher();
}

function onMinimize() {
    const wasFullscreen = mode.value === 'fullscreen';
    minimize();
    if (wasFullscreen && mode.value === 'closed') restoreFocusToLauncher();
}

function onFullscreen() {
    if (hasBlockingDialog()) return;
    toFullscreen();
}

function onGuidance() {
    close();
}

function onSelectSuggestion(label: string) {
    selectSuggestion(label);
}

watch(userKey, () => {
    reset();
});
</script>

<template>
    <div v-if="user" lang="id">
        <ChatLauncher
            v-if="mode === 'closed'"
            ref="launcherRef"
            @open="onOpen"
        />
        <ChatPanel
            v-else
            :mode="activeMode"
            :status="status"
            :messages="messages"
            :draft="draft"
            :suggestions="suggestions"
            :can-send="canSend"
            :can-retry="canRetry"
            :status-message="statusMessage"
            :error-message="errorMessage"
            :confirming-new-conversation="confirmingNewConversation"
            :is-mobile="isMobile"
            :guidance-href="guidanceHref"
            @close="onClose"
            @minimize="onMinimize"
            @fullscreen="onFullscreen"
            @update:draft="draft = $event"
            @submit="submitMessage"
            @retry="retry"
            @select-suggestion="onSelectSuggestion"
            @guidance="onGuidance"
            @new-conversation="requestNewConversation"
            @confirm-new-conversation="confirmNewConversation"
            @cancel-new-conversation="cancelNewConversation"
        />
    </div>
</template>
