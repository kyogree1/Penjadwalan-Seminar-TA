import { expect, test } from 'bun:test';
import { readFileSync } from 'node:fs';

import {
    chatbotSuggestions,
    resolveSuggestionRole,
    suggestionsForRole,
} from '../../resources/js/data/chatbotSuggestions';
import {
    UNAVAILABLE_MESSAGE,
    useChatbot,
} from '../../resources/js/composables/useChatbot';

const syntheticMessage = {
    id: 'synthetic-1',
    sender: 'user',
    text: 'Contoh pertanyaan sintetis',
};

test('initial state is closed, empty, and honestly unavailable', () => {
    const chatbot = useChatbot();

    expect(chatbot.mode.value).toBe('closed');
    expect(chatbot.draft.value).toBe('');
    expect(chatbot.messages.value).toEqual([]);
    expect(chatbot.status.value).toBe('unavailable');
    expect(chatbot.statusMessage.value).toBe(UNAVAILABLE_MESSAGE);
    expect(chatbot.canSend.value).toBe(false);
    expect(UNAVAILABLE_MESSAGE).toBe('Chatbot belum tersedia.');
    expect(UNAVAILABLE_MESSAGE).not.toContain('Panduan layanan');
});

test('compact, fullscreen, close, and reopen retain shared draft and messages', () => {
    const chatbot = useChatbot();

    chatbot.open();
    expect(chatbot.mode.value).toBe('compact');

    chatbot.draft.value = 'Draf yang sedang ditulis';
    chatbot.messages.value = [syntheticMessage];
    chatbot.toFullscreen();
    expect(chatbot.mode.value).toBe('fullscreen');

    chatbot.minimize();
    expect(chatbot.mode.value).toBe('compact');
    expect(chatbot.draft.value).toBe('Draf yang sedang ditulis');
    expect(chatbot.messages.value).toEqual([syntheticMessage]);

    chatbot.close();
    expect(chatbot.mode.value).toBe('closed');
    expect(chatbot.draft.value).toBe('Draf yang sedang ditulis');
    expect(chatbot.messages.value).toEqual([syntheticMessage]);

    chatbot.open();
    expect(chatbot.mode.value).toBe('compact');
    expect(chatbot.draft.value).toBe('Draf yang sedang ditulis');
    expect(chatbot.messages.value).toEqual([syntheticMessage]);
});

test('mobile opens fullscreen; narrow promotes compact; widening does not shrink fullscreen', () => {
    const chatbot = useChatbot();

    chatbot.isMobile.value = true;
    chatbot.open();
    expect(chatbot.mode.value).toBe('fullscreen');
    chatbot.minimize();
    expect(chatbot.mode.value).toBe('closed');

    chatbot.isMobile.value = false;
    chatbot.open();
    chatbot.toFullscreen();
    chatbot.isMobile.value = true;
    expect(chatbot.mode.value).toBe('fullscreen');
    chatbot.isMobile.value = false;
    expect(chatbot.mode.value).toBe('fullscreen');
});

test('reset clears conversation and returns to closed without changing production availability', () => {
    const chatbot = useChatbot();

    chatbot.open();
    chatbot.draft.value = 'Draf';
    chatbot.messages.value = [syntheticMessage];
    chatbot.errorMessage.value = 'Kesalahan contoh';
    chatbot.reset();

    expect(chatbot.mode.value).toBe('closed');
    expect(chatbot.draft.value).toBe('');
    expect(chatbot.messages.value).toEqual([]);
    expect(chatbot.errorMessage.value).toBe('');
    expect(chatbot.status.value).toBe('unavailable');
});

