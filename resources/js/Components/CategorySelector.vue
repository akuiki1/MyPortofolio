<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TokenSelector from '@/Components/TokenSelector.vue';

/**
 * Categories (BelongsToMany Category). Same interaction as tags but capped at five —
 * categories drive the public filter bar and it stops being a filter past that.
 */
const model = defineModel({ type: Array, default: () => [] });

defineProps({
    options: { type: Array, default: () => [] },
    error: { type: String, default: null },
    id: { type: String, default: 'categories' },
});
</script>

<template>
    <div>
        <InputLabel :for="id" :value="$t('portfolio.admin.form.categories')" />

        <TokenSelector
            v-model="model"
            :id="id"
            :options="options"
            :max="5"
            :describedby="`${id}-help`"
            placeholder="Web app, Branding…"
            class="mt-1"
        />

        <p :id="`${id}-help`" class="mt-1 text-xs text-gray-500">
            Up to 5. These become the filter buttons on the home page.
        </p>

        <InputError :message="error" class="mt-1" />
    </div>
</template>
