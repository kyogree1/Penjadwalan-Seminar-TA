<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CircleAlert,
    LoaderCircle,
    Maximize2,
    MessageCircle,
    Minimize2,
    SquarePen,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

import type { ChatMessage, ChatMode, ChatStatus } from '@/types/chatbot';

import ChatComposer from './ChatComposer.vue';
import ChatMessages from './ChatMessages.vue';
import ChatWelcome from './ChatWelcome.vue';

interface Props {
    mode: Exclude<ChatMode, 'closed'>;
    status: ChatStatus;
    messages: readonly ChatMessage[];
    draft: string;
    suggestions: readonly string[];
    canSend: boolean;
    canRetry: boolean;
    statusMessage: string;
    errorMessage: string;
    confirmingNewConversation: boolean;
    isMobile: boolean;
    guidanceHref: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'minimize'): void;
    (e: 'fullscreen'): void;
    (e: 'update:draft', value: string): void;
    (e: 'submit'): void;
    (e: 'retry'): void;
    (e: 'select-suggestion', label: string): void;
    (e: 'guidance'): void;
    (e: 'new-conversation'): void;
    (e: 'confirm-new-conversation'): void;
    (e: 'cancel-new-conversation'): void;
}>();

const rootRef = ref<HTMLElement | HTMLDialogElement | null>(null);
const composerRef = ref<InstanceType<typeof ChatComposer> | null>(null);
const newConversationButton = ref<HTMLButtonElement | null>(null);
const confirmCancelButton = ref<HTMLButtonElement | null>(null);

let openedDialog: HTMLDialogElement | null = null;

interface ScrollState {
    htmlOverflow: string;
    bodyOverflow: string;
    appOverflow: string | null;
    appScrollContainer: HTMLElement | null;
}

let scrollState: ScrollState | null = null;

const fullscreen = computed(() => props.mode === 'fullscreen');
const pending = computed(() => props.status === 'pending');
const unavailable = computed(() => props.status === 'unavailable');
const minimizeLabel = computed(() => (props.isMobile ? 'Kembali' : 'Perkecil'));

const panelStyle = computed(() => {
    if (fullscreen.value) return {};

    return {
        right: 'max(1.5rem, env(safe-area-inset-right))',
        bottom: 'max(1.5rem, env(safe-area-inset-bottom))',
    };
});

const headerStyle = computed(() => {
    if (!fullscreen.value) return undefined;

    return {
        paddingTop: 'max(0.5rem, env(safe-area-inset-top))',
        paddingRight: 'max(1rem, env(safe-area-inset-right))',
        paddingLeft: 'max(1rem, env(safe-area-inset-left))',
    };
});

const footerStyle = computed(() => {
    if (!fullscreen.value) return undefined;

    return {
        paddingRight: 'max(1rem, env(safe-area-inset-right))',
        paddingBottom: 'max(0.75rem, env(safe-area-inset-bottom))',
        paddingLeft: 'max(1rem, env(safe-area-inset-left))',
    };
});

const hasConversationContent = computed(
    () => props.messages.length > 0 || props.draft.length > 0,
);

function lockScroll() {
    if (scrollState) return;

    const htmlStyle = document.documentElement.style;
    const bodyStyle = document.body.style;
    const appScrollContainer =
        document.getElementById('main-content')?.parentElement ?? null;

    scrollState = {
        htmlOverflow: htmlStyle.overflow,
        bodyOverflow: bodyStyle.overflow,
        appOverflow: appScrollContainer?.style.overflow ?? null,
        appScrollContainer,
    };

    htmlStyle.overflow = 'hidden';
    bodyStyle.overflow = 'hidden';
    if (appScrollContainer) appScrollContainer.style.overflow = 'hidden';
}

function unlockScroll() {
    if (!scrollState) return;

    document.documentElement.style.overflow = scrollState.htmlOverflow;
    document.body.style.overflow = scrollState.bodyOverflow;
    if (scrollState.appScrollContainer && scrollState.appOverflow !== null) {
        scrollState.appScrollContainer.style.overflow = scrollState.appOverflow;
    }
    scrollState = null;
}