test('suggestions append on a new line, preserve existing text, focus responsibility stays in panel, and never send', () => {
    const chatbot = useChatbot();

    chatbot.selectSuggestion('Cara daftar Sempro');
    expect(chatbot.draft.value).toBe('Cara daftar Sempro');

    chatbot.draft.value = 'Draf yang sudah ada';
    chatbot.selectSuggestion('Panduan layanan');
    expect(chatbot.draft.value).toBe('Draf yang sudah ada\nPanduan layanan');
    expect(chatbot.messages.value).toEqual([]);
    expect(chatbot.submitMessage()).toBe(false);
    expect(chatbot.draft.value).toContain('Draf yang sudah ada');
});

test('submission handler independently rejects empty, whitespace, pending, and unavailable drafts', () => {
    const chatbot = useChatbot();

    chatbot.draft.value = '';
    expect(chatbot.canSend.value).toBe(false);
    expect(chatbot.submitMessage()).toBe(false);

    chatbot.draft.value = '   \n  ';
    expect(chatbot.canSend.value).toBe(false);
    expect(chatbot.submitMessage()).toBe(false);

    chatbot.draft.value = 'Pertanyaan sintetis';
    expect(chatbot.canSend.value).toBe(false); // production is unavailable
    expect(chatbot.submitMessage()).toBe(false);
    expect(chatbot.draft.value).toBe('Pertanyaan sintetis');

    chatbot.status.value = 'idle';
    expect(chatbot.canSend.value).toBe(true);
    expect(chatbot.submitMessage()).toBe(false); // no transport in Stage A
    expect(chatbot.messages.value).toEqual([]);
    expect(chatbot.draft.value).toBe('Pertanyaan sintetis');

    chatbot.status.value = 'pending';
    expect(chatbot.canSend.value).toBe(false);
    expect(chatbot.submitMessage()).toBe(false);
});

test('retry is not exposed or callable while unavailable; error presentation has seams but no invented request', () => {
    const chatbot = useChatbot();

    expect(chatbot.canRetry.value).toBe(false);
    expect(chatbot.retry()).toBe(false);

    chatbot.status.value = 'error';
    chatbot.draft.value = 'Draf yang perlu dipertahankan';
    expect(chatbot.canSend.value).toBe(true);
    expect(chatbot.canRetry.value).toBe(true);
    expect(chatbot.retry()).toBe(false);
    expect(chatbot.draft.value).toBe('Draf yang perlu dipertahankan');
});

test('new conversation reset requires confirmation only when messages or draft exist and keeps unavailable', () => {
    const chatbot = useChatbot();

    chatbot.requestNewConversation();
    expect(chatbot.confirmingNewConversation.value).toBe(false);

    chatbot.draft.value = '   ';
    chatbot.requestNewConversation();
    expect(chatbot.confirmingNewConversation.value).toBe(true);

    chatbot.cancelNewConversation();
    expect(chatbot.confirmingNewConversation.value).toBe(false);
    expect(chatbot.draft.value).toBe('   ');

    chatbot.messages.value = [syntheticMessage];
    chatbot.requestNewConversation();
    expect(chatbot.confirmingNewConversation.value).toBe(true);
    chatbot.confirmNewConversation();

    expect(chatbot.messages.value).toEqual([]);
    expect(chatbot.draft.value).toBe('');
    expect(chatbot.confirmingNewConversation.value).toBe(false);
    expect(chatbot.status.value).toBe('unavailable');
});

test('role-aware suggestions match verified navigation topics and safe fallbacks', () => {
    expect(suggestionsForRole('mahasiswa')).toEqual([
        'Cara daftar Sempro',
        'Persyaratan Sidang TA',
        'Cara mengisi logbook',
        'Informasi jadwal',
    ]);
    expect(suggestionsForRole('dosen')).toEqual([
        'Cara memberikan penilaian',
        'Cara menyetujui logbook',
        'Informasi jadwal ujian',
    ]);
    expect(suggestionsForRole('kaprodi')).toEqual([
        'Membuat periode',
        'Plotting jadwal',
        'Meninjau pengajuan',
    ]);
    expect(suggestionsForRole('koordinator')).toEqual(
        suggestionsForRole('kaprodi'),
    );
    expect(suggestionsForRole('tendik')).toEqual([
        'Verifikasi berkas',
        'Mengelola akun mahasiswa',
        'Import data mahasiswa',
    ]);
    expect(suggestionsForRole('mahasiswa', false)).toEqual(
        chatbotSuggestions.generic,
    );
    expect(suggestionsForRole(undefined)).toEqual(chatbotSuggestions.generic);
    expect(suggestionsForRole('unknown')).toEqual(chatbotSuggestions.generic);
    expect(resolveSuggestionRole('koordinator')).toBe('kaprodi');
    expect(resolveSuggestionRole('mahasiswa')).not.toBe('generic');
});

