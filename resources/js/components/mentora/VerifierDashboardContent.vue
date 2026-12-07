<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { VerifierDashboardData } from './verifier-dashboard-types';
import type { PublicContentType, PublicContentSummary } from './public-content-summary-types';
import { ArrowRight, BookOpen, CalendarDays, ClipboardCheck, Clock, FileText, GraduationCap, Pencil, ShieldCheck, UserRound, Zap } from 'lucide-vue-next';

const props = defineProps<{ dashboard: VerifierDashboardData; publicContent: PublicContentSummary }>();

const accessItems = [
    { key: 'review', label: 'Peninjauan konten' },
    { key: 'viewProfile', label: 'Lihat profil akun' },
    { key: 'updateProfile', label: 'Perbarui profil akun' },
] as const;

const cards = [
    { label: 'Menunggu Verifikasi', icon: ClipboardCheck, note: 'Antrean belum tersedia', tint: 'bg-blue-50 text-blue-600' },
    { label: 'Dalam Peninjauan', icon: Clock, note: 'Penugasan belum tersedia', tint: 'bg-violet-50 text-violet-600' },
    { label: 'Perlu Revisi', icon: Pencil, note: 'Alur revisi belum tersedia', tint: 'bg-orange-50 text-orange-600' },
    { label: 'Verifikasi Selesai', icon: ShieldCheck, note: 'Riwayat belum tersedia', tint: 'bg-green-50 text-green-600' },
] as const;
const modules = [
    { key: 'scholarship', label: 'Beasiswa', icon: GraduationCap, note: 'Periksa sumber, penyelenggara, persyaratan, dan jadwal.', href: '/beasiswa' },
    { key: 'article', label: 'Artikel & Panduan', icon: BookOpen, note: 'Periksa ketepatan informasi dan sumber pendukung.', href: '/artikel' },
    { key: 'event', label: 'Event & Webinar', icon: CalendarDays, note: 'Periksa penyelenggara, jadwal, dan informasi kegiatan.', href: '/event' },
] as const;
const actions = [
    { label: 'Katalog Beasiswa', href: '/beasiswa', icon: GraduationCap },
    { label: 'Artikel Publik', href: '/artikel', icon: BookOpen },
    { label: 'Event Publik', href: '/event', icon: CalendarDays },
    { label: 'Pengaturan Akun', href: '/settings/profile', icon: UserRound },
] as const;
const contentLabels: Record<PublicContentType, string> = {
    scholarship: 'Beasiswa', article: 'Artikel & Panduan', event: 'Event & Webinar',
};
const numberFormat = new Intl.NumberFormat('id-ID');
const publicationDate = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'Asia/Jakarta' });
function share(type: PublicContentType): number {
    return props.publicContent.total > 0 ? (props.publicContent.counts[type] / props.publicContent.total) * 100 : 0;
}
function formatDate(value: string | null): string {
    if (value === null) return 'Tanggal publikasi tidak tercatat';
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? 'Tanggal publikasi tidak tercatat' : publicationDate.format(date);
}
</script>

