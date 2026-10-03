<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Combobox from '@/Components/Combobox.vue';
import { useFlorida } from '@/composables/useFlorida';

const props = defineProps({
    highSchools: { type: Array, required: true },
    gradYears: { type: Array, required: true },
});

const page = usePage();
const { account, planDegree } = useFlorida();

// Every field saves as soon as it changes; there is no Save button.
const save = (data, opts = {}) => router.patch('/settings', data, { preserveScroll: true, preserveState: true, ...opts });
const errors = computed(() => page.props.errors || {});

const name = ref(account.value.name);
const email = ref(account.value.email);
watch(account, (a) => {
    if (document.activeElement?.name !== 'name') name.value = a.name;
    if (document.activeElement?.name !== 'email') email.value = a.email;
});

const schoolItems = computed(() => props.highSchools.map((h) => ({ key: h.id, name: h.name, sub: `${h.city}, FL` })));
const cityItems = computed(() => [...new Set(props.highSchools.map((h) => h.city))].sort().map((c) => ({ key: c, name: c })));

const school = computed(() => account.value.school);
const overriding = computed(() => !!account.value.homeOverride);
const cityBox = ref(null);
function toggleOverride() {
    if (overriding.value) {
        save({ home_override: null });
    } else {
        save({ home_override: school.value?.city || null }, { onSuccess: () => nextTick(() => cityBox.value?.focus()) });
    }
}

const notifications = [
    { id: 'deadlines', label: 'Application deadlines', why: 'A reminder before each saved campus closes applications.' },
    { id: 'openhouse', label: 'Campus open houses near you', why: 'Only for schools on your shortlist.' },
    { id: 'digest', label: 'Monthly what-is-new email', why: 'New programs and updated salary data.' },
];
const toggleNotify = (id) => save({ notify: { [id]: !account.value.notify[id] } });

const counts = computed(() => [
    { k: 'Saved campuses', v: String(account.value.savedColleges.length) },
    { k: 'Saved degrees', v: String(account.value.savedDegrees.length) },
    { k: 'Current plan', v: planDegree.value?.name || 'Not set' },
]);
</script>

<template>
    <Head title="Account settings" />
    <div class="mx-auto max-w-[820px] px-5 pt-[30px] pb-[60px]">
        <h1 class="mb-[22px] text-[30px]">Account settings</h1>

        <section class="mb-[22px] border-b border-divider pb-5">
            <div class="mb-3 font-heading text-[13px] font-bold text-accent">You</div>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-[14px]">
                <label class="block">
                    <span class="muted mb-[5px] block text-[12.5px]">Name</span>
                    <input v-model="name" name="name" class="input" autocomplete="name" @change="save({ name })" />
                    <span v-if="errors.name" class="mt-[5px] block text-xs text-danger">{{ errors.name }}</span>
                </label>
                <label class="block">
                    <span class="muted mb-[5px] block text-[12.5px]">Email</span>
                    <input v-model="email" name="email" type="email" class="input" autocomplete="email" @change="save({ email })" />
                    <span v-if="errors.email" class="mt-[5px] block text-xs text-danger">{{ errors.email }}</span>
                </label>
            </div>
        </section>

        <section class="mb-[22px] border-b border-divider pb-5">
            <div class="mb-[6px] font-heading text-[13px] font-bold text-accent">High school</div>
            <p class="muted mb-3 text-[13.5px]">Start typing and pick yours from the list — {{ highSchools.length }} Florida high schools.</p>
            <Combobox
                label="High school"
                :items="schoolItems"
                :selected-key="school?.id"
                :placeholder="school?.name || 'Find your high school'"
                no-match="No Florida high school matches that. Check the spelling, or pick the closest town."
                @pick="(id) => save({ high_school_id: id })"
            />
            <div class="mt-[10px] flex flex-wrap items-center gap-2">
                <span class="font-heading text-sm font-semibold">{{ school?.name || 'Not set' }}</span>
                <span v-if="school" class="muted text-[13px]">{{ school.city }}, FL</span>
            </div>
        </section>

        <section class="mb-[22px] border-b border-divider pb-5">
            <div class="mb-[6px] font-heading text-[13px] font-bold text-accent">Hometown</div>
            <p class="muted mb-3 text-[13.5px]">
                {{ overriding
                    ? 'Overridden. This drives the house marker on the map and every “miles from home” figure.'
                    : 'Taken from your high school. It drives the house marker on the map and every “miles from home” figure.' }}
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <span class="font-heading text-[17px] font-bold">{{ account.home.city }}</span>
                <button type="button" class="btn btn-ghost text-[13px]" @click="toggleOverride">
                    {{ overriding ? 'Use my school’s town instead' : 'I live in a different town' }}
                </button>
            </div>
            <div v-if="overriding" class="mt-3">
                <Combobox
                    ref="cityBox"
                    label="Hometown"
                    :items="cityItems"
                    :selected-key="account.homeOverride"
                    :placeholder="account.home.city"
                    no-match="No Florida town matches that."
                    hint="↑↓, Enter, Esc"
                    @pick="(city) => save({ home_override: city })"
                />
            </div>
        </section>

        <section class="mb-[22px] border-b border-divider pb-5">
            <div class="mb-3 font-heading text-[13px] font-bold text-accent">Graduating class</div>
            <select
                class="input max-w-[220px]"
                aria-label="Graduating class"
                :value="account.gradYear || ''"
                @change="save({ grad_year: $event.target.value || null })"
            >
                <option value="">Not sure yet</option>
                <option v-for="y in gradYears" :key="y" :value="y">{{ y }}</option>
            </select>
            <div class="muted mt-2 text-xs">
                {{ account.gradYear
                    ? 'We use this to show you deadlines that still apply to you.'
                    : 'Pick a year and we will keep application deadlines relevant to you.' }}
            </div>
        </section>

        <section class="mb-[22px]">
            <div class="mb-3 font-heading text-[13px] font-bold text-accent">Emails we send you</div>
            <div v-for="n in notifications" :key="n.id" class="flex items-center justify-between gap-4 border-b border-divider py-3">
                <div class="min-w-0">
                    <div class="font-heading text-[14.5px] font-semibold">{{ n.label }}</div>
                    <div class="muted mt-[2px] text-[12.5px]">{{ n.why }}</div>
                </div>
                <button
                    type="button"
                    role="switch"
                    :aria-checked="account.notify[n.id]"
                    :aria-label="n.label"
                    class="flex h-[22px] w-10 flex-none items-center rounded-full border p-[2px]"
                    :class="account.notify[n.id] ? 'justify-end border-accent bg-accent' : 'justify-start border-neutral-400 bg-transparent'"
                    @click="toggleNotify(n.id)"
                >
                    <span class="block size-4 rounded-full" :class="account.notify[n.id] ? 'bg-white' : 'bg-neutral-400'"></span>
                </button>
            </div>
        </section>

        <section class="mb-6">
            <div class="mb-3 font-heading text-[13px] font-bold text-accent">Your saved work</div>
            <div v-for="c in counts" :key="c.k" class="flex justify-between gap-3 border-b border-divider py-[9px]">
                <span class="muted text-[13.5px]">{{ c.k }}</span>
                <span class="font-heading text-[13.5px] font-semibold">{{ c.v }}</span>
            </div>
        </section>

        <Link href="/logout" method="post" as="button" class="btn btn-secondary">Log out</Link>
    </div>
</template>
