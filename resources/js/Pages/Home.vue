<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import SectorBadge from '@/Components/SectorBadge.vue';
import { outlookLabel, UNKNOWN, useFlorida } from '@/composables/useFlorida';

const { catalog, colleges, degrees, careers, degreesFor, careerPay, hasPay } = useFlorida();

// Search result title and summary. Brand first on the homepage, then the
// words a student would actually search for, in the order the app works.
const appName = import.meta.env.VITE_APP_NAME || 'Florida Career Paths';
const description =
    'Pick a career, find the degree that gets you there, and see which Florida colleges and universities offer it. Free for Florida students.';

// best-paid jobs that are actually hiring: outlook rank 2 or better, with Florida pay
const featured = computed(() =>
    careers.value
        .filter((c) => c.outlookRank !== null && c.outlookRank <= 2 && hasPay(c) && degreesFor(c.id).length)
        .sort((a, b) => b.payMedian - a.payMedian)
        .slice(0, 8)
        .map((c) => {
            const d = degreesFor(c.id)[0];
            return { ...c, pathLine: `${d.name} ${d.credential}` };
        }),
);

// ——— strengths matrix (a profile, deliberately not a 1–12 ranking) ———
const metrics = computed(() => catalog.value.strengths.metrics);
const scores = computed(() => catalog.value.strengths.scores);
const words = ['', 'fair', 'solid', 'strong', 'standout'];
// a score we couldn't find sorts last and shows Unknown
const score = (c, m) => scores.value[c.id]?.[m] ?? null;
const sortKey = ref('name');
const sorts = computed(() => [{ id: 'name', label: 'A–Z' }, ...metrics.value.map((m) => ({ id: m.id, label: m.label }))]);
const rows = computed(() => {
    const rated = colleges.value.filter((c) => scores.value[c.id]);
    if (sortKey.value === 'name') return rated.sort((a, b) => a.name.localeCompare(b.name));
    const k = sortKey.value;
    return rated.sort((a, b) => (score(b, k) ?? -1) - (score(a, k) ?? -1) || a.name.localeCompare(b.name));
});

// three stacked stat cards on the hero, each in its own colourway
const stats = computed(() => [
    { n: colleges.value.length, label: 'Colleges & universities', icon: 'campus', card: 'bg-white text-ink', num: 'text-accent', stroke: 'var(--color-accent)' },
    { n: degrees.value.length, label: 'Degree programs mapped', icon: 'cap', card: 'bg-sun text-ink -translate-x-[18px]', num: '', stroke: 'var(--color-ink)' },
    { n: careers.value.length, label: 'Careers they lead to', icon: 'case', card: 'bg-ink text-white', num: 'text-sun', stroke: 'var(--color-sun)' },
]);

const doors = [
    { title: 'Browse the campuses', body: 'Every campus on a real map of Florida. Photos, town vibe, housing — find out if you can picture yourself there.', cta: 'See all campuses', href: '/map', tint: 'bg-accent-100', badge: 'bg-accent', ctaColor: 'text-accent-700', icon: 'palm' },
    { title: 'Browse the degrees', body: 'What you would actually study, how long it takes, what it costs, and which Florida schools offer it.', cta: 'See all degrees', href: '/degrees', tint: 'bg-sun-100', badge: 'bg-sun', ctaColor: '', icon: 'orange' },
    { title: 'Start from the job', body: 'Pick the life you want first. We will work backwards to the degree and the schools that get you there.', cta: 'See all careers', href: '/careers', tint: 'bg-coral-100', badge: 'bg-coral', ctaColor: 'text-coral-700', icon: 'sun' },
];
</script>

