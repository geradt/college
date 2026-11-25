<script setup>
// The credit line every photo licence asks for: author, licence linked to its
// text, and a link back to where the photo came from.
defineProps({ photo: { type: Object, required: true } });
</script>

<template>
    <span class="muted block">
        Photo<template v-if="photo.credit">: {{ photo.credit }}</template>,
        <a v-if="photo.licenseUrl" :href="photo.licenseUrl" target="_blank" rel="noopener license">{{ photo.license }}</a>
        <template v-else>{{ photo.license }}</template>
        <template v-if="photo.sourceUrl">
            &middot; <a :href="photo.sourceUrl" target="_blank" rel="noopener">source</a>
        </template>
    </span>
</template>
