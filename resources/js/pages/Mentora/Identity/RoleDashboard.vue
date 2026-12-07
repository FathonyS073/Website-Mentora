<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    ArrowRight, BookOpen, CalendarDays, ChevronRight, CircleHelp, ClipboardCheck, FileText, GraduationCap, Pencil,
    LayoutDashboard, LogOut, Menu, Settings, ShieldCheck, UserRound, UsersRound, X,
} from 'lucide-vue-next';
import MentoraBrand from '@/components/mentora/MentoraBrand.vue';
import GuardianDashboardContent from '@/components/mentora/GuardianDashboardContent.vue';
import EditorDashboardContent from '@/components/mentora/EditorDashboardContent.vue';
import VerifierDashboardContent from '@/components/mentora/VerifierDashboardContent.vue';
import type { GuardianDashboardData } from '@/components/mentora/guardian-dashboard-types';
import type { EditorDashboardData, EditorPublicContentSummary } from '@/components/mentora/editor-dashboard-types';
import type { VerifierDashboardData } from '@/components/mentora/verifier-dashboard-types';
import type { PublicContentSummary } from '@/components/mentora/public-content-summary-types';

// Even if app.ts installs a fallback layout, the S2-01F4 installer also adds
// this page to the MENTORA layout-exclusion list.
defineOptions({ layout: null });

type RoleCode = 'guardian' | 'editor' | 'verifier' | 'admin' | 'superadmin';
type QuickLink = { label: string; href: string };
const props = defineProps<{
    account: { name: string };
    role: { code: RoleCode; label: string; description: string; notice: string };
    quickLinks: QuickLink[];
    guardianDashboard?: GuardianDashboardData;
    editorDashboard?: EditorDashboardData;
    editorPublicContent?: EditorPublicContentSummary;
    verifierDashboard?: VerifierDashboardData;
    verifierPublicContent?: PublicContentSummary;
}>();

const mobileMenuOpen = ref(false);
const firstName = computed(() => props.account.name.trim().split(/\s+/)[0] || props.role.label);
const initials = computed(() => props.account.name.trim().split(/\s+/).slice(0, 2)
    .map((part) => part.slice(0, 1)).join('').toUpperCase() || 'M');
const dashboardUrl = computed(() => `/${props.role.code}/dashboard`);
const guardianNav = [
    { label: 'Member Terhubung', icon: UsersRound },
    { label: 'Permintaan Pendampingan', icon: ShieldCheck },
    { label: 'Progress Beasiswa', icon: BookOpen },
] as const;
const editorNav = [
    { label: 'Kelola Beasiswa', icon: GraduationCap, access: 'scholarship' },
    { label: 'Kelola Artikel & Panduan', icon: BookOpen, access: 'article' },
    { label: 'Kelola Event & Webinar', icon: CalendarDays, access: 'event' },
    { label: 'Draft Konten', icon: FileText, access: null },
    { label: 'Status Verifikasi', icon: ClipboardCheck, access: null },
    { label: 'Revisi Konten', icon: Pencil, access: null },
] as const;
const verifierNav = [
    { label: 'Antrean Verifikasi', icon: ClipboardCheck },
    { label: 'Verifikasi Beasiswa', icon: GraduationCap },
    { label: 'Verifikasi Artikel', icon: BookOpen },
    { label: 'Verifikasi Event', icon: CalendarDays },
    { label: 'Permintaan Revisi', icon: Pencil },
    { label: 'Riwayat Verifikasi', icon: FileText },
] as const;
const navLinks = computed(() => [
    { label: 'Dashboard', href: dashboardUrl.value, icon: LayoutDashboard, active: true },
    ...(props.role.code === 'superadmin'
        ? [{ label: 'Manajemen Pengguna', href: '/superadmin/users', icon: UsersRound, active: false }]
        : []),
    { label: props.role.code === 'editor' ? 'Beasiswa Publik' : 'Beasiswa', href: '/beasiswa', icon: BookOpen, active: false },
    { label: props.role.code === 'editor' ? 'Event Publik' : 'Event', href: '/event', icon: CalendarDays, active: false },
    ...(['editor', 'verifier'].includes(props.role.code) ? [{ label: 'Artikel Publik', href: '/artikel', icon: BookOpen, active: false }] : []),
    { label: 'Pengaturan Akun', href: '/settings/profile', icon: Settings, active: false },
]);
</script>

