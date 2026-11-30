<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { GuardianDashboardData, GuardianEducationProfile } from './guardian-dashboard-types';
import {
    ArrowRight, BookOpen, CalendarDays, ClipboardCheck, Clock3, GraduationCap,
    ShieldCheck, UserRound, UsersRound, Zap,
} from 'lucide-vue-next';

const props = defineProps<{ dashboard: GuardianDashboardData }>();
const levels: Record<string, string> = {
    sd: 'SD / MI', smp: 'SMP / MTs', sma: 'SMA / MA', smk: 'SMK / MAK',
    d1: 'Diploma 1 (D1)', d2: 'Diploma 2 (D2)', d3: 'Diploma 3 (D3)', d4: 'Diploma 4 (D4)',
    s1: 'Sarjana (S1)', s2: 'Magister (S2)', s3: 'Doktor (S3)',
};
const levelName = (value: string | null) => value ? (levels[value] ?? 'Belum diisi') : 'Belum diisi';
const profileFields = (profile: GuardianEducationProfile) => [
    { label: 'Jenjang saat ini', value: levelName(profile.education_level) },
    { label: 'Program studi / jurusan', value: profile.study_program },
    { label: 'Asal institusi', value: profile.institution_name },
    { label: 'Target pendidikan', value: levelName(profile.target_education_level) },
    { label: 'Bidang minat', value: profile.interest_area },
];
const cards = computed(() => [
    { label: 'Member Terhubung', icon: UsersRound, value: props.dashboard.connected_count, note: 'Hubungan disetujui dan akun aktif', tint: 'bg-blue-50 text-blue-600' },
    { label: 'Permintaan Pendampingan', icon: ShieldCheck, value: props.dashboard.pending_count, note: 'Menunggu persetujuan Member', tint: 'bg-violet-50 text-violet-600' },
    { label: 'Pendaftaran Aktif', icon: ClipboardCheck, value: null, note: 'Tracker belum tersedia', tint: 'bg-orange-50 text-orange-600' },
    { label: 'Deadline Terdekat', icon: Clock3, value: null, note: 'Monitoring belum tersedia', tint: 'bg-green-50 text-green-600' },
] as const);
const actions = [
    { label: 'Cari Beasiswa', href: '/beasiswa', icon: GraduationCap },
    { label: 'Jelajahi Event', href: '/event', icon: CalendarDays },
    { label: 'Baca Artikel', href: '/artikel', icon: BookOpen },
    { label: 'Pengaturan Akun', href: '/settings/profile', icon: UserRound },
] as const;
</script>

