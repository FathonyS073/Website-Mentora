<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { ArrowLeft, CheckCircle2, KeyRound, ShieldCheck, UsersRound } from 'lucide-vue-next';
import MentoraBrand from '@/components/mentora/MentoraBrand.vue';

defineOptions({ layout: [] });
type Row = { id: number; status: 'pending' | 'approved' | 'rejected' | 'revoked'; available: boolean; name: string | null; email: string | null; can_view_profile: boolean; can_view_progress: boolean };
const props = defineProps<{ mode: 'member' | 'guardian'; accountName: string; canWrite: boolean; links: Row[]; pagination: { current: number; last: number }; issuedCode: string | null; notice: string | null }>();
const memberMode = computed(() => props.mode === 'member');
const base = computed(() => memberMode.value ? '/member/guardian-links' : '/guardian/links');
const issue = useForm({});
const redeem = useForm({ code: '' });
const decision = useForm({ action: 'approve', can_view_profile: false, can_view_progress: false });
const selected = ref<number | null>(null);
const labels: Record<Row['status'], string> = { pending: 'Menunggu persetujuan', approved: 'Disetujui', rejected: 'Ditolak', revoked: 'Dicabut' };
const colors: Record<Row['status'], string> = { pending: 'bg-amber-50 text-amber-800', approved: 'bg-green-50 text-green-700', rejected: 'bg-red-50 text-red-700', revoked: 'bg-slate-100 text-slate-600' };
function open(row: Row) {
    decision.reset(); decision.clearErrors(); selected.value = row.id;
}
function submit(row: Row, action: 'approve' | 'reject' | 'revoke') {
    if (decision.processing) return;
    decision.action = action;
    decision.post(`/member/guardian-links/${row.id}/decision`, { preserveScroll: true, onSuccess: () => { selected.value = null; decision.reset(); } });
}
</script>

