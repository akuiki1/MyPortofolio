<script setup>
import { computed, ref } from 'vue';

/**
 * Accessible tag-style multi select. Values are plain strings — the server turns
 * them into Category/Tag rows with findOrCreateByName(), which is what makes
 * "type a new one and hit Enter" work without a second round trip.
 *
 * Used through <TagSelector> and <CategorySelector>.
 */
const model = defineModel({
    type: Array,
    default: () => [],
});

const props = defineProps({
    id: { type: String, required: true },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: '' },
    max: { type: Number, default: null },
    allowCreate: { type: Boolean, default: true },
    describedby: { type: String, default: null },
});

const query = ref('');
const open = ref(false);
const activeIndex = ref(-1);
const input = ref(null);

const atLimit = computed(() => props.max !== null && model.value.length >= props.max);

const suggestions = computed(() => {
    const term = query.value.trim().toLowerCase();

    return props.options
        .filter((option) => !model.value.some((v) => v.toLowerCase() === option.toLowerCase()))
        .filter((option) => !term || option.toLowerCase().includes(term))
        .slice(0, 8);
});

const canCreate = computed(() => {
    const term = query.value.trim();

    return (
        props.allowCreate &&
        term.length > 0 &&
        !atLimit.value &&
        !props.options.some((o) => o.toLowerCase() === term.toLowerCase()) &&
        !model.value.some((v) => v.toLowerCase() === term.toLowerCase())
    );
});

function add(value) {
    const clean = String(value).trim();

    if (!clean || atLimit.value) {
        return;
    }

    if (!model.value.some((v) => v.toLowerCase() === clean.toLowerCase())) {
        model.value = [...model.value, clean];
    }

    query.value = '';
    activeIndex.value = -1;
}

function remove(index) {
    model.value = model.value.filter((_, i) => i !== index);
    input.value?.focus();
}

function onKeydown(event) {
    if (event.key === 'Enter' || event.key === ',') {
        event.preventDefault();

        if (activeIndex.value >= 0 && suggestions.value[activeIndex.value]) {
            add(suggestions.value[activeIndex.value]);

            return;
        }

        // Commit whatever was typed. Not gated on `canCreate` — that flag only
        // decides whether the "+ new" row is shown, and typing the exact name of an
        // existing option must still add it. add() dedupes.
        if (query.value.trim()) {
            add(query.value);
        }

        return;
    }

    if (event.key === 'Backspace' && query.value === '' && model.value.length) {
        remove(model.value.length - 1);

        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        open.value = true;
        activeIndex.value = Math.min(activeIndex.value + 1, suggestions.value.length - 1);

        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex.value = Math.max(activeIndex.value - 1, -1);

        return;
    }

    if (event.key === 'Escape') {
        open.value = false;
        activeIndex.value = -1;
    }
}
</script>

<template>
    <div class="relative">
        <div
            class="flex flex-wrap items-center gap-1.5 rounded-md border border-gray-300 bg-white p-1.5 shadow-sm focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500"
        >
            <span
                v-for="(value, index) in model"
                :key="value"
                class="inline-flex items-center gap-1 rounded bg-gray-100 py-0.5 pl-2 pr-1 text-sm text-gray-800"
            >
                {{ value }}
                <button
                    type="button"
                    class="rounded p-0.5 text-gray-500 hover:bg-gray-200 hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    :aria-label="`Remove ${value}`"
                    @click="remove(index)"
                >
                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path
                            d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z"
                        />
                    </svg>
                </button>
            </span>

            <input
                :id="id"
                ref="input"
                v-model="query"
                type="text"
                role="combobox"
                autocomplete="off"
                :aria-expanded="open && (suggestions.length > 0 || canCreate)"
                :aria-controls="`${id}-listbox`"
                :aria-describedby="describedby"
                :placeholder="atLimit ? '' : placeholder"
                :disabled="atLimit"
                class="min-w-[8rem] flex-1 border-0 p-1 text-sm focus:ring-0 disabled:bg-transparent"
                @focus="open = true"
                @blur="open = false"
                @keydown="onKeydown"
            />
        </div>

        <ul
            v-show="open && (suggestions.length > 0 || canCreate)"
            :id="`${id}-listbox`"
            role="listbox"
            class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-md border border-gray-200 bg-white py-1 shadow-lg"
        >
            <li
                v-for="(option, index) in suggestions"
                :key="option"
                role="option"
                :aria-selected="index === activeIndex"
                class="cursor-pointer px-3 py-1.5 text-sm"
                :class="index === activeIndex ? 'bg-indigo-50 text-indigo-900' : 'text-gray-700'"
                @mousedown.prevent="add(option)"
                @mouseenter="activeIndex = index"
            >
                {{ option }}
            </li>

            <li
                v-if="canCreate"
                role="option"
                :aria-selected="false"
                class="cursor-pointer px-3 py-1.5 text-sm text-gray-500"
                @mousedown.prevent="add(query)"
            >
                + “{{ query.trim() }}”
            </li>
        </ul>
    </div>
</template>