<template>
    <Head :title="`Dashboard ${role.label} - MENTORA`" />

    <div class="min-h-screen bg-[#f7f9fe] font-sans text-[#111b38] antialiased">
        <button
            v-if="mobileMenuOpen" type="button" aria-label="Tutup menu navigasi"
            class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden"
            @click="mobileMenuOpen = false"
        />

        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-[#e6ebf5] bg-white transition-transform duration-200 lg:translate-x-0"
            :class="mobileMenuOpen ? 'translate-x-0' : '-translate-x-full'"
            :aria-label="`Navigasi ${role.label}`"
        >
            <div class="flex h-20 shrink-0 items-center justify-between border-b border-slate-100 px-6">
                <Link href="/" aria-label="Beranda MENTORA"><MentoraBrand /></Link>
                <button type="button" aria-label="Tutup menu" class="p-2 lg:hidden" @click="mobileMenuOpen = false"><X :size="20" /></button>
            </div>
            <nav class="flex-1 overflow-y-auto px-3 py-5" aria-label="Menu dashboard">
                <p class="px-3 pb-2 text-[11px] font-bold uppercase tracking-widest text-slate-400">MENU {{ role.label }}</p>
                <template v-for="item in navLinks" :key="item.href">
                <Link
                    :href="item.href"
                    :aria-current="item.active ? 'page' : undefined"
                    class="mb-1 flex min-h-11 items-center gap-3 rounded-xl px-3 text-[13px] font-semibold transition focus-visible:outline-2 focus-visible:outline-blue-500"
                    :class="item.active ? 'bg-[#2b6dff] text-white' : 'text-slate-700 hover:bg-blue-50'"
                    @click="mobileMenuOpen = false"
                >
                    <component :is="item.icon" :size="18" aria-hidden="true" />
                    <span>{{ item.label }}</span>
                </Link>
                <template v-if="role.code === 'editor' && item.active">
                    <span v-for="entry in editorNav" :key="entry.label" aria-disabled="true" class="mb-1 flex min-h-11 items-center gap-2 rounded-xl px-3 text-[13px] font-medium text-slate-400">
                        <component :is="entry.icon" :size="18" class="shrink-0" aria-hidden="true" />
                        <span class="min-w-0 flex-1">{{ entry.label }}</span>
                        <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold">{{ entry.access && !editorDashboard?.draftAccess[entry.access] ? 'Terbatas' : 'Segera' }}</span>
                    </span>
                </template>
                <template v-if="role.code === 'verifier' && item.active">
                    <span v-for="entry in verifierNav" :key="entry.label" aria-disabled="true" class="mb-1 flex min-h-11 items-center gap-2 rounded-xl px-3 text-[13px] font-medium text-slate-400">
                        <component :is="entry.icon" :size="18" class="shrink-0" aria-hidden="true" />
                        <span class="min-w-0 flex-1">{{ entry.label }}</span>
                        <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold">Segera</span>
                    </span>
                </template>
                <template v-if="role.code === 'guardian' && item.active">
                    <template v-for="entry in guardianNav" :key="entry.label">
                        <Link v-if="entry.label !== 'Progress Beasiswa'" href="/guardian/links" class="mb-1 flex min-h-11 items-center gap-2 rounded-xl px-3 text-[13px] font-semibold text-slate-700 hover:bg-blue-50" @click="mobileMenuOpen = false">
                            <component :is="entry.icon" :size="18" class="shrink-0" aria-hidden="true" />
                            <span class="min-w-0 flex-1">{{ entry.label }}</span>
                        </Link>
                        <span v-else aria-disabled="true" class="mb-1 flex min-h-11 items-center gap-2 rounded-xl px-3 text-[13px] font-medium text-slate-400">
                            <component :is="entry.icon" :size="18" class="shrink-0" aria-hidden="true" />
                            <span class="min-w-0 flex-1">{{ entry.label }}</span>
                            <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold">Segera</span>
                        </span>
                    </template>
                </template>
                </template>
            </nav>
            <div class="border-t border-slate-100 p-4">
                <Link href="/logout" method="post" as="button" class="flex min-h-10 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-red-600 transition hover:bg-red-50">
                    <LogOut :size="18" aria-hidden="true" /> Keluar
                </Link>
                <p class="mt-3 text-[11px] text-slate-400">MENTORA · Akses sesuai RBAC</p>
            </div>
        </aside>

        <div class="lg:pl-64">
            <header class="flex min-h-20 items-center justify-between gap-4 border-b border-[#e6ebf5] bg-white px-5 py-4 md:px-8">
                <div class="flex items-center gap-3">
                    <button type="button" aria-label="Buka navigasi" class="rounded-xl p-2 hover:bg-blue-50 lg:hidden" @click="mobileMenuOpen = true"><Menu :size="22" /></button>
                    <div>
                        <h1 class="text-lg font-extrabold tracking-tight sm:text-2xl">Selamat datang, {{ firstName }}!</h1>
                        <p class="mt-1 text-xs text-slate-500">{{ role.code === 'guardian' ? 'Dampingi perjalanan pendidikan dan persiapan beasiswa Member.' : `Ruang kerja ${role.label} di MENTORA` }}</p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                    <span class="hidden items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 sm:flex">
                        <ShieldCheck :size="16" /> {{ role.label }}
                    </span>
                    <span class="flex size-10 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700" :aria-label="account.name">{{ initials }}</span>
                </div>
            </header>

            <GuardianDashboardContent v-if="role.code === 'guardian' && guardianDashboard" :dashboard="guardianDashboard" />
            <EditorDashboardContent v-else-if="role.code === 'editor' && editorDashboard && editorPublicContent" :dashboard="editorDashboard" :public-content="editorPublicContent" />
            <VerifierDashboardContent v-else-if="role.code === 'verifier' && verifierDashboard && verifierPublicContent" :dashboard="verifierDashboard" :public-content="verifierPublicContent" />
            <main v-else class="mx-auto max-w-7xl px-5 py-8 md:px-8">
                <div class="mb-6 flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide text-indigo-600">
                    <LayoutDashboard :size="16" aria-hidden="true" /> Dashboard {{ role.label }}
                </div>
                <section class="rounded-2xl border border-[#e3e9f5] bg-white p-6 shadow-sm md:p-8">
                    <div class="flex items-start gap-4">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-[#3439c1]"><ShieldCheck :size="25" aria-hidden="true" /></span>
                        <div>
                            <h2 class="text-xl font-extrabold tracking-tight md:text-2xl">{{ role.description }}</h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Akunmu telah memiliki akses {{ role.label }}. Fitur operasional role ini akan disiapkan sesuai tahapan pengembangan.</p>
                        </div>
                    </div>
                    <div class="mt-6 flex items-start gap-3 rounded-xl border border-indigo-100 bg-[#f5f7ff] px-4 py-4">
                        <CircleHelp :size="19" class="mt-0.5 shrink-0 text-indigo-600" aria-hidden="true" />
                        <div>
                            <p class="text-sm font-extrabold text-indigo-800">Dashboard sementara</p>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ role.notice }}</p>
                            <p class="mt-2 text-xs leading-5 text-slate-500">Tidak ada statistik, antrean, atau tugas fiktif yang ditampilkan pada tahap ini.</p>
                        </div>
                    </div>
                </section>

                <section class="mt-6 rounded-2xl border border-[#e3e9f5] bg-white p-6 shadow-sm" aria-labelledby="quick-links-title">
                    <h2 id="quick-links-title" class="flex items-center gap-2 text-lg font-extrabold"><UserRound :size="20" class="text-indigo-600" /> Akses yang tersedia</h2>
                    <p class="mt-1 text-xs text-slate-500">Hanya halaman yang sudah tersedia dalam sistem.</p>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        <Link
                            v-for="item in quickLinks" :key="item.href" :href="item.href"
                            class="flex min-h-16 items-center justify-between gap-3 rounded-xl border border-[#e4e9f3] bg-[#fcfdff] px-4 py-3 text-sm font-bold text-[#3439c1] transition hover:border-indigo-200 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-500"
                        >
                            {{ item.label }} <ArrowRight :size="17" aria-hidden="true" />
                        </Link>
                    </div>
                </section>
                <div class="mt-6 flex items-center gap-2 text-xs text-slate-500">
                    <ChevronRight :size="15" aria-hidden="true" /> Role diperiksa kembali pada setiap permintaan halaman, bukan hanya setelah login.
                </div>
            </main>
        </div>
    </div>
</template>
