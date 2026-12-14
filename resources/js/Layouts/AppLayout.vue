<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

import AcademicChatbot from '@/Components/AcademicChatbot.vue';
import MobileNav from '@/Layouts/partials/MobileNav.vue';
import Sidebar from '@/Layouts/partials/Sidebar.vue';
import Topbar from '@/Layouts/partials/Topbar.vue';

interface Props {
    title?: string;
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Dashboard',
});

const page = usePage();
const pageTitle = computed(() => {
    if (props.title && props.title !== 'Dashboard') {
        return props.title;
    }
    const component = page.component || '';
    if (
        component.startsWith('Kaprodi/Mahasiswa') ||
        component.startsWith('Kaprodi/Dosen')
    ) {
        return 'Data Master';
    }
    if (
        component.startsWith('Dosen/Sempro') ||
        component.startsWith('Dosen/Sidang') ||
        page.url.startsWith('/dosen/penilaian')
    ) {
        return 'Penjadwalan';
    }
    if (
        component.startsWith('Dosen/Bimbingan') ||
        page.url.startsWith('/dosen/bimbingan') ||
        page.url.startsWith('/kaprodi/bimbingan')
    ) {
        return 'Bimbingan Tugas Akhir';
    }
    if (
        component.startsWith('Kaprodi/Persetujuan') ||
        component.startsWith('Dosen/Persetujuan') ||
        page.url.startsWith('/kaprodi/persetujuan') ||
        page.url.startsWith('/dosen/persetujuan')
    ) {
        if (
            page.url.includes('section=sempro') ||
            page.url.startsWith('/kaprodi/sempro')
        ) {
            return 'Persetujuan Sempro';
        }
        if (
            page.url.includes('section=sidang') ||
            page.url.startsWith('/kaprodi/sidang')
        ) {
            return 'Persetujuan Sidang TA';
        }
        if (
            page.url.includes('section=reschedule') ||
            page.url.startsWith('/kaprodi/reschedule')
        ) {
            return 'Permohonan Reschedule';
        }
        return 'Persetujuan Judul TA';
    }
    if (
        component.startsWith('Kaprodi/Plotting') ||
        page.url.includes('/plotting')
    ) {
        return 'Penjadwalan & Plotting';
    }
    if (
        component.startsWith('Kaprodi/Periode') ||
        page.url.includes('/periods')
    ) {
        return 'Periode Gelombang';
    }
    if (
        component.startsWith('Katalog') ||
        component.startsWith('Panduan') ||
        component.startsWith('Prosedur') ||
        page.url.startsWith('/katalog') ||
        page.url.startsWith('/panduan') ||
        page.url.startsWith('/prosedur')
    ) {
        return 'Prosedur & Katalog';
    }
    if (page.url.startsWith('/kaprodi/penjadwalan')) {
        return 'Penjadwalan & Plotting';
    }
    return props.title || 'Dashboard';
});

const mobileMenuOpen = ref(false);
const sidebarCollapsed = ref(false);
</script>

<template>
    <div
        class="bg-app-bg dark:bg-navy-bg flex h-screen w-full overflow-hidden font-sans text-slate-800 antialiased transition-colors duration-200 dark:text-slate-100"
    >
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded-lg focus:bg-white focus:p-3 focus:text-blue-700"
            >Lewati ke konten utama</a
        >
        <!-- 1. DESKTOP SIDEBAR -->
        <Sidebar
            :collapsed="sidebarCollapsed"
            @toggle-collapse="sidebarCollapsed = !sidebarCollapsed"
        />

        <!-- 2. MAIN APP CONTENT CONTAINER -->
        <div class="flex h-screen min-w-0 flex-1 flex-col overflow-hidden">
            <!-- TOP NAVBAR -->
            <Topbar
                :title="pageTitle"
                @toggle-mobile-menu="mobileMenuOpen = !mobileMenuOpen"
            />

            <!-- MOBILE NAV DRAWER -->
            <MobileNav :open="mobileMenuOpen" @close="mobileMenuOpen = false" />

            <!-- 3. SCROLLABLE CONTENT WRAPPER -->
            <div
                class="flex flex-1 flex-col justify-between overflow-x-hidden overflow-y-auto"
            >
                <!-- MAIN PAGE CONTENT BODY -->
                <main
                    id="main-content"
                    tabindex="-1"
                    class="min-w-0 flex-1 p-4 pb-24 lg:p-8 lg:pb-24"
                >
                    <slot />
                </main>

                <!-- FOOTER -->
                <footer
                    class="dark:bg-navy-surface/50 shrink-0 border-t border-slate-200/80 bg-white/50 px-4 py-4 text-center text-xs text-slate-500 sm:px-8 sm:pr-24 dark:border-slate-800 dark:text-slate-400"
                >
                    <div
                        class="flex flex-col items-center justify-between gap-2 sm:flex-row"
                    >
                        <div class="flex items-center gap-4">
                            <Link
                                href="/panduan"
                                class="transition-colors hover:text-blue-600"
                            >
                                Panduan Layanan
                            </Link>
                            <span>•</span>
                            <Link
                                href="/prosedur"
                                class="transition-colors hover:text-blue-600"
                            >
                                SOP & Prosedur TA
                            </Link>
                        </div>
                        <p>© 2026 Program Studi Informatika ITK • SIPTA IF</p>
                    </div>
                </footer>
            </div>
        </div>

        <!-- 4. FLOATING ACADEMIC AI CHATBOT WIDGET -->
        <AcademicChatbot />
    </div>
</template>
