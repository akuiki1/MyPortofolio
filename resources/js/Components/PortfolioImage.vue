<script setup>
import { computed } from 'vue';

/**
 * Renders an image from the payload shape produced by App\Support\ProjectPresenter.
 *
 *   <PortfolioImage :image="project.cover" conversion="thumb" ratio="16/10" />
 *
 * All conversions are WebP, generated on upload. `width`/`height` + a fixed aspect
 * ratio reserve the box before the file arrives, which is what keeps CLS at zero.
 */
const props = defineProps({
    image: {
        type: Object,
        default: null,
    },
    /** thumb (640) | medium (1024) | large (1920) | original */
    conversion: {
        type: String,
        default: 'medium',
    },
    alt: {
        type: String,
        default: null,
    },
    /** CSS aspect-ratio for the wrapper; pass null to let the image size itself. */
    ratio: {
        type: String,
        default: '16/10',
    },
    /** The `sizes` hint that drives srcset selection. */
    sizes: {
        type: String,
        default: '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw',
    },
    /** Set on the LCP image only — everything else stays lazy. */
    eager: {
        type: Boolean,
        default: false,
    },
    imgClass: {
        type: String,
        default: 'h-full w-full object-cover',
    },
});

const src = computed(
    () => props.image?.urls?.[props.conversion] ?? props.image?.urls?.original ?? null,
);

const altText = computed(() => props.alt ?? props.image?.alt ?? '');

const wrapperStyle = computed(() => (props.ratio ? { aspectRatio: props.ratio } : {}));
</script>

<template>
    <div
        class="relative overflow-hidden bg-gray-100"
        :style="wrapperStyle"
    >
        <img
            v-if="src"
            :src="src"
            :srcset="image?.srcset || undefined"
            :sizes="image?.srcset ? sizes : undefined"
            :alt="altText"
            :width="image?.width || undefined"
            :height="image?.height || undefined"
            :loading="eager ? 'eager' : 'lazy'"
            :fetchpriority="eager ? 'high' : 'auto'"
            decoding="async"
            :class="imgClass"
        />

        <!-- No cover uploaded: a quiet placeholder, still announced correctly. -->
        <div
            v-else
            class="flex h-full w-full items-center justify-center bg-gray-100 text-gray-300"
            role="img"
            :aria-label="altText || 'No image'"
        >
            <svg
                class="h-10 w-10"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M18 9h.008v.008H18V9Zm.75 12H5.25A2.25 2.25 0 0 1 3 18.75V5.25A2.25 2.25 0 0 1 5.25 3h13.5A2.25 2.25 0 0 1 21 5.25v13.5A2.25 2.25 0 0 1 18.75 21Z"
                />
            </svg>
        </div>
    </div>
</template>