<template>
    <Head title="Pendampingan Pendidikan - MENTORA" />
    <div class="min-h-screen bg-[#f7f9fe] text-[#111b38] antialiased">
        <header class="border-b border-[#e6ebf5] bg-white">
            <div class="mx-auto flex min-h-20 max-w-6xl flex-wrap items-center justify-between gap-3 px-5 py-4">
                <Link href="/"><MentoraBrand /></Link>
                <Link :href="`/${mode}/dashboard`" class="inline-flex items-center gap-2 text-sm font-bold text-[#3439c1] hover:underline"><ArrowLeft :size="17" /> Kembali ke Dashboard</Link>
            </div>
        </header>
        <main class="mx-auto max-w-6xl space-y-5 px-4 py-7 sm:px-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#3a40c4]">{{ mode === 'member' ? 'Member' : 'Guardian' }} · Pendampingan</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">{{ memberMode ? 'Kelola Pendampingan' : 'Hubungkan Member' }}</h1>
                <p class="mt-2 text-sm text-slate-600">{{ accountName }} · Hubungan pendampingan hanya aktif setelah Member memberikan persetujuan.</p>
            </div>
            <p v-if="notice" role="status" class="flex items-center gap-2 rounded-xl bg-green-50 p-4 text-sm font-semibold text-green-800"><CheckCircle2 :size="18" /> {{ notice }}</p>
            <div class="grid items-start gap-4 lg:grid-cols-3">
                <section class="space-y-4 rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm lg:col-span-2 sm:p-6">
                    <h2 class="flex items-center gap-2 text-lg font-extrabold"><KeyRound :size="21" class="text-[#3439c1]" /> {{ memberMode ? 'Kode Pendampingan' : 'Masukkan Kode Pendampingan' }}</h2>
                    <template v-if="memberMode">
                        <p class="text-sm leading-6 text-slate-600">Bagikan kode hanya kepada orang tua atau wali yang kamu kenal. Kode berlaku 15 menit, sekali pakai, dan kode baru membatalkan kode sebelumnya.</p>
                        <button type="button" :disabled="!canWrite || issue.processing" class="rounded-xl bg-[#3439c1] px-4 py-3 text-sm font-bold text-white hover:bg-indigo-800 disabled:opacity-50" @click="issue.post('/member/guardian-links/code')">{{ issue.processing ? 'Membuat...' : 'Buat Kode Baru' }}</button>
                        <div v-if="issuedCode" class="rounded-xl border border-indigo-200 bg-indigo-50 p-4" role="status">
                            <p class="text-xs font-bold text-indigo-800">Salin kode ini sekarang. Kode tidak ditampilkan kembali setelah halaman dimuat ulang.</p>
                            <p class="mt-2 select-all break-all font-mono text-base font-bold text-indigo-900">{{ issuedCode }}</p>
                        </div>
                    </template>
                    <form v-else class="space-y-3" @submit.prevent="redeem.post('/guardian/links/redeem', { onSuccess: () => redeem.reset() })">
                        <p class="text-sm leading-6 text-slate-600">Mintalah kode langsung dari Member. Setelah dikirim, permintaan masih memerlukan persetujuan.</p>
                        <label for="link-code" class="block text-sm font-bold">Kode pendampingan</label>
                        <input id="link-code" v-model="redeem.code" required maxlength="64" autocomplete="off" spellcheck="false" placeholder="MTR-..." class="w-full rounded-xl border border-slate-200 px-4 py-3 font-mono text-sm focus:border-indigo-500 focus:outline-none" />
                        <p v-if="redeem.errors.code" role="alert" class="text-sm text-red-700">{{ redeem.errors.code }}</p>
                        <button type="submit" :disabled="!canWrite || redeem.processing" class="rounded-xl bg-[#3439c1] px-4 py-3 text-sm font-bold text-white hover:bg-indigo-800 disabled:opacity-50">{{ redeem.processing ? 'Mengirim...' : 'Kirim Permintaan' }}</button>
                    </form>
                </section>
                <section class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm">
                    <h2 class="flex items-center gap-2 font-extrabold"><ShieldCheck :size="22" class="text-[#3439c1]" /> Privasi &amp; Persetujuan</h2>
                    <p class="mt-3 rounded-xl bg-[#f5f7ff] p-4 text-sm leading-6 text-slate-600">Kode tidak memberikan akses otomatis. Member dapat menolak atau mencabut izin. Ringkasan pendidikan yang diizinkan tersedia pada Dashboard Guardian. Progres masih menunggu Tracker.</p>
                </section>
            </div>
            <section class="rounded-2xl border border-[#e4e9f3] bg-white p-5 shadow-sm sm:p-6">
                <h2 class="flex items-center gap-2 text-lg font-extrabold"><UsersRound :size="22" class="text-[#3439c1]" /> {{ memberMode ? 'Permintaan & Hubungan Guardian' : 'Permintaan & Member Terhubung' }}</h2>
                <p v-if="!links.length" class="mt-4 rounded-xl border border-dashed border-indigo-200 bg-slate-50 p-8 text-center text-sm text-slate-600">Belum ada hubungan pendampingan.</p>
                <div v-for="row in links" :key="row.id" class="mt-4 rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><p class="break-all font-bold">{{ row.name ?? (memberMode ? 'Guardian tidak tersedia' : 'Identitas Member belum tersedia') }}</p><p v-if="row.email" class="mt-1 break-all text-xs text-slate-500">{{ row.email }}</p></div>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="colors[row.status]">{{ labels[row.status] }}</span>
                    </div>
                    <p v-if="!row.available" class="mt-2 text-xs text-slate-500">Akun terkait tidak memiliki akses aktif.</p>
                    <p v-if="row.status === 'approved' && row.available" class="mt-2 text-sm text-slate-600">Izin profil: {{ row.can_view_profile ? 'Ya' : 'Tidak' }} · Izin progres: {{ row.can_view_progress ? 'Ya' : 'Tidak' }}</p>
                    <div v-if="memberMode && canWrite && (row.status === 'pending' || row.status === 'approved')" class="mt-3">
                        <button v-if="selected !== row.id" type="button" :disabled="decision.processing" class="rounded-lg border border-indigo-200 px-3 py-2 text-sm font-bold text-indigo-700 disabled:opacity-50" @click="open(row)">{{ row.status === 'pending' ? 'Tinjau Permintaan' : 'Kelola Akses' }}</button>
                        <div v-else class="space-y-3 rounded-xl bg-slate-50 p-4">
                            <template v-if="row.status === 'pending' && row.available">
                                <p class="text-sm font-bold">Pastikan identitas Guardian benar. Pilih izin yang ingin diberikan:</p>
                                <label class="flex items-center gap-2 text-sm"><input v-model="decision.can_view_profile" type="checkbox" class="accent-indigo-700" /> Izinkan melihat profil pendidikan</label>
                                <label class="flex items-center gap-2 text-sm"><input v-model="decision.can_view_progress" type="checkbox" class="accent-indigo-700" /> Izinkan melihat progres beasiswa</label>
                                <button type="button" :disabled="decision.processing || (!decision.can_view_profile && !decision.can_view_progress)" class="mr-2 rounded-lg bg-[#3439c1] px-3 py-2 text-sm font-bold text-white disabled:opacity-50" @click="submit(row, 'approve')">Setujui</button>
                            </template>
                            <p v-if="row.status === 'approved'" class="text-sm text-slate-600">Pencabutan menonaktifkan seluruh izin. Guardian harus mengajukan permintaan baru jika ingin terhubung lagi.</p>
                            <button type="button" :disabled="decision.processing" class="mr-2 rounded-lg border border-red-200 px-3 py-2 text-sm font-bold text-red-700 disabled:opacity-50" @click="submit(row, row.status === 'pending' ? 'reject' : 'revoke')">{{ row.status === 'pending' ? 'Tolak' : 'Cabut Akses' }}</button>
                            <button type="button" :disabled="decision.processing" class="px-3 py-2 text-sm font-bold text-slate-600" @click="selected = null">Batal</button>
                            <p v-for="(error, field) in decision.errors" :key="field" role="alert" class="text-sm text-red-700">{{ error }}</p>
                        </div>
                    </div>
                </div>
                <nav v-if="pagination.last > 1" class="mt-5 flex items-center justify-between gap-3 text-sm" aria-label="Halaman hubungan">
                    <Link v-if="pagination.current > 1" :href="`${base}?page=${pagination.current - 1}`" class="font-bold text-indigo-700">Sebelumnya</Link><span v-else />
                    <span>Halaman {{ pagination.current }} / {{ pagination.last }}</span>
                    <Link v-if="pagination.current < pagination.last" :href="`${base}?page=${pagination.current + 1}`" class="font-bold text-indigo-700">Berikutnya</Link><span v-else />
                </nav>
            </section>
        </main>
    </div>
</template>