async function enterFullscreen() {
    await nextTick();

    if (props.mode !== 'fullscreen') return;

    const element = rootRef.value;
    if (!(element instanceof HTMLDialogElement) || element.open) return;

    lockScroll();
    element.showModal();
    openedDialog = element;
    document.addEventListener('focusin', recoverFocus);
}

function leaveFullscreen() {
    document.removeEventListener('focusin', recoverFocus);
    if (openedDialog?.open) openedDialog.close();
    openedDialog = null;
    unlockScroll();
}

watch(
    () => props.mode,
    async (mode, previousMode) => {
        if (mode === 'fullscreen') {
            await enterFullscreen();
            return;
        }
        if (previousMode === 'fullscreen') leaveFullscreen();
    },
    { flush: 'post' },
);

onMounted(() => {
    if (props.mode === 'fullscreen') void enterFullscreen();
});

onUnmounted(() => {
    leaveFullscreen();
});

function focusableElements(): HTMLElement[] {
    const root = rootRef.value;
    if (!root) return [];

    return Array.from(
        root.querySelectorAll<HTMLElement>(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
    ).filter(
        (item) =>
            !item.closest('[hidden], [inert]') &&
            item.getClientRects().length > 0,
    );
}

function trapTab(event: KeyboardEvent) {
    const root = rootRef.value;
    if (!root) return;

    const items = focusableElements();
    const first = items[0] ?? root;
    const last = items.at(-1) ?? root;
    const activeElement = document.activeElement;

    if (
        items.length === 0 ||
        !root.contains(activeElement) ||
        (event.shiftKey && activeElement === first) ||
        (!event.shiftKey && activeElement === last)
    ) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    }
}

function recoverFocus(event: FocusEvent) {
    const root = rootRef.value;
    if (!root || !fullscreen.value) return;
    if (root.contains(event.target as Node)) return;

    (focusableElements()[0] ?? root).focus();
}

function isTopmostDialog(): boolean {
    const root = rootRef.value;
    if (!root) return false;

    const otherDialogs = Array.from(
        document.querySelectorAll<HTMLElement>(
            'dialog[open], [aria-modal="true"]',
        ),
    ).filter((element) => element !== root && !root.contains(element));

    if (otherDialogs.length === 0) return true;

    return !otherDialogs.some((element) =>
        element.contains(document.activeElement),
    );
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Tab' && fullscreen.value) {
        if (!isTopmostDialog()) return;
        trapTab(event);
        return;
    }

    if (event.key !== 'Escape') return;
    if (event.isComposing || event.keyCode === 229) return;
    if (!isTopmostDialog()) return;

    event.preventDefault();
    event.stopPropagation();

    if (props.confirmingNewConversation) {
        cancelNewConversation();
        return;
    }

    if (fullscreen.value) emit('minimize');
    else emit('close');
}

function onCancel() {}

function selectSuggestion(label: string) {
    emit('select-suggestion', label);
    void nextTick(() => composerRef.value?.focus());
}

function submit() {
    if (!props.canSend || pending.value || unavailable.value) return;
    emit('submit');
}

function cancelNewConversation() {
    emit('cancel-new-conversation');
    void nextTick(() => newConversationButton.value?.focus());
}

function confirmNewConversation() {
    emit('confirm-new-conversation');
    void nextTick(() => composerRef.value?.focus());
}

watch(
    () => props.confirmingNewConversation,
    async (confirming) => {
        if (!confirming) return;
        await nextTick();
        confirmCancelButton.value?.focus();
    },
);
</script>