test('chatbot rendering is Vue-escaped, uses verified guidance, and has no production simulation', () => {
    const root = readFileSync(
        'resources/js/Components/AcademicChatbot.vue',
        'utf8',
    );
    const componentFiles = [
        root,
        readFileSync(
            'resources/js/Components/Chatbot/ChatLauncher.vue',
            'utf8',
        ),
        readFileSync('resources/js/Components/Chatbot/ChatPanel.vue', 'utf8'),
        readFileSync('resources/js/Components/Chatbot/ChatWelcome.vue', 'utf8'),
        readFileSync(
            'resources/js/Components/Chatbot/ChatMessages.vue',
            'utf8',
        ),
        readFileSync(
            'resources/js/Components/Chatbot/ChatComposer.vue',
            'utf8',
        ),
    ];
    const combined = componentFiles.join('\n');

    expect(root).toContain('v-if="user"');
    expect(root).toContain('/panduan');
    expect(root).not.toContain('setTimeout');
    expect(root).not.toContain('Akmal');
    expect(root).not.toContain('30 Oktober');
    expect(combined).not.toContain('v-html');
    expect(combined).not.toContain('localStorage');
    expect(combined).not.toContain('sessionStorage');
    expect(combined).toContain('Butuh bantuan?');
    expect(combined).toContain('Asisten SIPTA');
    expect(combined).toContain('Bantuan akademik');
    expect(combined).toContain('Ada yang bisa dibantu?');
    expect(combined).toContain('Layar penuh');
    expect(combined).toContain('Perkecil');
    expect(combined).toContain('Kembali');
    expect(combined).toContain('Percakapan baru');
    expect(combined).toContain('Tutup');
    expect(combined).toContain('Panduan layanan');
    expect(combined).toContain('Pesan untuk Asisten SIPTA');
    expect(combined).toContain('Kirim');
    expect(UNAVAILABLE_MESSAGE).toBe('Chatbot belum tersedia.');
});

test('composer keyboard implementation preserves IME, Shift+Enter, repeated key, and disabled-send guards', () => {
    const source = readFileSync(
        'resources/js/Components/Chatbot/ChatComposer.vue',
        'utf8',
    );

    expect(source).toContain("event.key !== 'Enter' || event.shiftKey");
    expect(source).toContain('event.isComposing');
    expect(source).toContain('event.keyCode === 229');
    expect(source).toContain('event.repeat');
    expect(source).toContain('if (!props.canSend) return');
    expect(source).toContain(':disabled="!canSend"');
    expect(source).toContain('<textarea');
    expect(source).toContain('<label');
    expect(source).toContain('min-h-11');
    expect(source).not.toContain(':aria-disabled="!canSend"');
});

test('fullscreen presentation uses native modal dialog, shared content, dvh, safe areas, scrolling, and topmost Escape', () => {
    const source = readFileSync(
        'resources/js/Components/Chatbot/ChatPanel.vue',
        'utf8',
    );

    expect(source).toContain("fullscreen ? 'dialog' : 'section'");
    expect(source).toContain('showModal');
    expect(source).toContain('aria-modal');
    expect(source).toContain('h-dvh');
    expect(source).toContain('max-w-[800px]');
    expect(source).toContain('min-h-0');
    expect(source).toContain('min-w-0');
    expect(source).toContain('overscroll-contain');
    expect(source).toContain('env(safe-area-inset-');
    expect(source).toContain('overflow-y-auto');
    expect(source).toContain('isTopmostDialog');
    expect(source).toContain('stopPropagation');
    expect(source).toContain('preventDefault');
    expect(source).toContain('@cancel.prevent');
    expect(source).toContain("emit('minimize')");
    expect(source).toContain("emit('close')");
    expect(source).toContain('document.body.style.overflow');
    expect(source).toContain('appScrollContainer');
});

