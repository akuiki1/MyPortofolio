<script setup>
import { computed } from 'vue';
import { useAnalytics } from '@/Composables/useAnalytics';

/**
 * Renders one entry from `project.embeds`. The provider and the iframe URL are
 * resolved server-side (App\Support\MediaEmbed) so the admin preview and the public
 * page can never disagree.
 *
 * A URL from an unknown provider degrades to a plain outbound link.
 */
const props = defineProps({
    embed: {
        type: Object,
        required: true,
    },
    /** Skip lazy-loading for an embed that is above the fold. */
    eager: {
        type: Boolean,
        default: false,
    },
});

const { trackOutbound } = useAnalytics();

const labels = {
    youtube: 'YouTube',
    vimeo: 'Vimeo',
    figma: 'Figma',
    codepen: 'CodePen',
    link: 'Link',
};

const providerLabel = computed(() => labels[props.embed.provider] ?? 'Link');

const title = computed(
    () => props.embed.title || `${providerLabel.value} — ${props.embed.url}`,
);

const isPlayable = computed(() => Boolean(props.embed.embed_url));
</script>

<template>
    <figure class="overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
        <div
            v-if="isPlayable"
            class="w-full bg-black"
            :style="{ aspectRatio: embed.aspect || '16/9' }"
        >
            <iframe
                :src="embed.embed_url"
                :title="title"
                class="h-full w-full"
                :loading="eager ? 'eager' : 'lazy'"
                referrerpolicy="strict-origin-when-cross-origin"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                allowfullscreen
            />
        </div>

        <a
            v-else
            :href="embed.url"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center gap-3 p-4 text-sm text-gray-700 hover:bg-gray-100"
            @click="trackOutbound(embed.url)"
        >
            <span
                class="rounded bg-gray-900 px-2 py-1 text-xs font-semibold uppercase tracking-wide text-white"
            >
                {{ providerLabel }}
            </span>
            <span class="truncate">{{ embed.title || embed.url }}</span>
        </a>

        <figcaption
            v-if="isPlayable && embed.title"
            class="px-4 py-2 text-sm text-gray-600"
        >
            {{ embed.title }}
        </figcaption>
    </figure>
</template>