<template>
    <Head :title="`${appName} · Find Your Career, Degree & College`">
        <meta head-key="description" name="description" :content="description" />
    </Head>
    <div class="mx-auto max-w-[1280px] px-5">
        <section
            class="relative mt-5 grid grid-cols-[repeat(auto-fit,minmax(300px,1fr))] items-end gap-x-12 gap-y-10 overflow-hidden rounded-lg bg-accent p-[clamp(28px,5vw,56px)] pt-[clamp(44px,6vw,80px)] pb-[clamp(76px,9vw,108px)] text-white"
        >
            <!-- sun; smaller and tucked into the corner below desktop width so it stays clear of the headline -->
            <svg aria-hidden="true" viewBox="0 0 400 400" class="pointer-events-none absolute -top-[130px] -right-[90px] size-[220px] lg:-top-[90px] lg:-right-[70px] lg:size-[380px]">
                <g fill="var(--color-sun)">
                    <circle cx="200" cy="200" r="104" />
                    <g stroke="var(--color-sun)" stroke-width="14" stroke-linecap="round">
                        <path d="M200 52v-34" /><path d="M200 348v34" /><path d="M52 200h-34" /><path d="M348 200h34" />
                        <path d="M95 95 71 71" /><path d="M305 305l24 24" /><path d="M305 95l24-24" /><path d="M95 305l-24 24" />
                    </g>
                </g>
            </svg>
            <!-- palm -->
            <svg aria-hidden="true" viewBox="0 0 200 320" class="pointer-events-none absolute -right-[14px] bottom-[26px] h-auto w-[clamp(120px,14vw,210px)]">
                <path d="M104 318c-6-70-2-150 16-214" fill="none" stroke="var(--color-accent-800)" stroke-width="13" stroke-linecap="round" />
                <g fill="var(--color-accent-800)">
                    <path d="M120 104c-30-30-74-36-110-14 40-4 72 6 110 14Z" />
                    <path d="M120 104c-12-40-46-70-90-74 36 18 60 44 90 74Z" />
                    <path d="M120 104c8-42 36-72 74-82-26 26-48 52-74 82Z" />
                    <path d="M120 104c38-18 70-12 78 18-26-14-48-16-78-18Z" />
                    <path d="M120 104c22 6 46 28 50 62-20-26-32-40-50-62Z" />
                    <path d="M120 104c-28 4-50 26-58 58 20-24 34-40 58-58Z" />
                </g>
                <circle cx="114" cy="112" r="8" fill="var(--color-coral)" /><circle cx="128" cy="114" r="8" fill="var(--color-coral)" />
            </svg>
            <!-- waves and sand -->
            <svg aria-hidden="true" viewBox="0 0 1200 80" preserveAspectRatio="none" class="pointer-events-none absolute inset-x-0 bottom-0 h-14 w-full">
                <path d="M0 34c100-26 200-26 300 0s200 26 300 0 200-26 300 0 200 26 300 0v46H0Z" fill="var(--color-accent-500)" />
                <path d="M0 58c100-20 200-20 300 0s200 20 300 0 200-20 300 0 200 20 300 0v22H0Z" fill="#f3dfb4" />
            </svg>

            <div class="relative">
                <h1 class="mb-7 max-w-[11em] text-[clamp(44px,7.4vw,96px)] leading-[0.92] tracking-[-0.045em] text-white">What do you want to be when you grow up?</h1>
                <p class="mb-9 max-w-[32em] text-[18px] leading-[1.6] text-white">
                    Start anywhere — a job that sounds good, a degree you keep hearing about, or a campus you could picture yourself
                    living on. We will show you the path between them, all inside the state of Florida.
                </p>
                <div class="flex flex-wrap gap-3">
                    <Link href="/careers" class="btn btn-sun px-[22px] py-[13px] text-[15px] hover:no-underline">Find my career &rarr;</Link>
                    <Link href="/map" class="btn border-[1.5px] border-white px-[22px] py-[13px] text-[15px] text-white hover:text-white hover:no-underline">Find a campus &rarr;</Link>
                </div>
            </div>
            <div class="relative z-[1] grid max-w-[320px] gap-[14px] justify-self-start ml-[clamp(0px,4vw,56px)] mr-[clamp(0px,10vw,140px)]">
                <div v-for="s in stats" :key="s.label" class="flex items-center justify-between gap-[14px] rounded-md px-5 py-4 shadow-md" :class="s.card">
                    <span class="flex items-center gap-3">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" :stroke="s.stroke" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="flex-none">
                            <template v-if="s.icon === 'campus'">
                                <path d="M2 9 12 4l10 5" /><path d="M4 9v9" /><path d="M9 9v9" /><path d="M15 9v9" /><path d="M20 9v9" /><path d="M2 20h20" />
                            </template>
                            <template v-else-if="s.icon === 'cap'">
                                <path d="M12 4 2 8.5l10 4.5 10-4.5L12 4Z" /><path d="M6 11v5.5c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5V11" /><path d="M21 9v5" />
                            </template>
                            <template v-else>
                                <rect x="2.5" y="7.5" width="19" height="12.5" rx="1.5" /><path d="M9 7.5V6a1.5 1.5 0 0 1 1.5-1.5h3A1.5 1.5 0 0 1 15 6v1.5" /><path d="M2.5 12.5h19" />
                            </template>
                        </svg>
                        <span class="text-sm font-semibold">{{ s.label }}</span>
                    </span>
                    <span class="font-heading text-[40px] leading-none font-extrabold" :class="s.num">{{ s.n }}</span>
                </div>
            </div>
        </section>

        <section class="mt-[14px] grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-[14px]">
            <Link
                v-for="d in doors"
                :key="d.href"
                :href="d.href"
                class="flex flex-col rounded-lg p-[26px] text-left text-ink transition-[transform,box-shadow] duration-150 hover:-translate-y-1 hover:text-ink hover:no-underline hover:shadow-lg"
                :class="d.tint"
            >
                <span class="mb-[18px] grid size-11 place-items-center rounded-[14px]" :class="d.badge">
                    <svg v-if="d.icon === 'palm'" aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22c0-5 0-9 1.5-13" /><path d="M13.5 9C11 6.5 7 6 4 8c3.5-.3 6.5.5 9.5 1Z" fill="#fff" /><path d="M13.5 9c.8-3.5 3.5-6 7-6.5-2.5 2-4.5 4-7 6.5Z" fill="#fff" /><path d="M13.5 9c3-1 6 0 7 2.5-2.5-1-4.5-1.5-7-2.5Z" fill="#fff" /><path d="M2 22h20" />
                    </svg>
                    <svg v-else-if="d.icon === 'orange'" aria-hidden="true" width="26" height="26" viewBox="0 0 24 24">
                        <circle cx="12" cy="14" r="8" fill="#ff8a1f" /><path d="M12 6c0-2 1-3.5 2.5-3.5" fill="none" stroke="#3b2a1a" stroke-width="1.6" stroke-linecap="round" /><path d="M13 5c2-2.5 6-2.5 7-.5-2.5 1.3-5 1.8-7 .5Z" fill="var(--color-accent)" />
                    </svg>
                    <svg v-else aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round">
                        <circle cx="12" cy="12" r="4.5" fill="#fff" /><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M19.1 4.9l-1.8 1.8M6.7 17.3l-1.8 1.8" />
                    </svg>
                </span>
                <span class="mb-[10px] font-heading text-[28px] leading-none font-extrabold tracking-[-0.03em]">{{ d.title }}</span>
                <span class="mb-[18px] text-[15px] leading-normal">{{ d.body }}</span>
                <span class="mt-auto text-sm font-extrabold" :class="d.ctaColor">{{ d.cta }} &rarr;</span>
            </Link>
        </section>

        <div class="flex flex-wrap items-baseline gap-[14px] pt-[52px] pb-4">
            <h2 class="m-0 text-[clamp(30px,4vw,44px)]">Jobs Florida is hiring for right now</h2>
            <span class="muted text-xs">typical pay range statewide</span>
        </div>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-2">
            <Link
                v-for="c in featured"
                :key="c.id"
                :href="`/careers/${c.id}`"
                class="lift flex min-h-[132px] flex-col gap-[6px] border-[1.5px] border-divider p-[18px] text-left"
            >
                <div class="font-heading text-[17px] leading-[1.15] font-extrabold">{{ c.title }}</div>
                <div class="font-heading text-[20px] font-extrabold text-accent-700">{{ careerPay(c) }}</div>
                <div class="muted mt-auto text-xs">{{ outlookLabel(c) }} &middot; {{ c.pathLine }}</div>
            </Link>
        </div>

        <div class="pt-[46px] pb-[6px]">
            <h2 class="mb-[10px] max-w-[16em] text-[clamp(30px,4vw,44px)]">There is no best school. There is a best school for you.</h2>
            <p class="m-0 max-w-[46em] text-[15px] leading-[1.55]">
                So instead of ranking them, here is what each campus is actually strong at. Pick the row of strengths that matches
                what you want out of four years — tap a column to sort by that one. These bands cover the twelve public
                universities, where the state publishes comparable data.
            </p>
        </div>
        <div class="flex flex-wrap gap-2 pt-[14px] pb-3">
            <button v-for="s in sorts" :key="s.id" type="button" class="chip" :class="{ 'is-on': sortKey === s.id }" @click="sortKey = s.id">
                {{ s.label }}
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] border-collapse">
                <thead>
                    <tr>
                        <th class="muted w-[30%] border-b border-divider pr-[10px] pb-2 pl-5 text-left font-heading text-[12.5px] font-bold">Campus</th>
                        <th
                            v-for="(m, mi) in metrics"
                            :key="m.id"
                            :title="m.note"
                            class="cursor-pointer border-b border-divider pb-2 pl-[10px] text-left font-heading text-[12.5px] font-bold"
                            :class="[sortKey === m.id ? 'text-accent' : 'text-neutral-700', mi === metrics.length - 1 ? 'pr-5' : 'pr-[10px]']"
                            @click="sortKey = m.id"
                        >{{ m.label }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="c in rows" :key="c.id" class="rowlink cursor-pointer" @click="$inertia.visit(`/colleges/${c.id}`)">
                        <td class="border-b border-divider py-3 pr-[10px] pl-5">
                            <Link :href="`/colleges/${c.id}`" class="block font-heading text-[14.5px] font-semibold text-ink hover:text-ink">{{ c.name }}</Link>
                            <span class="mt-[3px] flex flex-wrap items-center gap-[7px]">
                                <SectorBadge :college="c" />
                                <span class="muted text-xs">{{ c.city }}</span>
                            </span>
                        </td>
                        <td
                            v-for="(m, i) in metrics"
                            :key="m.id"
                            class="border-b border-divider py-3 pl-[10px] align-middle"
                            :class="[{ 'bg-accent-100': sortKey === m.id }, i === metrics.length - 1 ? 'pr-5' : 'pr-[10px]']"
                        >
                            <template v-if="score(c, m.id) !== null">
                                <span class="flex w-full items-center gap-1" :title="`${c.name} — ${m.label}: ${words[score(c, m.id)]}`">
                                    <span v-for="n in 4" :key="n" class="block h-2 min-w-[10px] flex-1 rounded-full" :class="n <= score(c, m.id) ? 'bg-accent' : 'bg-neutral-300'"></span>
                                </span>
                                <span class="muted mt-1 block text-[11px]">{{ words[score(c, m.id)] }}</span>
                            </template>
                            <span v-else class="muted block text-[11px]" :title="`${c.name} — ${m.label}: no published figure`">{{ UNKNOWN }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
