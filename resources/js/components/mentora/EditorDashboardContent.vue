<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { EditorDashboardData, EditorContentType, EditorPublicContentSummary } from './editor-dashboard-types';

const props = defineProps<{ dashboard: EditorDashboardData; publicContent: EditorPublicContentSummary }>();
import { ArrowRight, BookOpen, CalendarDays, ClipboardCheck, FileText, GraduationCap, Pencil, Plus, ShieldCheck, UserRound, Zap } from 'lucide-vue-next';

const cards = [
    { key: 'draft', label: 'Draft Konten', icon: FileText, note: 'Pengelolaan draft belum tersedia', tint: 'bg-blue-50 text-blue-600' },
    { key: 'review', label: 'Menunggu Verifikasi', icon: ClipboardCheck, note: 'Alur verifikasi belum tersedia', tint: 'bg-violet-50 text-violet-600' },
    { key: 'revision', label: 'Perlu Revisi', icon: Pencil, note: 'Alur revisi belum tersedia', tint: 'bg-orange-50 text-orange-600' },
    { key: 'published', label: 'Konten Terpublikasi', icon: BookOpen, note: 'Seluruh konten publik MENTORA', tint: 'bg-green-50 text-green-600' },
] as const;
const modules = [
    { label: 'Beasiswa', icon: GraduationCap, access: 'scholarship', note: 'Siapkan informasi, persyaratan, dan sumber beasiswa.', href: '/beasiswa' },
    { label: 'Artikel & Panduan', icon: BookOpen, access: 'article', note: 'Siapkan artikel edukasi dan panduan persiapan beasiswa.', href: '/artikel' },
    { label: 'Event & Webinar', icon: CalendarDays, access: 'event', note: 'Siapkan informasi kegiatan, jadwal, dan webinar.', href: '/event' },
] as const;
const actions = [
    { label: 'Katalog Beasiswa', href: '/beasiswa', icon: GraduationCap },
    { label: 'Artikel Publik', href: '/artikel', icon: BookOpen },
    { label: 'Event Publik', href: '/event', icon: CalendarDays },
    { label: 'Pengaturan Akun', href: '/settings/profile', icon: UserRound },
] as const;

const contentLabels: Record<EditorContentType, string> = {
    scholarship: 'Beasiswa', article: 'Artikel & Panduan', event: 'Event & Webinar',
};
const numberFormat = new Intl.NumberFormat('id-ID');
const publicationDate = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'Asia/Jakarta' });
function share(type: EditorContentType): number {
    return props.publicContent.total > 0 ? (props.publicContent.counts[type] / props.publicContent.total) * 100 : 0;
}
function formatDate(value: string | null): string {
    if (value === null) return 'Tanggal publikasi tidak tercatat';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Tanggal publikasi tidak tercatat' : publicationDate.format(date);
}
</script>