<template>
    <main id="verifier-main" class="mx-auto max-w-[1540px] space-y-5 px-4 py-6 sm:px-6 lg:px-7">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#3a40c4]">Dashboard Verifier</p>
                <h2 class="mt-1 text-xl font-extrabold tracking-tight sm:text-2xl">Ringkasan Verifikasi Konten</h2>
            </div>
            <button type="button" disabled class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-[#3439c1] px-4 py-2.5 text-xs font-bold text-white opacity-50"><ClipboardCheck :size="16" aria-hidden="true" /> Buka Antrean Verifikasi</button>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="card in cards" :key="card.label" class="rounded-2xl border border-[#e4e9f3] bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex size-11 items-center justify-center rounded-xl" :class="card.tint"><component :is="card.icon" :size="21" aria-hidden="true" /></span>
                    <span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500">Segera</span>
                </div>
                <h3 class="mt-4 text-sm font-bold">{{ card.label }}</h3>
                <p class="mt-1 text-2xl font-extrabold text-slate-400" aria-label="Belum tersedia">&mdash;</p>
                <p class="mt-1 text-xs text-slate-500">{{ card.note }}</p>
            </article>
        </div>
        <div class="grid items-start gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <section aria-labelledby="verifier-modules" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><h3 id="verifier-modules" class="text-base font-extrabold sm:text-lg">Ruang Lingkup Verifikasi</h3><p class="mt-1 text-xs leading-5 text-slate-500">Pastikan informasi MENTORA akurat dan dapat dipercaya.</p></div>
                        <span class="rounded-full bg-violet-50 px-3 py-1.5 text-[11px] font-semibold text-violet-700">Dalam pengembangan</span>
                    </div>
                    <div class="mt-5 grid gap-3 md:grid-cols-3">
                        <article v-for="item in modules" :key="item.label" class="flex flex-col rounded-xl border border-[#e6ebf5] bg-[#f9faff] p-4">
                            <component :is="item.icon" :size="24" class="text-[#315add]" aria-hidden="true" />
                            <h4 class="mt-3 text-sm font-bold">{{ item.label }}</h4>
                            <p class="mt-2 self-start rounded-full px-2 py-1 text-[10px] font-semibold" :class="props.dashboard.access.review ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600'">{{ props.dashboard.access.review ? 'Izin peninjauan tersedia' : 'Izin peninjauan tidak tersedia' }}</p>
                            <p class="mt-3 text-xl font-extrabold tabular-nums text-[#3439c1]">{{ numberFormat.format(props.publicContent.counts[item.key]) }} <span class="text-[11px] font-medium text-slate-500">konten publik</span></p>
                            <p class="mt-2 flex-1 text-xs leading-5 text-slate-500">{{ item.note }}</p>
                            <Link :href="item.href" class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-[#3439c1] hover:underline">Lihat halaman publik <ArrowRight :size="14" aria-hidden="true" /></Link>
                        </article>
                    </div>
                </section>
                <section aria-labelledby="verifier-queue" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <h3 id="verifier-queue" class="text-base font-extrabold sm:text-lg">Antrean Verifikasi Konten</h3>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Pantau konten yang diajukan oleh Editor setelah workflow tersedia.</p>
                    <div class="mt-5 flex min-h-44 flex-col items-center justify-center rounded-2xl border border-dashed border-indigo-200 bg-gradient-to-r from-indigo-50/50 to-white px-5 py-8 text-center">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-white text-[#3439c1] shadow-sm"><ClipboardCheck :size="27" aria-hidden="true" /></span>
                        <p class="mt-3 text-sm font-bold">Antrean verifikasi belum diaktifkan</p>
                        <p class="mt-2 max-w-lg text-xs leading-6 text-slate-500">Penugasan, hasil peninjauan, dan permintaan revisi akan tersedia setelah workflow editorial dikembangkan.</p>
                    </div>
                </section>
                <section aria-labelledby="verifier-distribution" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <h3 id="verifier-distribution" class="text-base font-extrabold sm:text-lg">Distribusi Konten Terpublikasi</h3>
                        <span class="rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700">{{ numberFormat.format(props.publicContent.total) }} konten publik</span>
                    </div>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Seluruh konten publik platform, bukan hasil verifikasi pribadi.</p>
                    <div v-if="props.publicContent.total === 0" class="mt-4 rounded-xl border border-dashed border-indigo-200 bg-[#f9faff] p-5 text-center text-sm text-slate-500">Belum ada konten terpublikasi.</div>
                    <div v-else class="mt-5 space-y-4">
                        <div v-for="item in modules" :key="item.key">
                            <div class="mb-2 flex items-center justify-between gap-3 text-xs">
                                <span class="font-semibold">{{ item.label }}</span>
                                <span class="tabular-nums text-slate-600">{{ numberFormat.format(props.publicContent.counts[item.key]) }} &middot; {{ share(item.key).toFixed(1) }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                <div class="h-full rounded-full" :class="item.key === 'scholarship' ? 'bg-[#3439c1]' : item.key === 'article' ? 'bg-[#6374eb]' : 'bg-[#a5b4fc]'" :style="{ width: share(item.key) + '%' }" />
                            </div>
                        </div>
                    </div>
                </section>
                <section aria-labelledby="verifier-recent-public" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <h3 id="verifier-recent-public" class="text-base font-extrabold sm:text-lg">Konten Publik Terbaru</h3>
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
                <section aria-labelledby="verifier-history" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <h3 id="verifier-history" class="flex items-center gap-2 text-base font-extrabold sm:text-lg"><FileText :size="20" class="text-[#315add]" aria-hidden="true" /> Riwayat Verifikasi</h3>
                    <p class="mt-4 rounded-xl bg-[#f5f7ff] p-4 text-xs leading-6 text-slate-500">Riwayat keputusan dan catatan revisi belum tersedia. Tidak ada riwayat contoh yang dihitung sebagai data nyata.</p>
                </section>
            </div>
            <div class="space-y-4">
                <section aria-labelledby="verifier-access" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <div class="flex items-start gap-3"><span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><ShieldCheck :size="23" aria-hidden="true" /></span><div><h3 id="verifier-access" class="text-base font-extrabold">Hak Akses Verifier</h3><p class="mt-1 text-xs leading-5 text-slate-500">Pemisahan tanggung jawab editorial.</p></div></div>
                    <div class="mt-4 rounded-xl bg-[#f5f7ff] px-4 py-3"><p class="text-sm font-bold text-[#3439c1]">Peninjauan konten</p><p class="mt-2 text-xs leading-5 text-slate-500">Izin berikut dibaca dari RBAC pada setiap permintaan halaman. Izin peninjauan bukan berarti workflow verifikasi sudah aktif.</p></div>
                    <ul class="mt-3 space-y-2" aria-label="Izin Verifier">
                        <li v-for="item in accessItems" :key="item.key" class="flex items-center justify-between gap-2 text-xs">
                            <span>{{ item.label }}</span>
                            <span class="font-semibold" :class="props.dashboard.access[item.key] ? 'text-green-700' : 'text-slate-500'">{{ props.dashboard.access[item.key] ? 'Diizinkan' : 'Tidak diizinkan' }}</span>
                        </li>
                    </ul>
                    <p class="mt-4 border-t border-slate-100 pt-3 text-xs leading-5 text-slate-500">Pembuatan draft, publikasi, dan penetapan role tidak tersedia di ruang kerja Verifier. Ringkasan izin profil tidak mengubah otorisasi halaman pengaturan akun.</p>
                </section>
                <section aria-labelledby="verifier-actions" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <h3 id="verifier-actions" class="flex items-center gap-2 text-base font-extrabold"><Zap :size="20" class="text-[#315add]" aria-hidden="true" /> Aksi Cepat</h3>
                    <div class="mt-4 grid grid-cols-2 gap-2.5"><Link v-for="action in actions" :key="action.href" :href="action.href" class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-xl border border-[#e6ebf5] bg-[#f9faff] p-2 text-center text-xs font-bold transition hover:border-indigo-200 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-500"><component :is="action.icon" :size="23" class="text-[#2b58d9]" aria-hidden="true" />{{ action.label }}</Link></div>
                </section>
                <section aria-labelledby="verifier-flow" class="rounded-2xl bg-gradient-to-br from-[#3039b9] to-[#6374eb] p-5 text-white shadow-sm"><h3 id="verifier-flow" class="text-sm font-extrabold">Alur Editorial</h3><p class="mt-2 text-xs leading-6 text-indigo-100">Draft Editor &rarr; Verifikasi &rarr; Publikasi Admin. Konten yang memerlukan perbaikan dikembalikan kepada Editor.</p></section>
            </div>
        </div>
        <p class="pb-3 text-center text-[11px] text-slate-400">MENTORA &middot; Dashboard Verifier</p>
    </main>
</template>