<template>
    <component
        :is="fullscreen ? 'dialog' : 'section'"
        id="chatbot-panel"
        ref="rootRef"
        class="min-w-0"
        :class="
            fullscreen
                ? 'bg-app-bg dark:bg-navy-bg fixed inset-0 z-[70] m-0 flex h-dvh max-h-none w-full max-w-none flex-col border-0 p-0 text-slate-900 shadow-xl dark:text-slate-100'
                : 'dark:bg-navy-surface fixed right-6 bottom-6 z-40 flex h-[min(580px,calc(100dvh-3rem))] w-[min(400px,calc(100vw-3rem))] flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lg dark:border-slate-800'
        "
        :role="fullscreen ? undefined : 'region'"
        :aria-modal="fullscreen ? 'true' : undefined"
        aria-label="Asisten SIPTA"
        lang="id"
        :style="panelStyle"
        @keydown="onKeydown"
        @cancel.prevent="onCancel"
    >
        <header
            class="dark:bg-navy-surface min-h-[68px] shrink-0 border-b border-slate-200 bg-white px-3 py-2 dark:border-slate-800"
            :class="fullscreen ? 'px-4 sm:px-6' : ''"
            :style="headerStyle"
        >
            <div
                class="mx-auto flex w-full max-w-[800px] items-center justify-between gap-2"
            >
                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                    <span
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm"
                        aria-hidden="true"
                    >
                        <MessageCircle class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <h2
                            class="text-[18px] leading-snug font-semibold text-slate-900 dark:text-white"
                        >
                            Asisten SIPTA
                        </h2>
                        <p
                            class="text-xs leading-relaxed text-slate-600 dark:text-slate-300"
                        >
                            Bantuan akademik
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center justify-end gap-1.5">
                    <button
                        v-if="!fullscreen"
                        type="button"
                        class="group relative inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-xl text-blue-600 transition-colors hover:bg-blue-50 hover:text-blue-700 dark:text-blue-400 dark:hover:bg-slate-800 dark:hover:text-blue-300"
                        aria-label="Layar penuh"
                        title="Layar penuh"
                        @click="emit('fullscreen')"
                    >
                        <Maximize2
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span
                            aria-hidden="true"
                            class="pointer-events-none absolute top-full right-0 z-30 mt-1 rounded-lg bg-slate-900 px-2 py-1 text-xs font-medium whitespace-nowrap text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
                        >
                            Layar penuh
                        </span>
                    </button>
                    <button
                        v-if="fullscreen"
                        type="button"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="emit('minimize')"
                    >
                        <ArrowLeft
                            v-if="isMobile"
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <Minimize2
                            v-else
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ minimizeLabel }}</span>
                    </button>
                    <button
                        v-if="hasConversationContent"
                        ref="newConversationButton"
                        type="button"
                        class="group relative inline-flex h-11 min-w-11 cursor-pointer items-center justify-center rounded-xl text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        :class="
                            fullscreen && !isMobile
                                ? 'w-auto gap-1.5 px-3'
                                : 'w-11'
                        "
                        aria-label="Percakapan baru"
                        title="Percakapan baru"
                        @click="emit('new-conversation')"
                    >
                        <SquarePen
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span
                            v-if="fullscreen && !isMobile"
                            class="text-sm font-semibold"
                        >
                            Percakapan baru
                        </span>
                        <span
                            v-if="!fullscreen || isMobile"
                            aria-hidden="true"
                            class="pointer-events-none absolute top-full right-0 z-30 mt-1 rounded-lg bg-slate-900 px-2 py-1 text-xs font-medium whitespace-nowrap text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
                        >
                            Percakapan baru
                        </span>
                    </button>
                    <button
                        v-if="!fullscreen || !isMobile"
                        type="button"
                        class="group relative inline-flex h-11 min-w-11 cursor-pointer items-center justify-center rounded-xl text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                        :class="
                            fullscreen && !isMobile
                                ? 'w-auto gap-1.5 px-3'
                                : 'w-11'
                        "
                        aria-label="Tutup"
                        title="Tutup"
                        @click="emit('close')"
                    >
                        <X class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span
                            v-if="fullscreen && !isMobile"
                            class="text-sm font-semibold"
                        >
                            Tutup
                        </span>
                        <span
                            v-if="!fullscreen || isMobile"
                            aria-hidden="true"
                            class="pointer-events-none absolute top-full right-0 z-30 mt-1 rounded-lg bg-slate-900 px-2 py-1 text-xs font-medium whitespace-nowrap text-white opacity-0 shadow-lg transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"
                        >
                            Tutup
                        </span>
                    </button>
                </div>
            </div>
        </header>

        <div
            v-if="messages.length === 0"
            class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 sm:px-6"
        >
            <ChatWelcome
                :suggestions="suggestions"
                :mode="mode"
                @select-suggestion="selectSuggestion"
            />
        </div>
        <ChatMessages v-else :messages="messages" />

        <footer
            class="dark:bg-navy-surface shrink-0 border-t border-slate-200 bg-white px-3 py-2 dark:border-slate-800"
            :class="fullscreen ? 'px-4 sm:px-6' : ''"
            :style="footerStyle"
        >
            <div class="mx-auto w-full max-w-[800px]">
                <div
                    v-if="confirmingNewConversation"
                    role="group"
                    aria-labelledby="chatbot-reset-title"
                    class="dark:bg-navy-bg mb-3 rounded-xl border border-slate-300 bg-slate-50 p-3 dark:border-slate-700"
                >
                    <p
                        id="chatbot-reset-title"
                        class="text-sm font-semibold text-slate-900 dark:text-white"
                    >
                        Mulai percakapan baru?
                    </p>
                    <p
                        class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                    >
                        Pesan dan draf yang ada akan dihapus.
                    </p>
                    <div class="mt-3 flex flex-wrap justify-end gap-2">
                        <button
                            ref="confirmCancelButton"
                            type="button"
                            class="min-h-11 cursor-pointer rounded-xl border border-slate-500 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-400 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="cancelNewConversation"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            class="min-h-11 cursor-pointer rounded-xl bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700 active:bg-blue-800"
                            @click="confirmNewConversation"
                        >
                            Mulai baru
                        </button>
                    </div>
                </div>

                <div
                    id="chatbot-status"
                    role="status"
                    aria-live="polite"
                    aria-atomic="true"
                    class="mb-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                    :aria-busy="pending"
                >
                    <p
                        v-if="status !== 'error'"
                        class="flex min-w-0 flex-1 items-center gap-1.5"
                    >
                        <LoaderCircle
                            v-if="pending"
                            class="h-4 w-4 shrink-0 animate-spin text-blue-600 motion-reduce:animate-none dark:text-blue-400"
                            aria-hidden="true"
                        />
                        <span class="min-w-0">
                            {{ statusMessage }}
                        </span>
                    </p>
                    <Link
                        :href="guidanceHref"
                        class="inline-flex min-h-11 shrink-0 cursor-pointer items-center gap-1.5 rounded-xl px-2 py-2 font-semibold text-blue-600 underline-offset-4 hover:underline dark:text-blue-400"
                        @click="emit('guidance')"
                    >
                        Panduan layanan
                    </Link>
                </div>

                <div
                    v-if="status === 'error'"
                    role="alert"
                    class="mb-2 rounded-xl border border-rose-300 bg-rose-50 px-3 py-2.5 text-sm leading-relaxed text-rose-950 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-100"
                >
                    <div class="flex items-start gap-2">
                        <CircleAlert
                            class="mt-0.5 h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400"
                            aria-hidden="true"
                        />
                        <p class="min-w-0 flex-1 [overflow-wrap:anywhere]">
                            {{ errorMessage || statusMessage }}
                        </p>
                    </div>
                    <div class="mt-1.5 flex justify-end">
                        <button
                            type="button"
                            class="min-h-11 cursor-pointer rounded-xl px-3 py-2 font-semibold underline-offset-4 hover:underline disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="!canRetry"
                            @click="emit('retry')"
                        >
                            Coba lagi
                        </button>
                    </div>
                </div>

                <ChatComposer
                    ref="composerRef"
                    :model-value="draft"
                    :can-send="canSend"
                    :pending="pending"
                    :unavailable="unavailable"
                    @update:model-value="emit('update:draft', $event)"
                    @submit="submit"
                />
            </div>
        </footer>
    </component>
</template>
