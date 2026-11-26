<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineOptions({ layout: AdminLayout });

const props = defineProps({
    resource: { type: Object, required: true },
    columns: { type: Array, required: true },
    rows: { type: Array, required: true },
    page: { type: Object, required: true },
    filters: { type: Array, required: true },
    q: { type: String, default: '' },
    sort: { type: Object, required: true },
    searchable: { type: Boolean, default: false },
});

const errors = computed(() => usePage().props.errors || {});
const base = computed(() => `/admin/${props.resource.slug}`);
const filterQuery = computed(() => Object.fromEntries(props.filters.map((f) => [f.name, f.value])));

const term = ref(props.q);
let timer = null;
function search() {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(base.value, { ...filterQuery.value, q: term.value || undefined }, { preserveState: true, replace: true });
    }, 250);
}

function sortBy(column) {
    const dir = props.sort.column === column && props.sort.dir === 'asc' ? 'desc' : 'asc';
    router.get(base.value, { ...filterQuery.value, q: props.q || undefined, sort: column, dir }, { preserveState: true });
}

function clearFilter(name) {
    const query = { ...filterQuery.value, q: props.q || undefined };
    delete query[name];
    router.get(base.value, query);
}

function remove(row) {
    if (confirm(`Delete this ${props.resource.singular}? This can't be undone.`)) {
        router.delete(`${base.value}/${encodeURIComponent(row.key)}`, { preserveScroll: true });
    }
}

const createHref = computed(() => {
    const qs = new URLSearchParams(Object.entries(filterQuery.value).filter(([, v]) => v)).toString();
    return `${base.value}/create${qs ? '?' + qs : ''}`;
});
const show = (v) => (v === null || v === '' ? '—' : v);
</script>

<template>
    <Head :title="`${resource.label} · Admin`" />
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-0 flex-1">
            <h1 class="text-[28px]">{{ resource.label }}</h1>
            <p class="muted mt-1 text-[13px]">{{ page.total.toLocaleString() }} {{ page.total === 1 ? 'row' : 'rows' }}</p>
        </div>
        <Link v-if="resource.creatable" :href="createHref" class="btn btn-primary">Add {{ resource.singular }}</Link>
    </div>

    <div class="mb-3 flex flex-wrap items-center gap-2">
        <input v-if="searchable" v-model="term" type="search" class="input max-w-[320px]" :placeholder="`Search ${resource.label.toLowerCase()}`" aria-label="Search" @input="search" />
        <span v-for="f in filters" :key="f.name" class="chip is-on inline-flex items-center gap-2">
            {{ f.label }}: {{ f.shown }}
            <button type="button" class="font-bold" :aria-label="`Clear ${f.label} filter`" @click="clearFilter(f.name)">×</button>
        </span>
    </div>

    <div v-if="errors.delete" class="mb-3 rounded-sm border border-danger px-4 py-2 text-[13.5px] text-danger">{{ errors.delete }}</div>

    <div class="overflow-x-auto rounded-md border border-divider bg-white">
        <table class="table">
            <thead>
                <tr>
                    <th v-for="c in columns" :key="c.name" scope="col">
                        <button type="button" class="inline-flex items-center gap-1 font-inherit" @click="sortBy(c.name)">
                            {{ c.label }}
                            <span v-if="sort.column === c.name" aria-hidden="true">{{ sort.dir === 'asc' ? '▲' : '▼' }}</span>
                        </button>
                    </th>
                    <th scope="col"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.key" class="rowlink">
                    <td v-for="(c, i) in columns" :key="c.name" class="max-w-[360px] truncate">
                        <Link v-if="i === 0 && resource.editable" :href="`${base}/${encodeURIComponent(row.key)}/edit`" class="font-semibold">{{ show(row.cells[c.name]) }}</Link>
                        <span v-else :class="row.cells[c.name] === null ? 'muted' : ''">{{ show(row.cells[c.name]) }}</span>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <Link v-if="resource.editable" :href="`${base}/${encodeURIComponent(row.key)}/edit`" class="btn btn-ghost text-xs">Edit</Link>
                        <button type="button" class="btn btn-ghost text-xs text-danger" @click="remove(row)">Delete</button>
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td :colspan="columns.length + 1" class="muted py-6 text-center">Nothing here{{ q ? ` matches “${q}”` : '' }}.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-if="page.last > 1" class="mt-4 flex items-center justify-between gap-3 text-[13px]">
        <span class="muted">{{ page.from }} to {{ page.to }} of {{ page.total.toLocaleString() }}</span>
        <span class="flex gap-2">
            <Link v-if="page.prev" :href="page.prev" class="btn btn-secondary text-xs" preserve-scroll>Previous</Link>
            <span class="muted self-center">Page {{ page.current }} of {{ page.last }}</span>
            <Link v-if="page.next" :href="page.next" class="btn btn-secondary text-xs" preserve-scroll>Next</Link>
        </span>
    </div>
</template>
