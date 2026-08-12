<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PortfolioImage from '@/Components/PortfolioImage.vue';

/**
 * File picker with client-side previews for the cover (single) and the gallery
 * (multiple). Already-uploaded media is listed alongside the pending files and can
 * be marked for deletion — the ids go back to the server in `remove_gallery`.
 */
const files = defineModel({ type: [Array, Object, File], default: null });

const props = defineProps({
    id: { type: String, required: true },
    label: { type: String, required: true },
    help: { type: String, default: null },
    multiple: { type: Boolean, default: false },
    max: { type: Number, default: 12 },
    /** Media already stored on the server: array (gallery) or object (cover). */
    existing: { type: [Array, Object], default: null },
    /** ids the parent has queued for deletion */
    removed: { type: Array, default: () => [] },
    error: { type: String, default: null },
    progress: { type: Number, default: null },
});

const emit = defineEmits(['update:removed']);

const input = ref(null);
const dragging = ref(false);
const previews = ref([]);

const pending = computed(() => {
    if (!files.value) {
        return [];
    }

    return Array.isArray(files.value) ? files.value : [files.value];
});

const existingItems = computed(() => {
    if (!props.existing) {
        return [];
    }

    const items = Array.isArray(props.existing) ? props.existing : [props.existing];

    return items.filter((item) => item && !props.removed.includes(item.id));
});

function releasePreviews() {
    previews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
    previews.value = [];
}

watch(
    pending,
    (value) => {
        releasePreviews();
        previews.value = value.map((file) => ({
            name: file.name,
            size: file.size,
            url: URL.createObjectURL(file),
        }));
    },
    { immediate: true },
);

onBeforeUnmount(releasePreviews);

function accept(list) {
    const incoming = Array.from(list).filter((file) => file.type.startsWith('image/'));

    if (!incoming.length) {
        return;
    }

    if (!props.multiple) {
        files.value = incoming[0];

        return;
    }

    const room = props.max - (pending.value.length + existingItems.value.length);
    files.value = [...pending.value, ...incoming.slice(0, Math.max(room, 0))];
}

function onSelect(event) {
    accept(event.target.files);
    // Let the same file be picked again after it has been removed.
    event.target.value = '';
}

function onDrop(event) {
    dragging.value = false;
    accept(event.dataTransfer.files);
}

function removePending(index) {
    files.value = props.multiple ? pending.value.filter((_, i) => i !== index) : null;
}

function removeExisting(id) {
    emit('update:removed', [...props.removed, id]);
}

function restoreExisting(id) {
    emit(
        'update:removed',
        props.removed.filter((value) => value !== id),
    );
}

function formatSize(bytes) {
    if (!bytes) {
        return '';
    }

    return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}
</script>

<template>
    <div>
        <InputLabel :for="id" :value="label" />

        <div
            class="mt-1 rounded-lg border-2 border-dashed p-4 transition"
            :class="dragging ? 'border-indigo-400 bg-indigo-50' : 'border-gray-300 bg-white'"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <div class="flex flex-wrap items-center gap-3">
                <input
                    :id="id"
                    ref="input"
                    type="file"
                    class="sr-only"
                    accept="image/jpeg,image/png,image/webp,image/avif"
                    :multiple="multiple"
                    :aria-describedby="help ? `${id}-help` : undefined"
                    @change="onSelect"
                />

                <button
                    type="button"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    @click="input?.click()"
                >
                    {{ multiple ? 'Choose images' : 'Choose image' }}
                </button>

                <span class="text-xs text-gray-500">or drop files here</span>
            </div>

            <p v-if="help" :id="`${id}-help`" class="mt-2 text-xs text-gray-500">
                {{ help }}
            </p>

            <div
                v-if="progress !== null"
                class="mt-3 h-1.5 w-full overflow-hidden rounded bg-gray-200"
                role="progressbar"
                :aria-valuenow="progress"
                aria-valuemin="0"
                aria-valuemax="100"
            >
                <div class="h-full bg-indigo-600 transition-all" :style="{ width: `${progress}%` }" />
            </div>

            <!-- Already uploaded -->
            <ul
                v-if="existingItems.length"
                class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
            >
                <li
                    v-for="item in existingItems"
                    :key="item.id ?? item.urls?.original"
                    class="group relative overflow-hidden rounded-md border border-gray-200"
                >
                    <PortfolioImage :image="item" conversion="thumb" ratio="4/3" />

                    <button
                        v-if="item.id"
                        type="button"
                        class="absolute right-1 top-1 rounded bg-white/90 px-2 py-1 text-xs font-medium text-red-700 shadow hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                        :aria-label="`${$t('portfolio.admin.form.remove_image')}: ${item.alt}`"
                        @click="removeExisting(item.id)"
                    >
                        ✕
                    </button>
                </li>
            </ul>

            <!-- Queued for deletion (undo before saving) -->
            <ul v-if="removed.length" class="mt-3 flex flex-wrap gap-2">
                <li
                    v-for="id in removed"
                    :key="`removed-${id}`"
                    class="flex items-center gap-2 rounded bg-red-50 px-2 py-1 text-xs text-red-700"
                >
                    #{{ id }} — will be deleted on save
                    <button
                        type="button"
                        class="underline hover:no-underline"
                        @click="restoreExisting(id)"
                    >
                        undo
                    </button>
                </li>
            </ul>

            <!-- Pending uploads -->
            <ul
                v-if="previews.length"
                class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
            >
                <li
                    v-for="(preview, index) in previews"
                    :key="preview.url"
                    class="relative overflow-hidden rounded-md border border-indigo-200"
                >
                    <img
                        :src="preview.url"
                        :alt="preview.name"
                        class="aspect-[4/3] w-full object-cover"
                    />
                    <span
                        class="absolute inset-x-0 bottom-0 truncate bg-black/60 px-2 py-1 text-[10px] text-white"
                    >
                        {{ preview.name }} · {{ formatSize(preview.size) }}
                    </span>
                    <button
                        type="button"
                        class="absolute right-1 top-1 rounded bg-white/90 px-2 py-1 text-xs font-medium text-gray-700 shadow hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :aria-label="`${$t('portfolio.admin.form.remove_image')}: ${preview.name}`"
                        @click="removePending(index)"
                    >
                        ✕
                    </button>
                </li>
            </ul>
        </div>

        <InputError :message="error" class="mt-1" />
    </div>
</template>
