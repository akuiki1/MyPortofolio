<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { useAnalytics } from '@/Composables/useAnalytics';

const props = defineProps({
    seo: { type: Object, default: () => ({}) },
    recaptcha_site_key: { type: String, default: null },
});

const page = usePage();
const { trackContactSubmitted } = useAnalytics();

const form = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
    website: '', // honeypot — must stay empty
    recaptcha_token: '',
});

const flash = computed(() => page.props.flash?.success ?? null);

onMounted(() => {
    if (!props.recaptcha_site_key || document.getElementById('recaptcha-v3')) {
        return;
    }

    const script = document.createElement('script');
    script.id = 'recaptcha-v3';
    script.src = `https://www.google.com/recaptcha/api.js?render=${props.recaptcha_site_key}`;
    script.async = true;
    document.head.appendChild(script);
});

async function submit() {
    if (props.recaptcha_site_key && window.grecaptcha) {
        await new Promise((resolve) => window.grecaptcha.ready(resolve));
        form.recaptcha_token = await window.grecaptcha.execute(props.recaptcha_site_key, {
            action: 'contact',
        });
    }

    // Plain Inertia visit — no separate JSON endpoint, no axios.
    form.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            trackContactSubmitted();
        },
    });
}
</script>

<template>
    <PublicLayout :seo="seo">
        <div class="mx-auto max-w-2xl px-4 py-16 sm:px-6">
            <h1 class="text-3xl font-bold tracking-tight">{{ $t('portfolio.contact.title') }}</h1>
            <p class="mt-3 text-gray-600">{{ $t('portfolio.contact.subtitle') }}</p>

            <div
                v-if="flash"
                class="mt-6 rounded-md bg-green-50 px-4 py-3 text-sm text-green-800 ring-1 ring-green-200"
                role="status"
                aria-live="polite"
            >
                {{ flash }}
            </div>

            <form class="mt-8 space-y-5" novalidate @submit.prevent="submit">
                <div>
                    <InputLabel for="name" :value="$t('portfolio.contact.fields.name')" />
                    <TextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-full"
                        autocomplete="name"
                        required
                        :aria-invalid="Boolean(form.errors.name)"
                        aria-describedby="name-error"
                    />
                    <InputError id="name-error" :message="form.errors.name" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="email" :value="$t('portfolio.contact.fields.email')" />
                    <TextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="mt-1 block w-full"
                        autocomplete="email"
                        required
                        :aria-invalid="Boolean(form.errors.email)"
                        aria-describedby="email-error"
                    />
                    <InputError id="email-error" :message="form.errors.email" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="subject" :value="$t('portfolio.contact.fields.subject')" />
                    <TextInput
                        id="subject"
                        v-model="form.subject"
                        type="text"
                        class="mt-1 block w-full"
                        required
                        :aria-invalid="Boolean(form.errors.subject)"
                        aria-describedby="subject-error"
                    />
                    <InputError id="subject-error" :message="form.errors.subject" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="message" :value="$t('portfolio.contact.fields.message')" />
                    <textarea
                        id="message"
                        v-model="form.message"
                        rows="6"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        :aria-invalid="Boolean(form.errors.message)"
                        aria-describedby="message-error"
                    />
                    <InputError id="message-error" :message="form.errors.message" class="mt-1" />
                </div>

                <!-- Honeypot: hidden from users and assistive tech, visible to bots. -->
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input
                        id="website"
                        v-model="form.website"
                        type="text"
                        tabindex="-1"
                        autocomplete="off"
                    />
                </div>

                <div class="flex items-center gap-3">
                    <PrimaryButton :disabled="form.processing">
                        {{
                            form.processing
                                ? $t('portfolio.contact.sending')
                                : $t('portfolio.contact.send')
                        }}
                    </PrimaryButton>

                    <p v-if="recaptcha_site_key" class="text-xs text-gray-400">
                        Protected by reCAPTCHA.
                    </p>
                </div>
            </form>
        </div>
    </PublicLayout>
</template>