test('Stage A.2 refines header, concise status, compact topics, conversational composer, and conditional reset', () => {
    const panel = readFileSync(
        'resources/js/Components/Chatbot/ChatPanel.vue',
        'utf8',
    );
    const composer = readFileSync(
        'resources/js/Components/Chatbot/ChatComposer.vue',
        'utf8',
    );
    const welcome = readFileSync(
        'resources/js/Components/Chatbot/ChatWelcome.vue',
        'utf8',
    );

    expect(panel).toContain('min-h-[68px]');
    expect(panel.match(/<header[\s\S]*?<\/header>/)?.[0]).not.toContain(
        'flex-wrap',
    );
    expect(panel).toContain('v-if="hasConversationContent"');
    expect(panel).toContain('aria-label="Layar penuh"');
    expect(panel).toContain('aria-label="Percakapan baru"');
    expect(panel).toContain('aria-label="Tutup"');
    expect(panel).toContain('group-focus-visible:opacity-100');
    expect(panel).toContain('SquarePen');
    expect(panel).toContain('v-if="fullscreen && !isMobile"');
    expect(panel).toContain("emit('close')");

    expect(composer).toContain('rows="1"');
    expect(composer).toContain('maxHeight');
    expect(composer).toContain('scrollHeight');
    expect(composer).toContain('max-h-32');
    expect(composer).toContain('resize-none');
    expect(composer).toContain('disabled:bg-slate-100');
    expect(composer).not.toContain('disabled:opacity-50');
    expect(composer).not.toContain('Enter untuk kirim');
    expect(composer).not.toContain('Shift+Enter');
    expect(composer).not.toContain('chatbot-composer-help');

    expect(welcome).toContain(
        'Tanyakan seputar Tugas Akhir dan layanan akademik.',
    );
    expect(welcome).not.toContain('Periksa isi pesan sebelum mengirim');
    expect(welcome).toContain('min-h-12');
    expect(welcome).toContain('text-left');
    expect(welcome).toContain('iconForSuggestion');
    expect(welcome).toContain("mode === 'fullscreen' ? 'md:grid-cols-2'");
});

test('Stage B keeps full identity, single composer focus, conditional reset sizing, restoration, and safe async transitions', () => {
    const panel = readFileSync(
        'resources/js/Components/Chatbot/ChatPanel.vue',
        'utf8',
    );
    const composer = readFileSync(
        'resources/js/Components/Chatbot/ChatComposer.vue',
        'utf8',
    );
    const header = panel.match(/<header[\s\S]*?<\/header>/)?.[0] ?? '';

    expect(header).toContain('Asisten SIPTA');
    expect(header).toContain('Bantuan akademik');
    expect(header).not.toContain('truncate');
    expect(header).toContain('SquarePen');
    expect(header).not.toContain('RotateCcw');

    const resetButtonStart = panel.indexOf('aria-label="Percakapan baru"');
    const newConversationStart = panel.lastIndexOf('<button', resetButtonStart);
    const newConversation = panel.slice(
        newConversationStart,
        panel.indexOf('</button>', resetButtonStart),
    );
    expect(newConversation).toContain('v-if="hasConversationContent"');
    expect(newConversation).toMatch(
        /fullscreen && !isMobile\s*\?\s*'w-auto gap-1\.5 px-3'\s*:\s*'w-11'/,
    );
    expect(newConversation).toMatch(
        /<span\s+v-if="fullscreen && !isMobile"\s+class="text-sm font-semibold"/,
    );
    expect(newConversation).toContain('v-if="!fullscreen || isMobile"');

    expect(composer).toContain('focus-within:outline-2');
    expect(composer).toContain('focus-within:outline-offset-2');
    expect(composer).toContain('focus-within:outline-[#1d4ed8]');
    expect(composer).toContain('focus-visible:outline-hidden!');
    expect(composer).not.toContain('focus-within:border-blue-600');
    expect(composer).not.toContain('dark:focus-within:border-blue-400');

    expect(panel).toContain("if (props.mode !== 'fullscreen') return;");
    expect(panel).toContain(
        "function confirmNewConversation() {\n    emit('confirm-new-conversation');\n    void nextTick(() => composerRef.value?.focus());",
    );
    expect(panel).toContain('cancelNewConversation();');
});

