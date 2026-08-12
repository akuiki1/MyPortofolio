import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Replaces `:placeholders` in a translation line.
 *
 * @param {Record<string, string>} translations flattened `file.key` dictionary
 * @param {string} key
 * @param {Record<string, string|number>} replacements
 */
export function translate(translations, key, replacements = {}) {
    let line = translations?.[key];

    if (line === undefined) {
        // Missing key: show the key itself so the gap is obvious instead of silent.
        return key;
    }

    // "1 project|:count projects" — naive plural: second form when count !== 1.
    if (line.includes('|') && replacements.count !== undefined) {
        const [singular, plural] = line.split('|');
        line = Number(replacements.count) === 1 ? singular : plural;
    }

    return Object.entries(replacements).reduce(
        (result, [token, value]) => result.replaceAll(`:${token}`, String(value)),
        line,
    );
}

/**
 * `const { t } = useTranslations()` inside <script setup>.
 * In templates the global `$t()` (registered in app.js) does the same job.
 */
export function useTranslations() {
    const page = usePage();

    return {
        t: (key, replacements = {}) => translate(page.props.translations, key, replacements),
        locale: computed(() => page.props.locale),
        locales: computed(() => page.props.locales ?? {}),
    };
}
