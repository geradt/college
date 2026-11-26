<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AccountPerks from '@/Components/AccountPerks.vue';

defineProps({ demo: { type: Boolean, default: false } });

const form = useForm({ email: '', password: '', remember: true });
const show = ref(false);

const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Log in" />
    <div class="mx-auto grid max-w-[940px] grid-cols-[repeat(auto-fit,minmax(300px,1fr))] items-start gap-11 px-5 pt-10">
        <div>
            <h1 class="mb-[10px] text-[clamp(30px,4vw,42px)] leading-[1.02] tracking-[-0.025em]">Welcome back.</h1>
            <p class="muted mb-[22px] text-[15px] leading-[1.55]">Your saved campuses, degrees, and plan are right where you left them.</p>
            <form class="flex flex-col gap-[14px]" novalidate @submit.prevent="submit">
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
                    <input v-model="form.password" :type="show ? 'text' : 'password'" autocomplete="current-password" placeholder="Your password" class="field" :class="{ 'is-bad': form.errors.password }" />
                    <span v-if="form.errors.password" class="mt-[5px] block text-xs text-danger">{{ form.errors.password }}</span>
                </label>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="flex cursor-pointer items-center gap-2">
                        <input v-model="form.remember" type="checkbox" class="peer sr-only" />
                        <span
                            class="flex size-[18px] flex-none items-center justify-center rounded-[4px] border text-[11px] text-bg peer-focus-visible:outline-2 peer-focus-visible:outline-accent"
                            :class="form.remember ? 'border-accent bg-accent' : 'border-divider bg-white'"
                            aria-hidden="true"
                        >{{ form.remember ? '✓' : '' }}</span>
                        <span class="muted text-[13px]">Keep me signed in</span>
                    </label>
                    <Link href="/forgot-password" class="text-[13px]">Forgot password?</Link>
                </div>
                <button type="submit" class="btn btn-primary min-h-[42px] justify-center" :disabled="form.processing">Log in</button>
            </form>
            <div class="muted mt-[22px] border-t border-divider pt-4 text-[13.5px]">
                New here? <Link href="/register" class="font-heading font-bold">Create a free account</Link>
            </div>
            <p v-if="demo" class="muted mt-4 text-xs">Demo account: maya.delgado@example.com / password</p>
        </div>
        <AccountPerks />
    </div>
</template>