test('Stage B completes message rendering, transcript scroll memory, status seams, identity reset, and panel keyboard guards', () => {
    const root = readFileSync(
        'resources/js/Components/AcademicChatbot.vue',
        'utf8',
    );
    const panel = readFileSync(
        'resources/js/Components/Chatbot/ChatPanel.vue',
        'utf8',
    );
    const messages = readFileSync(
        'resources/js/Components/Chatbot/ChatMessages.vue',
        'utf8',
    );

    expect(messages).toContain("'Anda' : 'Asisten SIPTA'");
    expect(messages).toContain('[overflow-wrap:anywhere] whitespace-pre-wrap');
    expect(messages).toContain('max-w-[85%]');
    expect(messages).toContain('{{ message.text }}');
    expect(messages).toContain(':key="message.id"');

    expect(messages).toContain('savedTranscript');
    expect(messages).toContain('savedTranscript.messages === props.messages');
    expect(messages).toContain('onBeforeUnmount(saveTranscriptPosition)');
    expect(messages).toContain('remaining < 96');

    expect(panel).toContain(':aria-busy="pending"');
    expect(panel).toContain('aria-atomic="true"');
    expect(panel).toContain('role="alert"');
    expect(panel).toContain(':disabled="!canRetry"');
    expect(panel).toContain('Coba lagi');

    expect(panel).toContain('event.isComposing || event.keyCode === 229');

    expect(root).toContain('watch(userKey, () => {');
    expect(root).toContain('reset()');
    expect(root).toContain('function hasBlockingDialog');
    expect(root).toContain('restoreFocusToLauncher');

    const chatbot = useChatbot();
    chatbot.status.value = 'pending';
    expect(chatbot.statusMessage.value).toBe('Sedang memproses.');
    chatbot.status.value = 'error';
    chatbot.errorMessage.value = 'Koneksi gagal.';
    expect(chatbot.statusMessage.value).toBe('Koneksi gagal.');
    chatbot.errorMessage.value = '';
    expect(chatbot.statusMessage.value).toBe('Terjadi kesalahan. Coba lagi.');
});

