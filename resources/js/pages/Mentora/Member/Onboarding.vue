<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    ArrowLeft, ArrowRight, BookOpen, Check, CheckCircle2, Compass,
    GraduationCap, Landmark, LockKeyhole, Mail, MapPin, ShieldCheck,
    Sparkles, UserRound,
} from 'lucide-vue-next';
import MentoraBrand from '@/components/mentora/MentoraBrand.vue';

type Draft = {
    education_level: string | null;
    study_program: string | null;
    institution_name: string | null;
    interest_area: string | null;
    study_goal: string | null;
    target_education_level: string | null;
    destination_scope: string | null;
    preferred_location: string | null;
    funding_preference: string | null;
};

const props = defineProps<{
    member: { name: string; email: string };
    draft: Draft;
    initialStep: number;
    state: { completed: boolean; skipped: boolean };
}>();

const steps = [
    { number: 1, label: 'Profil' },
    { number: 2, label: 'Minat & Tujuan' },
    { number: 3, label: 'Preferensi' },
    { number: 4, label: 'Selesai' },
] as const;

const levels = [
    { value: 'sd', label: 'SD / MI' },
    { value: 'smp', label: 'SMP / MTs' },
    { value: 'sma', label: 'SMA / MA' },
    { value: 'smk', label: 'SMK / MAK' },
    { value: 'd1', label: 'Diploma 1 (D1)' },
    { value: 'd2', label: 'Diploma 2 (D2)' },
    { value: 'd3', label: 'Diploma 3 (D3)' },
    { value: 'd4', label: 'Diploma 4 (D4)' },
    { value: 's1', label: 'Sarjana (S1)' },
    { value: 's2', label: 'Magister (S2)' },
    { value: 's3', label: 'Doktor (S3)' },
] as const;

const scopes = [
    { value: 'indonesia', label: 'Dalam negeri (Indonesia)' },
    { value: 'overseas', label: 'Luar negeri' },
    { value: 'both', label: 'Dalam atau luar negeri' },
] as const;

const fundings = [
    { value: 'fully_funded', label: 'Pendanaan penuh (fully funded)' },
    { value: 'partially_funded', label: 'Pendanaan sebagian (partially funded)' },
    { value: 'any', label: 'Keduanya / fleksibel' },
] as const;

const fieldLabels: Record<string, string> = {
    education_level: 'Jenjang pendidikan',
    study_program: 'Program studi / jurusan',
    interest_area: 'Bidang minat',
    study_goal: 'Tujuan pendidikan',
    target_education_level: 'Target jenjang pendidikan',
    destination_scope: 'Tujuan lokasi studi',
    funding_preference: 'Preferensi pendanaan',
};

const currentStep = ref(props.initialStep);
watch(() => props.initialStep, value => { currentStep.value = value; });

const educationForm = useForm({
    education_level: props.draft.education_level ?? '',
    study_program: props.draft.study_program ?? '',
    institution_name: props.draft.institution_name ?? '',
});
const interestsForm = useForm({
    interest_area: props.draft.interest_area ?? '',
    study_goal: props.draft.study_goal ?? '',
    target_education_level: props.draft.target_education_level ?? '',
});
const preferencesForm = useForm({
    destination_scope: props.draft.destination_scope ?? '',
    preferred_location: props.draft.preferred_location ?? '',
    funding_preference: props.draft.funding_preference ?? '',
});
const completeForm = useForm({});
const skipForm = useForm({});

const tertiaryEducation = computed(() =>
    ['d1', 'd2', 'd3', 'd4', 's1', 's2', 's3'].includes(educationForm.education_level),
);

const progress = computed(() => Math.round(((currentStep.value - 1) / 3) * 100));
const levelName = (value: string) => levels.find(item => item.value === value)?.label || 'Belum diisi';
const scopeName = (value: string) => scopes.find(item => item.value === value)?.label || 'Belum diisi';
const fundingName = (value: string) => fundings.find(item => item.value === value)?.label || 'Belum diisi';

function saveEducation() {
    educationForm.post('/member/onboarding/steps/1', { preserveScroll: true });
}
function saveInterests() {
    interestsForm.post('/member/onboarding/steps/2', { preserveScroll: true });
}
function savePreferences() {
    preferencesForm.post('/member/onboarding/steps/3', { preserveScroll: true });
}
function finish() {
    completeForm.post('/member/onboarding/complete', { preserveScroll: true });
}
function skip() {
    if (!skipForm.processing) {
        skipForm.post('/member/onboarding/skip');
    }
}
</script>

