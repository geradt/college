<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AccountPerks from '@/Components/AccountPerks.vue';
import Combobox from '@/Components/Combobox.vue';

const props = defineProps({
    // 'campus' or 'degree' when a Save press sent them here
    pending: { type: String, default: null },
    gradYears: { type: Array, required: true },
    highSchools: { type: Array, required: true },
});

const form = useForm({ first_name: '', last_name: '', email: '', password: '', high_school_id: null, grad_year: '', agree: false });
const show = ref(false);

const schoolItems = computed(() => props.highSchools.map((h) => ({ key: h.id, name: h.name, sub: `${h.city}, FL` })));
const school = computed(() => props.highSchools.find((h) => h.id === form.high_school_id));
function pickSchool(id) {
    form.high_school_id = id;
    form.clearErrors('high_school_id');
}

// password strength, shown once they start typing
const strength = computed(() => {
    const v = form.password;
    const score = (v.length >= 8) + (v.length >= 12) + /[A-Z]/.test(v) + /\d/.test(v) + /[^A-Za-z0-9]/.test(v);
    if (v.length < 8) return { label: 'Too short', pct: 25, color: 'var(--color-danger)' };
    if (score >= 4) return { label: 'Strong', pct: 100, color: 'var(--color-accent)' };
    if (score >= 3) return { label: 'Good', pct: 70, color: 'var(--color-accent-400)' };
    return { label: 'Weak', pct: 45, color: 'var(--color-accent-400)' };
});

// keep the password on a validation error so fixing one field doesn't mean retyping it
const submit = () => form.post('/register');
</script>

<template>
    <Head title="Create your account" />
    <div class="mx-auto grid max-w-[940px] grid-cols-[repeat(auto-fit,minmax(300px,1fr))] items-start gap-11 px-5 pt-10">
        <div>
            <h1 class="mb-[10px] text-[clamp(30px,4vw,42px)] leading-[1.02] tracking-[-0.025em]">Start your list.</h1>
            <p v-if="pending" class="mb-[18px] rounded-md border-[1.5px] border-accent-700 bg-accent-100 px-[13px] py-[11px] text-[14.5px] leading-normal text-accent-700">
                Nice pick. Create a free account and we will keep that {{ pending }} in your list.
            </p>
            <p class="muted mb-[22px] text-[15px] leading-[1.55]">Free, and it takes a minute. You can change any of this later.</p>
            <form class="flex flex-col gap-[14px]" novalidate @submit.prevent="submit">
                <div class="grid grid-cols-2 gap-[10px]">
                    <label class="block">
                        <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">First name</span>
                        <input v-model="form.first_name" autocomplete="given-name" class="field" :class="{ 'is-bad': form.errors.first_name }" />
                        <span v-if="form.errors.first_name" class="mt-[5px] block text-xs text-danger">{{ form.errors.first_name }}</span>
                    </label>
                    <label class="block">
                        <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">Last name</span>
                        <input v-model="form.last_name" autocomplete="family-name" class="field" :class="{ 'is-bad': form.errors.last_name }" />
                        <span v-if="form.errors.last_name" class="mt-[5px] block text-xs text-danger">{{ form.errors.last_name }}</span>
                    </label>
                </div>
                <label class="block">
                    <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">Email</span>
                    <input v-model="form.email" type="email" autocomplete="email" placeholder="you@example.com" class="field" :class="{ 'is-bad': form.errors.email }" />
                    <span v-if="form.errors.email" class="mt-[5px] block text-xs text-danger">{{ form.errors.email }}</span>
                </label>
                <label class="block">
                    <span class="mb-[5px] flex items-baseline justify-between gap-[10px]">
                        <span class="font-heading text-[12.5px] font-semibold">Password</span>
                        <button type="button" class="text-xs text-accent" @click="show = !show">{{ show ? 'Hide' : 'Show' }}</button>
                    </span>
                    <input v-model="form.password" :type="show ? 'text' : 'password'" autocomplete="new-password" placeholder="At least 8 characters" class="field" :class="{ 'is-bad': form.errors.password }" />
                    <span v-if="form.password.length" class="mt-[7px] flex items-center gap-[9px]">
                        <span class="block h-1 flex-1 overflow-hidden rounded-[2px] bg-divider">
                            <span class="block h-1 rounded-[2px]" :style="{ width: strength.pct + '%', background: strength.color }"></span>
                        </span>
                        <span class="muted text-[11.5px] whitespace-nowrap">{{ strength.label }}</span>
                    </span>
                    <span v-if="form.errors.password" class="mt-[5px] block text-xs text-danger">{{ form.errors.password }}</span>
                </label>
                <div>
                    <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">High school</span>
                    <Combobox
                        label="High school"
                        :items="schoolItems"
                        :selected-key="form.high_school_id"
                        :placeholder="school ? school.name : 'Start typing your school’s name'"
                        :invalid="!!form.errors.high_school_id"
                        no-match="No Florida high school matches that. Check the spelling, or try your town."
                        @pick="pickSchool"
                    />
                    <span v-if="school" class="muted mt-[5px] block text-xs">{{ school.name }} &middot; {{ school.city }}, FL. Distances to each campus are measured from here.</span>
                    <span v-if="form.errors.high_school_id" class="mt-[5px] block text-xs text-danger">{{ form.errors.high_school_id }}</span>
                </div>
                <label class="block">
                    <span class="mb-[5px] block font-heading text-[12.5px] font-semibold">Graduating class <span class="muted font-normal">(optional)</span></span>
                    <select v-model="form.grad_year" class="input">
                        <option value="">Not sure yet</option>
                        <option v-for="y in gradYears" :key="y" :value="y">{{ y }}</option>
                    </select>
                </label>
                <label class="block">
                    <span class="flex items-start gap-[10px] text-[13.5px] leading-normal">
                        <input v-model="form.agree" type="checkbox" class="mt-[3px] size-4 flex-none accent-accent" :aria-invalid="!!form.errors.agree || undefined" />
                        <span>
                            I'm 13 or older, and I agree to the
                            <a href="/terms" target="_blank" class="font-semibold">Terms</a> and
                            <a href="/privacy" target="_blank" class="font-semibold">Privacy Policy</a>.
                        </span>
                    </span>
                    <span v-if="form.errors.agree" class="mt-[5px] block text-xs text-danger">{{ form.errors.agree }}</span>
                </label>
                <button type="submit" class="btn btn-primary min-h-[42px] justify-center" :disabled="form.processing">Create my free account</button>
                <div class="muted text-xs leading-normal">
                    We never sell your information or show you ads. You can delete your account any time in Settings.
                </div>
            </form>
            <div class="muted mt-[22px] border-t border-divider pt-4 text-[13.5px]">
                Already have an account? <Link href="/login" class="font-heading font-bold">Log in</Link>
            </div>
        </div>
        <AccountPerks />
    </div>
</template>