test('Stage C.1 consolidates one accessible error alert and shows a reduced-motion pending indicator', () => {
    const panel = readFileSync(
        'resources/js/Components/Chatbot/ChatPanel.vue',
        'utf8',
    );

    const errorStart = panel.indexOf('v-if="status === \'error\'"');
    const errorBlock = panel.slice(
        errorStart,
        panel.indexOf('ChatComposer', errorStart),
    );
    expect(errorBlock).toContain('role="alert"');
    expect(errorBlock).toContain('CircleAlert');
    expect(errorBlock).toContain('aria-hidden="true"');
    expect(errorBlock).toContain('{{ errorMessage || statusMessage }}');
    expect(errorBlock).not.toContain('{{ statusMessage }}</p>');
    expect(errorBlock).not.toContain('p-3');
    expect(errorBlock).not.toContain('mt-2 min-h-11');

    expect(panel).toContain(
        'v-if="status !== \'error\'"\n                        class="flex min-w-0 flex-1 items-center gap-1.5"',
    );
    expect(panel).toContain('role="status"');
    expect(panel).toContain('aria-live="polite"');
    expect(panel).toContain(':aria-busy="pending"');
    expect(panel).toContain('Panduan layanan');

    const pendingIndicator = panel.match(/<LoaderCircle[\s\S]*?\/>/)?.[0];
    expect(pendingIndicator).toBeTruthy();
    expect(pendingIndicator).toContain('v-if="pending"');
    expect(pendingIndicator).toContain('animate-spin');
    expect(pendingIndicator).toContain('motion-reduce:animate-none');
    expect(pendingIndicator).toContain('aria-hidden="true"');
    expect(panel).toContain(
        "pending = computed(() => props.status === 'pending')",
    );
    expect(panel).not.toContain('setTimeout');

    expect(panel).toContain(':disabled="!canRetry"');
    expect(panel).not.toContain(':disabled="!canRetry || !canSend"');
});

test('floating launcher is a 56px circular SIPTA blue icon button with name, tooltip, safe placement, and guarded single mount', () => {
    const launcher = readFileSync(
        'resources/js/Components/Chatbot/ChatLauncher.vue',
        'utf8',
    );
    const root = readFileSync(
        'resources/js/Components/AcademicChatbot.vue',
        'utf8',
    );
    const layout = readFileSync('resources/js/Layouts/AppLayout.vue', 'utf8');
    const chatbot = readFileSync(
        'resources/js/composables/useChatbot.ts',
        'utf8',
    );

    expect(launcher).toContain('MessageCircle');
    expect(launcher).toContain('aria-label="Butuh bantuan?"');
    expect(launcher).toContain('title="Butuh bantuan?"');
    expect(launcher).toContain('h-14 w-14');
    expect(launcher).toContain('rounded-full');
    expect(launcher).toContain('bg-blue-600');
    expect(launcher).toContain('text-white');
    expect(launcher).toContain('hover:bg-blue-700');
    expect(launcher).toContain('fixed');
    expect(launcher).toContain('right-6');
    expect(launcher).toContain('bottom-6');
    expect(launcher).toContain('z-40');
    expect(launcher).toContain('env(safe-area-inset-right)');
    expect(launcher).toContain('env(safe-area-inset-bottom)');
    expect(launcher).not.toContain('<span>');

    expect(root).toContain('v-if="user"');
    expect(root).toContain('v-if="mode === \'closed\'"');
    expect(root).toContain('@open="onOpen"');
    expect(root).toContain('function hasBlockingDialog');
    expect(root).toContain('if (hasBlockingDialog()) return;');
    expect(root).toContain('function restoreFocusToLauncher');
    expect(root).toContain('launcherRef.value?.focus()');
    expect(root).toContain('restoreFocusToLauncher();');
    expect(root).toContain('watch(userKey, () => {');
    expect(root).toContain('reset()');

    expect(chatbot).toContain("const mode = ref<ChatMode>('closed');");
    expect(chatbot).toContain(
        "mode.value = isMobile.value ? 'fullscreen' : 'compact';",
    );

    expect((layout.match(/<AcademicChatbot\s*\/>/g) ?? []).length).toBe(1);
});

test('message rendering keeps sender labels, escaping, multiline wrapping, and scroll behavior', () => {
    const messages = readFileSync(
        'resources/js/Components/Chatbot/ChatMessages.vue',
        'utf8',
    );

    expect(messages).toContain("'Anda' : 'Asisten SIPTA'");
    expect(messages).toContain('{{ message.text }}');
    expect(messages).not.toContain('v-html');
    expect(messages).toContain('[overflow-wrap:anywhere] whitespace-pre-wrap');
    expect(messages).toContain('max-w-[85%]');
    expect(messages).toContain('overscroll-contain');
    expect(messages).toContain('overflow-y-auto');
    expect(messages).toContain('remaining < 96');
});
