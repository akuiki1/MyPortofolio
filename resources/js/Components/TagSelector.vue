<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TokenSelector from '@/Components/TokenSelector.vue';

/**
 * Free-form tags (BelongsToMany Tag). Anything typed that does not exist yet is
 * created on save.
 */
const model = defineModel({ type: Array, default: () => [] });

defineProps({
    options: { type: Array, default: () => [] },
    error: { type: String, default: null },
    id: { type: String, default: 'tags' },
});
</script>

<template>
    <div>
        <InputLabel :for="id" :value="$t('portfolio.admin.form.tags')" />

        <TokenSelector
            v-model="model"
            :id="id"
            :options="options"
            :max="15"
            :describedby="`${id}-help`"
            placeholder="Vue, Laravel, UI…"
            class="mt-1"
        />

        <p :id="`${id}-help`" class="mt-1 text-xs text-gray-500">
            Enter or comma adds a tag. Backspace removes the last one.
        </p>

        <InputError :message="error" class="mt-1" />
    </div>
</template>