<template>
    <Head title="Lengkapi Profil Pendidikan - MENTORA" />

    <div class="min-h-screen bg-[#f7f9fe] px-4 py-8 text-[#101936] antialiased sm:px-6 sm:py-12">
        <div class="mx-auto max-w-5xl">
            <header class="text-center">
                <Link href="/" class="inline-flex rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-indigo-600" aria-label="Beranda MENTORA">
                    <MentoraBrand />
                </Link>
                <h1 class="mt-7 text-2xl font-extrabold tracking-tight sm:text-4xl">Yuk, Atur Profil Awal Kamu!</h1>
                <p class="mx-auto mt-3 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">
                    Lengkapi informasi pendidikan, minat, dan preferensi agar fitur MENTORA nantinya lebih relevan untukmu.
                </p>
                <div v-if="state.completed" class="mt-4 inline-flex items-center gap-2 rounded-full bg-green-50 px-4 py-2 text-xs font-bold text-green-700">
                    <CheckCircle2 :size="16" /> Profil pernah diselesaikan — kamu dapat memperbaruinya
                </div>
            </header>

            <nav class="mx-auto mt-10 max-w-3xl" aria-label="Tahap pengisian profil">
                <ol class="grid grid-cols-4 gap-1 sm:gap-3">
                    <li v-for="item in steps" :key="item.number" class="text-center">
                        <button type="button" class="flex w-full flex-col items-center gap-2 rounded-xl p-1 focus-visible:outline-2 focus-visible:outline-indigo-500" :aria-current="currentStep === item.number ? 'step' : undefined" @click="currentStep = item.number">
                            <span class="flex size-9 items-center justify-center rounded-full border-2 text-sm font-extrabold transition sm:size-11" :class="currentStep === item.number ? 'border-[#3439e6] bg-[#3439e6] text-white' : item.number < currentStep ? 'border-indigo-200 bg-indigo-50 text-indigo-600' : 'border-slate-300 bg-white text-slate-500'">
                                <Check v-if="item.number < currentStep" :size="18" />
                                <span v-else>{{ item.number }}</span>
                            </span>
                            <span class="text-[11px] font-bold sm:text-sm" :class="currentStep === item.number ? 'text-[#3439e6]' : 'text-slate-600'">{{ item.label }}</span>
                        </button>
                    </li>
                </ol>
                <div class="mt-4 h-1 overflow-hidden rounded-full bg-slate-200" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100" aria-label="Progres tahapan">
                    <div class="h-full rounded-full bg-[#3439e6] transition-all" :style="{ width: `${progress}%` }" />
                </div>
            </nav>

            <section class="mt-9 rounded-3xl border border-[#e1e7f2] bg-white p-5 shadow-sm sm:p-8 md:p-10" aria-live="polite">
                <!-- STEP 1 -->
                <form v-if="currentStep === 1" @submit.prevent="saveEducation">
                    <div class="mb-7">
                        <div class="mb-3 flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><UserRound :size="23" /></div>
                        <h2 class="text-xl font-extrabold sm:text-2xl">Lengkapi Profil Kamu</h2>
                        <p class="mt-1 text-sm text-slate-600">Mulai dari informasi dasar untuk mempersonalisasi akunmu.</p>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold" for="member-name">Nama Lengkap</label>
                            <div class="relative"><UserRound :size="18" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input id="member-name" :value="member.name" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-3 text-sm text-slate-700" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold" for="member-email">Email</label>
                            <div class="relative"><Mail :size="18" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input id="member-email" :value="member.email" readonly class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-3 text-sm text-slate-700" />
                            </div>
                        </div>
                        <div>
                            <label for="education-level" class="mb-2 block text-sm font-semibold">Jenjang Pendidikan Saat Ini <span class="text-red-600">*</span></label>
                            <div class="relative"><GraduationCap :size="18" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <select id="education-level" v-model="educationForm.education_level" required class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-3 text-sm text-slate-800 focus:border-indigo-500 focus:outline-none">
                                    <option value="" disabled>Pilih jenjang pendidikan</option>
                                    <option v-for="item in levels" :key="item.value" :value="item.value">{{ item.label }}</option>
                                </select>
                            </div>
                            <p v-if="educationForm.errors.education_level" class="mt-1 text-xs text-red-600">{{ educationForm.errors.education_level }}</p>
                        </div>
                        <div>
                            <label for="study-program" class="mb-2 block text-sm font-semibold">Program Studi / Jurusan <span v-if="tertiaryEducation" class="text-red-600">*</span></label>
                            <div class="relative"><BookOpen :size="18" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input id="study-program" v-model="educationForm.study_program" :required="tertiaryEducation" maxlength="150" placeholder="Contoh: Teknik Informatika" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-3 text-sm focus:border-indigo-500 focus:outline-none" />
                            </div>
                            <p v-if="educationForm.errors.study_program" class="mt-1 text-xs text-red-600">{{ educationForm.errors.study_program }}</p>
                            <p v-else class="mt-1 text-xs text-slate-500">Wajib untuk D1–S3; opsional untuk jenjang sekolah.</p>
                        </div>
                        <div class="md:col-span-2">
                            <label for="institution-name" class="mb-2 block text-sm font-semibold">Asal Institusi <span class="font-normal text-slate-500">(opsional)</span></label>
                            <div class="relative"><Landmark :size="18" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input id="institution-name" v-model="educationForm.institution_name" maxlength="180" placeholder="Nama sekolah atau perguruan tinggi" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-3 text-sm focus:border-indigo-500 focus:outline-none" />
                            </div>
                            <p v-if="educationForm.errors.institution_name" class="mt-1 text-xs text-red-600">{{ educationForm.errors.institution_name }}</p>
                        </div>
                    </div>
                    <div class="mt-9 flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-5">
                        <button type="button" :disabled="skipForm.processing" class="rounded-xl border border-indigo-300 px-6 py-3 text-sm font-bold text-indigo-700 hover:bg-indigo-50 disabled:opacity-50" @click="skip">Lewati</button>
                        <button type="submit" :disabled="educationForm.processing" class="inline-flex items-center gap-2 rounded-xl bg-[#3439e6] px-6 py-3 text-sm font-bold text-white hover:bg-[#292ebc] disabled:opacity-60">{{ educationForm.processing ? 'Menyimpan...' : 'Lanjutkan' }} <ArrowRight :size="17" /></button>
                    </div>
                </form>

                <!-- STEP 2 -->
                <form v-else-if="currentStep === 2" @submit.prevent="saveInterests">
                    <div class="mb-7">
                        <div class="mb-3 flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><Sparkles :size="23" /></div>
                        <h2 class="text-xl font-extrabold sm:text-2xl">Minat & Tujuan Pendidikan</h2>
                        <p class="mt-1 text-sm text-slate-600">Ceritakan bidang yang ingin kamu tekuni dan rencana studimu.</p>
                    </div>
                    <div class="space-y-5">
                        <div>
                            <label for="interest-area" class="mb-2 block text-sm font-semibold">Bidang Minat <span class="text-red-600">*</span></label>
                            <input id="interest-area" v-model="interestsForm.interest_area" required maxlength="140" placeholder="Contoh: Sains, Teknologi, Seni, Sosial" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none" />
                            <p v-if="interestsForm.errors.interest_area" class="mt-1 text-xs text-red-600">{{ interestsForm.errors.interest_area }}</p>
                        </div>
                        <div>
                            <label for="study-goal" class="mb-2 block text-sm font-semibold">Tujuan Pendidikan <span class="text-red-600">*</span></label>
                            <textarea id="study-goal" v-model="interestsForm.study_goal" required maxlength="260" rows="3" placeholder="Contoh: Melanjutkan S1 dengan beasiswa dan mengembangkan kemampuan riset" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none" />
                            <p v-if="interestsForm.errors.study_goal" class="mt-1 text-xs text-red-600">{{ interestsForm.errors.study_goal }}</p>
                        </div>
                        <div>
                            <label for="target-level" class="mb-2 block text-sm font-semibold">Target Jenjang Pendidikan <span class="text-red-600">*</span></label>
                            <select id="target-level" v-model="interestsForm.target_education_level" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="" disabled>Pilih target jenjang</option>
                                <option v-for="item in levels" :key="item.value" :value="item.value">{{ item.label }}</option>
                            </select>
                            <p v-if="interestsForm.errors.target_education_level" class="mt-1 text-xs text-red-600">{{ interestsForm.errors.target_education_level }}</p>
                        </div>
                    </div>
                    <div class="mt-9 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <button type="button" class="inline-flex items-center gap-2 px-3 py-3 text-sm font-bold text-slate-600" @click="currentStep = 1"><ArrowLeft :size="17" /> Kembali</button>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" :disabled="skipForm.processing" class="rounded-xl border border-indigo-300 px-5 py-3 text-sm font-bold text-indigo-700 hover:bg-indigo-50" @click="skip">Lewati</button>
                            <button type="submit" :disabled="interestsForm.processing" class="inline-flex items-center gap-2 rounded-xl bg-[#3439e6] px-6 py-3 text-sm font-bold text-white hover:bg-[#292ebc] disabled:opacity-60">{{ interestsForm.processing ? 'Menyimpan...' : 'Lanjutkan' }} <ArrowRight :size="17" /></button>
                        </div>
                    </div>
                </form>

                <!-- STEP 3 -->
                <form v-else-if="currentStep === 3" @submit.prevent="savePreferences">
                    <div class="mb-7">
                        <div class="mb-3 flex size-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><Compass :size="23" /></div>
                        <h2 class="text-xl font-extrabold sm:text-2xl">Preferensi Beasiswa</h2>
                        <p class="mt-1 text-sm text-slate-600">Tentukan pilihan studi yang kamu minati. Kamu masih bisa mengubahnya nanti.</p>
                    </div>
                    <div class="space-y-5">
                        <div>
                            <label for="destination-scope" class="mb-2 block text-sm font-semibold">Tujuan Lokasi Studi <span class="text-red-600">*</span></label>
                            <select id="destination-scope" v-model="preferencesForm.destination_scope" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="" disabled>Pilih preferensi tujuan studi</option>
                                <option v-for="item in scopes" :key="item.value" :value="item.value">{{ item.label }}</option>
                            </select>
                            <p v-if="preferencesForm.errors.destination_scope" class="mt-1 text-xs text-red-600">{{ preferencesForm.errors.destination_scope }}</p>
                        </div>
                        <div>
                            <label for="preferred-location" class="mb-2 block text-sm font-semibold">Negara / Kota Tujuan <span class="font-normal text-slate-500">(opsional)</span></label>
                            <div class="relative"><MapPin :size="18" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" />
                                <input id="preferred-location" v-model="preferencesForm.preferred_location" maxlength="160" placeholder="Contoh: Indonesia, Jepang, Surabaya" class="w-full rounded-xl border border-slate-200 py-3 pl-11 pr-4 text-sm focus:border-indigo-500 focus:outline-none" />
                            </div>
                            <p v-if="preferencesForm.errors.preferred_location" class="mt-1 text-xs text-red-600">{{ preferencesForm.errors.preferred_location }}</p>
                        </div>
                        <div>
                            <label for="funding-preference" class="mb-2 block text-sm font-semibold">Preferensi Pendanaan <span class="text-red-600">*</span></label>
                            <select id="funding-preference" v-model="preferencesForm.funding_preference" required class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm focus:border-indigo-500 focus:outline-none">
                                <option value="" disabled>Pilih jenis pendanaan</option>
                                <option v-for="item in fundings" :key="item.value" :value="item.value">{{ item.label }}</option>
                            </select>
                            <p v-if="preferencesForm.errors.funding_preference" class="mt-1 text-xs text-red-600">{{ preferencesForm.errors.funding_preference }}</p>
                        </div>
                    </div>
                    <div class="mt-9 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <button type="button" class="inline-flex items-center gap-2 px-3 py-3 text-sm font-bold text-slate-600" @click="currentStep = 2"><ArrowLeft :size="17" /> Kembali</button>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" :disabled="skipForm.processing" class="rounded-xl border border-indigo-300 px-5 py-3 text-sm font-bold text-indigo-700 hover:bg-indigo-50" @click="skip">Lewati</button>
                            <button type="submit" :disabled="preferencesForm.processing" class="inline-flex items-center gap-2 rounded-xl bg-[#3439e6] px-6 py-3 text-sm font-bold text-white hover:bg-[#292ebc] disabled:opacity-60">{{ preferencesForm.processing ? 'Menyimpan...' : 'Lanjutkan' }} <ArrowRight :size="17" /></button>
                        </div>
                    </div>
                </form>

                <!-- STEP 4 -->
                <div v-else>
                    <div class="mb-7 text-center">
                        <div class="mx-auto mb-3 flex size-14 items-center justify-center rounded-2xl bg-green-50 text-green-700"><CheckCircle2 :size="29" /></div>
                        <h2 class="text-xl font-extrabold sm:text-2xl">Periksa Profil Sebelum Selesai</h2>
                        <p class="mt-2 text-sm text-slate-600">Berikut ringkasan pilihanmu. Klik tahap sebelumnya jika perlu diperbaiki.</p>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <h3 class="mb-3 flex items-center gap-2 text-sm font-extrabold"><GraduationCap :size="17" /> Profil</h3>
                            <dl class="space-y-2 text-sm"><div><dt class="text-xs text-slate-500">Jenjang saat ini</dt><dd class="font-semibold">{{ levelName(educationForm.education_level) }}</dd></div><div><dt class="text-xs text-slate-500">Jurusan / Program Studi</dt><dd class="font-semibold">{{ educationForm.study_program || 'Tidak diisi' }}</dd></div><div><dt class="text-xs text-slate-500">Institusi</dt><dd class="font-semibold">{{ educationForm.institution_name || 'Tidak diisi' }}</dd></div></dl>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <h3 class="mb-3 flex items-center gap-2 text-sm font-extrabold"><Sparkles :size="17" /> Minat & Tujuan</h3>
                            <dl class="space-y-2 text-sm"><div><dt class="text-xs text-slate-500">Bidang minat</dt><dd class="font-semibold">{{ interestsForm.interest_area || 'Belum diisi' }}</dd></div><div><dt class="text-xs text-slate-500">Tujuan pendidikan</dt><dd class="font-semibold">{{ interestsForm.study_goal || 'Belum diisi' }}</dd></div><div><dt class="text-xs text-slate-500">Target jenjang</dt><dd class="font-semibold">{{ levelName(interestsForm.target_education_level) }}</dd></div></dl>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 md:col-span-2">
                            <h3 class="mb-3 flex items-center gap-2 text-sm font-extrabold"><Compass :size="17" /> Preferensi</h3>
                            <dl class="grid gap-3 text-sm sm:grid-cols-3"><div><dt class="text-xs text-slate-500">Tujuan lokasi</dt><dd class="font-semibold">{{ scopeName(preferencesForm.destination_scope) }}</dd></div><div><dt class="text-xs text-slate-500">Kota / Negara</dt><dd class="font-semibold">{{ preferencesForm.preferred_location || 'Fleksibel' }}</dd></div><div><dt class="text-xs text-slate-500">Pendanaan</dt><dd class="font-semibold">{{ fundingName(preferencesForm.funding_preference) }}</dd></div></dl>
                        </div>
                    </div>
                    <div v-if="completeForm.hasErrors" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <p class="font-bold">Masih ada data wajib yang belum lengkap:</p>
                        <ul class="mt-2 list-inside list-disc space-y-1"><li v-for="(error, field) in completeForm.errors" :key="field">{{ fieldLabels[String(field)] || String(field) }}: {{ error }}</li></ul>
                        <p class="mt-2 text-xs">Pilih tahap terkait di bagian atas untuk melengkapinya.</p>
                    </div>
                    <div class="mt-5 flex items-start gap-2 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-xs leading-5 text-indigo-900"><LockKeyhole :size="17" class="mt-0.5 shrink-0" /> Data ini hanya tersimpan untuk akunmu. Persetujuan pendampingan Guardian belum diberikan melalui onboarding ini.</div>
                    <div class="mt-9 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                        <button type="button" class="inline-flex items-center gap-2 px-3 py-3 text-sm font-bold text-slate-600" @click="currentStep = 3"><ArrowLeft :size="17" /> Kembali</button>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" :disabled="skipForm.processing" class="rounded-xl border border-indigo-300 px-5 py-3 text-sm font-bold text-indigo-700 hover:bg-indigo-50" @click="skip">Nanti saja</button>
                            <button type="button" :disabled="completeForm.processing" class="inline-flex items-center gap-2 rounded-xl bg-[#3439e6] px-6 py-3 text-sm font-bold text-white hover:bg-[#292ebc] disabled:opacity-60" @click="finish">{{ completeForm.processing ? 'Menyelesaikan...' : 'Simpan & Selesai' }} <Check :size="17" /></button>
                        </div>
                    </div>
                </div>
            </section>

            <footer class="mx-auto mt-6 flex max-w-5xl flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                <p class="flex items-center gap-1.5"><ShieldCheck :size="16" class="text-indigo-600" /> Data profil hanya dapat diubah oleh pemilik akun Member.</p>
                <Link href="/member/dashboard" class="inline-flex items-center gap-1 font-bold text-indigo-700 hover:underline">Kembali ke Dashboard <ArrowRight :size="14" /></Link>
            </footer>
        </div>
    </div>
</template>