<template>
    <main id="editor-main" class="mx-auto max-w-[1540px] space-y-5 px-4 py-6 sm:px-6 lg:px-7">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#3a40c4]">Dashboard Editor</p>
                <h2 class="mt-1 text-xl font-extrabold tracking-tight sm:text-2xl">Ringkasan Pengelolaan Konten</h2>
            </div>
            <button type="button" disabled class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-[#3439c1] px-4 py-2.5 text-xs font-bold text-white opacity-50"><Plus :size="16" aria-hidden="true" /> Buat Konten Baru</button>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="card in cards" :key="card.label" class="rounded-2xl border border-[#e4e9f3] bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex size-11 items-center justify-center rounded-xl" :class="card.tint"><component :is="card.icon" :size="21" aria-hidden="true" /></span>
                    <span v-if="card.key === 'published'" class="rounded-full bg-green-50 px-2 py-1 text-[10px] font-semibold text-green-700">Aktual</span>
                    <span v-else class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500">Segera</span>
                </div>
                <h3 class="mt-4 text-sm font-bold">{{ card.label }}</h3>
                <p v-if="card.key === 'published'" class="mt-1 text-2xl font-extrabold tabular-nums text-[#111b38]">{{ numberFormat.format(props.publicContent.total) }}</p>
                <p v-else class="mt-1 text-2xl font-extrabold text-slate-400" aria-label="Belum tersedia">&mdash;</p>
                <p class="mt-1 text-xs text-slate-500">{{ card.note }}</p>
            </article>
        </div>
        <div class="grid items-start gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <section aria-labelledby="editor-modules" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><h3 id="editor-modules" class="text-base font-extrabold sm:text-lg">Pengelolaan Konten</h3><p class="mt-1 text-xs leading-5 text-slate-500">Siapkan konten berkualitas untuk pengguna MENTORA.</p></div>
                        <span class="rounded-full bg-violet-50 px-3 py-1.5 text-[11px] font-semibold text-violet-700">Dalam pengembangan</span>
                    </div>
                    <div class="mt-5 grid gap-3 md:grid-cols-3">
                        <article v-for="item in modules" :key="item.label" class="flex flex-col rounded-xl border border-[#e6ebf5] bg-[#f9faff] p-4">
                            <component :is="item.icon" :size="24" class="text-[#315add]" aria-hidden="true" />
                            <h4 class="mt-3 text-sm font-bold">{{ item.label }}</h4>
                            <p class="mt-2 self-start rounded-full px-2 py-1 text-[10px] font-semibold" :class="props.dashboard.draftAccess[item.access] ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600'">{{ props.dashboard.draftAccess[item.access] ? 'Izin draft tersedia' : 'Izin draft tidak tersedia' }}</p>
                            <p class="mt-3 text-xl font-extrabold tabular-nums text-[#3439c1]">{{ numberFormat.format(props.publicContent.counts[item.access]) }} <span class="text-[11px] font-medium text-slate-500">konten publik</span></p>
                            <p class="mt-2 flex-1 text-xs leading-5 text-slate-500">{{ item.note }}</p>
                            <Link :href="item.href" class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-[#3439c1] hover:underline">Lihat halaman publik <ArrowRight :size="14" aria-hidden="true" /></Link>
                        </article>
                    </div>
                </section>
                <section aria-labelledby="editor-distribution" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <h3 id="editor-distribution" class="text-base font-extrabold sm:text-lg">Distribusi Konten Terpublikasi</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Ringkasan seluruh konten publik platform, bukan kepemilikan Editor.</p>
                    <div v-if="props.publicContent.total === 0" class="mt-4 rounded-xl border border-dashed border-indigo-200 bg-[#f9faff] p-5 text-center text-sm text-slate-500">Belum ada konten terpublikasi.</div>
                    <div v-else class="mt-5 space-y-4">
                        <div v-for="item in modules" :key="item.access">
                            <div class="mb-2 flex items-center justify-between gap-3 text-xs">
                                <span class="font-semibold">{{ item.label }}</span>
                                <span class="tabular-nums text-slate-600">{{ numberFormat.format(props.publicContent.counts[item.access]) }} &middot; {{ share(item.access).toFixed(1) }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                <div class="h-full rounded-full" :class="item.access === 'scholarship' ? 'bg-[#3439c1]' : item.access === 'article' ? 'bg-[#6374eb]' : 'bg-[#a5b4fc]'" :style="{ width: share(item.access) + '%' }" />
                            </div>
                        </div>
                    </div>
                </section>
                <section aria-labelledby="editor-recent-public" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <h3 id="editor-recent-public" class="text-base font-extrabold sm:text-lg">Konten Publik Terbaru</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Maksimal 5 konten berdasarkan tanggal publikasi. Data tanpa tanggal tampil terakhir.</p>
                    <p v-if="props.publicContent.recent.length === 0" class="mt-4 rounded-xl border border-dashed border-indigo-200 bg-[#f9faff] p-5 text-center text-sm text-slate-500">Belum ada konten publik untuk ditampilkan.</p>
                    <ul v-else class="mt-4 divide-y divide-slate-100">
                        <li v-for="item in props.publicContent.recent" :key="item.href" class="py-3">
                            <Link :href="item.href" class="group flex items-center gap-3 rounded-lg px-1 py-1 focus-visible:outline-2 focus-visible:outline-indigo-500">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-[#3439c1]"><component :is="item.type === 'scholarship' ? GraduationCap : item.type === 'article' ? BookOpen : CalendarDays" :size="19" aria-hidden="true" /></span>
                                <span class="min-w-0 flex-1"><span class="block break-words text-sm font-bold text-[#111b38] group-hover:text-[#3439c1]">{{ item.title }}</span><span class="mt-1 block text-xs text-slate-500">{{ contentLabels[item.type] }} &middot; {{ formatDate(item.publishedAt) }}</span></span>
                                <ArrowRight :size="16" class="shrink-0 text-[#3439c1]" aria-hidden="true" />
                            </Link>
                        </li>
                    </ul>
                </section>
                <section aria-labelledby="editor-drafts" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <h3 id="editor-drafts" class="text-base font-extrabold sm:text-lg">Aktivitas Draft Terbaru</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Pantau pekerjaan editorial setelah modul draft tersedia.</p>
                    <div class="mt-5 flex min-h-44 flex-col items-center justify-center rounded-2xl border border-dashed border-indigo-200 bg-gradient-to-r from-indigo-50/50 to-white px-5 py-8 text-center">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-white text-[#3439c1] shadow-sm"><FileText :size="27" aria-hidden="true" /></span>
                        <p class="mt-3 text-sm font-bold">Modul draft belum diaktifkan</p>
                        <p class="mt-2 max-w-lg text-xs leading-6 text-slate-500">Daftar draft milik Editor dan status revisi akan ditampilkan setelah workflow editorial terintegrasi.</p>
                    </div>
                </section>
            </div>
            <div class="space-y-4">
                <section aria-labelledby="editor-access" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <div class="flex items-start gap-3"><span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><ShieldCheck :size="23" aria-hidden="true" /></span><div><h3 id="editor-access" class="text-base font-extrabold">Hak Akses Editor</h3><p class="mt-1 text-xs leading-5 text-slate-500">Pemisahan tanggung jawab editorial.</p></div></div>
                    <div class="mt-4 rounded-xl bg-[#f5f7ff] px-4 py-3"><p class="text-sm font-bold text-[#3439c1]">Pengelolaan draft</p><p class="mt-2 text-xs leading-5 text-slate-500">Izin draft berikut dibaca dari RBAC pada saat halaman diminta. Izin bukan berarti modul CRUD sudah aktif.</p></div>
                    <ul class="mt-3 space-y-2" aria-label="Izin draft Editor">
                        <li v-for="item in modules" :key="item.access" class="flex items-center justify-between gap-2 text-xs">
                            <span>{{ item.label }}</span>
                            <span class="font-semibold" :class="props.dashboard.draftAccess[item.access] ? 'text-green-700' : 'text-slate-500'">{{ props.dashboard.draftAccess[item.access] ? 'Diizinkan' : 'Tidak diizinkan' }}</span>
                        </li>
                    </ul>
                    <p class="mt-4 border-t border-slate-100 pt-3 text-xs leading-5 text-slate-500">Dalam ruang kerja Editor, verifikasi, publikasi, dan penetapan role tidak tersedia. Workflow editorial belum aktif.</p>
                </section>
                <section aria-labelledby="editor-actions" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <h3 id="editor-actions" class="flex items-center gap-2 text-base font-extrabold"><Zap :size="20" class="text-[#315add]" aria-hidden="true" /> Aksi Cepat</h3>
                    <div class="mt-4 grid grid-cols-2 gap-2.5"><Link v-for="action in actions" :key="action.href" :href="action.href" class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-xl border border-[#e6ebf5] bg-[#f9faff] p-2 text-center text-xs font-bold transition hover:border-indigo-200 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-500"><component :is="action.icon" :size="23" class="text-[#2b58d9]" aria-hidden="true" />{{ action.label }}</Link></div>
                </section>
                <section aria-labelledby="editor-flow" class="rounded-2xl bg-gradient-to-br from-[#3039b9] to-[#6374eb] p-5 text-white shadow-sm"><h3 id="editor-flow" class="text-sm font-extrabold">Alur Editorial</h3><p class="mt-2 text-xs leading-6 text-indigo-100">Draft Editor &rarr; Verifikasi &rarr; Publikasi. Konten tidak dipublikasikan langsung oleh Editor.</p></section>
            </div>
        </div>
        <p class="pb-3 text-center text-[11px] text-slate-400">MENTORA &middot; Dashboard Editor</p>
    </main>
</template>