<template>
    <main id="guardian-main" class="mx-auto max-w-[1540px] space-y-5 px-4 py-6 sm:px-6 lg:px-7">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#3a40c4]">Dashboard Guardian</p>
                <h2 class="mt-1 text-xl font-extrabold tracking-tight sm:text-2xl">Ringkasan Pendampingan Beasiswa</h2>
            </div>
            <Link v-if="dashboard.can_request" href="/guardian/links" class="shrink-0 rounded-xl bg-[#3439c1] px-4 py-2.5 text-xs font-bold text-white transition hover:bg-indigo-800">Hubungkan Member</Link>
            <Link v-else href="/guardian/links" class="shrink-0 rounded-xl border border-indigo-200 px-4 py-2.5 text-xs font-bold text-indigo-700">Lihat Hubungan</Link>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="card in cards" :key="card.label" class="rounded-2xl border border-[#e4e9f3] bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex size-11 items-center justify-center rounded-xl" :class="card.tint"><component :is="card.icon" :size="21" aria-hidden="true" /></span>
                    <span class="rounded-full px-2 py-1 text-[10px] font-semibold" :class="card.value === null ? 'bg-slate-100 text-slate-500' : 'bg-green-50 text-green-700'">{{ card.value === null ? 'Segera' : 'Aktual' }}</span>
                </div>
                <h3 class="mt-4 text-sm font-bold">{{ card.label }}</h3>
                <p class="mt-1 text-2xl font-extrabold" :class="card.value === null ? 'text-slate-400' : 'text-[#111b38]'" :aria-label="card.value === null ? 'Belum tersedia' : undefined">{{ card.value ?? '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ card.note }}</p>
            </article>
        </div>
        <div class="grid items-start gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <section aria-labelledby="guardian-linked" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><h3 id="guardian-linked" class="text-base font-extrabold sm:text-lg">Member yang Didampingi</h3><p class="mt-1 text-xs leading-5 text-slate-500">Kelola hubungan pendampingan pendidikan dan beasiswa.</p></div>
                        <Link href="/guardian/links" class="text-xs font-bold text-[#3439c1] hover:underline">Kelola hubungan <ArrowRight :size="14" class="inline" aria-hidden="true" /></Link>
                    </div>
                    <div v-if="!dashboard.members.length" class="mt-5 flex min-h-44 flex-col items-center justify-center rounded-2xl border border-dashed border-indigo-200 bg-gradient-to-r from-indigo-50/50 to-white px-5 py-8 text-center">
                        <span class="flex size-14 items-center justify-center rounded-2xl bg-white text-[#3439c1] shadow-sm"><UsersRound :size="27" aria-hidden="true" /></span>
                        <p class="mt-3 text-sm font-bold">Belum ada Member terhubung</p>
                        <p class="mt-2 max-w-lg text-xs leading-6 text-slate-500">Hubungkan Member menggunakan kode pendampingan dan tunggu persetujuannya.</p>
                    </div>
                    <div v-else class="mt-5 space-y-3">
                        <article v-for="member in dashboard.members" :key="member.id" class="rounded-2xl border border-[#e4e9f3] p-4">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-[#3439c1]"><UserRound :size="23" aria-hidden="true" /></span>
                                <div class="min-w-0 flex-1"><p class="break-words text-sm font-extrabold">{{ member.name }}</p><p class="mt-1 text-xs text-slate-500">Member yang memberikan persetujuan</p></div>
                                <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">Terhubung</span>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2 text-xs">
                                <span class="rounded-lg bg-slate-50 px-2 py-1 text-slate-700">Izin profil: {{ member.can_view_profile ? 'Ya' : 'Tidak' }}</span>
                                <span class="rounded-lg bg-slate-50 px-2 py-1 text-slate-700">Izin progres: {{ member.can_view_progress ? 'Ya' : 'Tidak' }}</span>
                            </div>
                            <details v-if="member.can_view_profile && member.profile" class="mt-4 rounded-xl border border-indigo-100 bg-[#f5f7ff] p-3">
                                <summary class="cursor-pointer text-sm font-bold text-[#3439c1]">Lihat Profil Pendidikan</summary>
                                <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div v-for="field in profileFields(member.profile)" :key="field.label" class="min-w-0"><dt class="text-xs text-slate-500">{{ field.label }}</dt><dd class="mt-1 break-words text-sm font-semibold">{{ field.value || 'Belum diisi' }}</dd></div>
                                </dl>
                            </details>
                            <p v-else class="mt-3 text-xs text-slate-500">{{ member.can_view_profile ? 'Profil pendidikan belum tersedia.' : 'Member belum memberikan izin melihat profil pendidikan.' }}</p>
                        </article>
                        <p v-if="dashboard.connected_count > dashboard.members.length" class="text-xs text-slate-500">Menampilkan {{ dashboard.members.length }} hubungan terbaru dari {{ dashboard.connected_count }}. <Link href="/guardian/links" class="font-bold text-indigo-700 hover:underline">Lihat semua hubungan</Link>.</p>
                    </div>
                </section>
                <div class="grid gap-4 md:grid-cols-2">
                    <section aria-labelledby="guardian-progress" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                        <h3 id="guardian-progress" class="flex items-center gap-2 text-sm font-extrabold"><ClipboardCheck :size="19" class="text-[#315add]" aria-hidden="true" /> Progress Persiapan Beasiswa</h3>
                        <div class="mt-5 rounded-xl bg-slate-50 px-4 py-5"><p class="text-sm font-semibold">Monitoring belum aktif</p><p class="mt-2 text-xs leading-5 text-slate-500">Progres hanya dapat diakses setelah Tracker dan izin Member tersedia.</p></div>
                    </section>
                    <section aria-labelledby="guardian-deadlines" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                        <h3 id="guardian-deadlines" class="flex items-center gap-2 text-sm font-extrabold"><CalendarDays :size="19" class="text-[#315add]" aria-hidden="true" /> Deadline Penting</h3>
                        <div class="mt-5 rounded-xl bg-slate-50 px-4 py-5"><p class="text-sm font-semibold">Pemantauan tenggat belum aktif</p><p class="mt-2 text-xs leading-5 text-slate-500">Tenggat pendaftaran akan mengikuti data Tracker yang diizinkan.</p></div>
                    </section>
                </div>
                <section aria-labelledby="guardian-requests" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <h3 id="guardian-requests" class="flex items-center gap-2 text-base font-extrabold"><ShieldCheck :size="20" class="text-[#315add]" aria-hidden="true" /> Permintaan Pendampingan</h3>
                    <p class="mt-2 text-xs leading-6 text-slate-500">{{ dashboard.pending_count }} permintaan menunggu persetujuan Member. <Link href="/guardian/links" class="font-bold text-indigo-700 hover:underline">Lihat permintaan</Link>.</p>
                </section>
            </div>
            <div class="space-y-4">
                <section aria-labelledby="guardian-privacy" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <div class="flex items-start gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><ShieldCheck :size="23" aria-hidden="true" /></span>
                        <div><h3 id="guardian-privacy" class="text-base font-extrabold">Privasi &amp; Persetujuan</h3><p class="mt-1 text-xs leading-5 text-slate-500">Pendampingan dengan akses yang terkontrol.</p></div>
                    </div>
                    <div class="mt-4 rounded-xl bg-[#f5f7ff] px-4 py-3"><p class="text-sm font-bold text-[#3439c1]">Akses berdasarkan persetujuan</p><p class="mt-2 text-xs leading-5 text-slate-500">Profil pendidikan terbatas hanya tampil jika Member mengizinkan. Progres beasiswa belum tersedia sampai Tracker aktif. Izin diperiksa kembali pada setiap permintaan ke server.</p></div>
                </section>
                <section aria-labelledby="guardian-actions" class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <h3 id="guardian-actions" class="flex items-center gap-2 text-base font-extrabold"><Zap :size="20" class="text-[#315add]" aria-hidden="true" /> Aksi Cepat</h3>
                    <div class="mt-4 grid grid-cols-2 gap-2.5">
                        <Link v-for="action in actions" :key="action.href" :href="action.href" class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-xl border border-[#e6ebf5] bg-[#f9faff] p-2 text-center text-xs font-bold transition hover:border-indigo-200 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-500"><component :is="action.icon" :size="23" class="text-[#2b58d9]" aria-hidden="true" />{{ action.label }}</Link>
                    </div>
                </section>
                <section class="rounded-2xl bg-gradient-to-br from-[#3039b9] to-[#6374eb] p-5 text-white shadow-sm" aria-labelledby="guardian-guide">
                    <h3 id="guardian-guide" class="text-sm font-extrabold">Panduan Pendampingan</h3><p class="mt-2 text-xs leading-6 text-indigo-100">Jelajahi artikel dan informasi beasiswa untuk membantu persiapan pendidikan.</p><Link href="/artikel" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-white px-3 py-2 text-xs font-bold text-[#3439c1] transition hover:bg-indigo-50">Baca artikel <ArrowRight :size="14" aria-hidden="true" /></Link>
                </section>
            </div>
        </div>
        <p class="pb-3 text-center text-[11px] text-slate-400">MENTORA &middot; Dashboard Guardian</p>
    </main>
</template>
