<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Combobox from '@/Components/Combobox.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    resource: { type: Object, required: true },
    fields: { type: Array, required: true },
    values: { type: Object, required: true },
    record: { type: Object, default: null },
});

const base = `/admin/${props.resource.slug}`;
const editing = computed(() => props.record !== null);
const pageErrors = computed(() => usePage().props.errors || {});

// what the form sends: every field it can change
const editable = (f) => !f.readonly && !(editing.value && f.key);
const form = useForm(Object.fromEntries(props.fields.filter(editable).map((f) => [f.name, props.values[f.name] ?? (f.type === 'boolean' ? false : null)])));

const fileInput = ref({});
function submit() {
    const done = {
        preserveScroll: true,
        onSuccess: () => {
            for (const f of props.fields) {
                if (f.type === 'password' || f.type === 'image') form[f.name] = null;
                if (f.type === 'image' && fileInput.value[f.name]) fileInput.value[f.name].value = '';
            }
        },
    };
    if (editing.value) {
        form.transform((d) => ({ ...d, _method: 'put' })).post(`${base}/${encodeURIComponent(props.record.key)}`, done);
    } else {
        form.post(base, done);
    }
}

function remove() {
    if (confirm(`Delete this ${props.resource.singular}? This can't be undone.`)) {
        router.delete(`${base}/${encodeURIComponent(props.record.key)}`);
    }
}

const choiceName = (f, key) => f.choices?.find((c) => String(c.key) === String(key))?.name;
const shown = (f) => {
    const v = props.values[f.name];
    if (v === null || v === undefined || v === '') return '—';
    if (f.type === 'relation') return choiceName(f, v) ?? v;
    if (f.type === 'boolean') return v ? 'Yes' : 'No';
    if (f.type === 'select') return f.options.find((o) => o.key === String(v))?.name ?? v;
    return v;
};
const heading = computed(() => (editing.value ? props.record.title : `New ${props.resource.singular}`));
</script>

<template>
    <Head :title="`${heading} · Admin`" />
    <div class="mx-auto max-w-[860px]">
        <Link :href="base" class="muted text-[13px]">← {{ resource.label }}</Link>
        <div class="mt-1 mb-5 flex flex-wrap items-end gap-3">
            <h1 class="min-w-0 flex-1 text-[28px] break-words">{{ heading }}</h1>
            <button v-if="editing" type="button" class="btn btn-ghost text-danger" @click="remove">Delete</button>
        </div>

        <div v-if="pageErrors.delete || pageErrors.form" class="mb-4 rounded-sm border border-danger px-4 py-2 text-[13.5px] text-danger">
            {{ pageErrors.delete || pageErrors.form }}
        </div>

        <div v-if="record?.children?.length" class="mb-6 flex flex-wrap gap-2">
            <template v-for="c in record.children" :key="c.slug + c.fk">
                <Link :href="`/admin/${c.slug}?${c.fk}=${encodeURIComponent(c.value)}`" class="card-line inline-flex items-center gap-2 rounded-sm border px-3 py-[6px] text-[13px]">
                    <span class="font-semibold">{{ c.label }}</span>
                    <span v-if="record.children.filter((o) => o.slug === c.slug).length > 1" class="muted">as {{ c.via.toLowerCase() }}</span>
                    <span class="chip">{{ c.count }}</span>
                </Link>
            </template>
        </div>

        <form class="rounded-md border border-divider bg-white p-5" @submit.prevent="submit">
            <img v-if="record?.photo" :src="record.photo" alt="" class="mb-5 max-h-[260px] rounded-sm border border-divider object-cover" />

            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <div
                    v-for="f in fields"
                    :key="f.name"
                    :class="['textarea', 'image'].includes(f.type) ? 'sm:col-span-2' : ''"
                >
                    <!-- keys and timestamps: shown, not edited -->
                    <template v-if="!editable(f)">
                        <span class="muted mb-[5px] block text-[12.5px]">{{ f.label }}</span>
                        <span class="block font-heading text-[14.5px] font-semibold break-words">{{ shown(f) }}</span>
                    </template>

                    <label v-else-if="f.type === 'boolean'" class="flex items-center gap-3 pt-5">
                        <input v-model="form[f.name]" type="checkbox" class="size-[18px] accent-accent" />
                        <span class="text-[14px] font-semibold">{{ f.label }}</span>
                    </label>

                    <template v-else-if="f.type === 'relation'">
                        <span class="muted mb-[5px] block text-[12.5px]">{{ f.label }}<span v-if="f.required"> *</span></span>
                        <div class="flex items-start gap-2">
                            <div class="min-w-0 flex-1">
                                <Combobox
                                    :label="f.label"
                                    :items="f.choices"
                                    :selected-key="form[f.name]"
                                    :placeholder="choiceName(f, form[f.name]) || `Pick a ${f.label.toLowerCase()}`"
                                    :invalid="!!form.errors[f.name]"
                                    @pick="(key) => (form[f.name] = key)"
                                />
                            </div>
                            <button v-if="!f.required && form[f.name] !== null" type="button" class="btn btn-ghost text-xs" @click="form[f.name] = null">Clear</button>
                        </div>
                        <span v-if="form[f.name] !== null" class="muted mt-1 block text-xs">{{ choiceName(f, form[f.name]) }} ({{ form[f.name] }})</span>
                    </template>

                    <label v-else class="block">
                        <span class="muted mb-[5px] block text-[12.5px]">{{ f.label }}<span v-if="f.required && f.type !== 'password'"> *</span></span>
                        <textarea v-if="f.type === 'textarea'" v-model="form[f.name]" rows="4" class="input" :maxlength="f.maxLength || undefined"></textarea>
                        <select v-else-if="f.type === 'select'" v-model="form[f.name]" class="input">
                            <option :value="null">{{ f.required ? 'Pick one' : '—' }}</option>
                            <option v-for="o in f.options" :key="o.key" :value="o.key">{{ o.name }}</option>
                        </select>
                        <input
                            v-else-if="f.type === 'image'"
                            :ref="(el) => (fileInput[f.name] = el)"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="block text-[13px]"
                            @input="form[f.name] = $event.target.files[0] || null"
                        />
                        <input
                            v-else
                            v-model="form[f.name]"
                            class="input"
                            :type="{ integer: 'number', decimal: 'number', date: 'date', datetime: 'datetime-local', password: 'password', email: 'email', url: 'url' }[f.type] || 'text'"
                            :step="f.type === 'decimal' ? 'any' : undefined"
                            :min="f.min ?? undefined"
                            :max="f.type === 'integer' || f.type === 'decimal' ? (f.max ?? undefined) : undefined"
                            :maxlength="f.maxLength || undefined"
                            :autocomplete="f.type === 'password' ? 'new-password' : 'off'"
                        />
                    </label>

                    <span v-if="f.help && editable(f)" class="muted mt-1 block text-xs">{{ f.help }}</span>
                    <span v-if="form.errors[f.name]" class="mt-1 block text-xs text-danger">{{ form.errors[f.name] }}</span>
                </div>
            </div>

            <div v-if="editing && !resource.editable" class="muted mt-4 text-[13px]">This row is only its keys. Delete it and add a new one to change it.</div>
            <div v-if="!editing || resource.editable" class="mt-6 flex items-center gap-3">
                <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ editing ? 'Save changes' : `Add ${resource.singular}` }}</button>
                <span v-if="form.recentlySuccessful" class="muted text-[13px]">Saved.</span>
                <Link :href="base" class="btn btn-ghost">Cancel</Link>
            </div>
        </form>
    </div>
</template>
