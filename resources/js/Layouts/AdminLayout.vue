<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

/**
 * Admin shell: sidebar, flash messages and the page title. Guarded server-side by
 * the `admin` middleware — this layout only assumes it is already behind it.
 */
defineProps({
    title: {
        type: String,
        default: null,
    },
});

const page = usePage();
const sidebarOpen = ref(false);
const flash = computed(() => page.props.flash ?? {});
const user = computed(() => page.props.auth?.user ?? null);

const nav = computed(() => [
    {
        label: 'portfolio.admin.nav.dashboard',
        href: route('admin.dashboard'),
        active: route().current('admin.dashboard'),
    },
    {
        label: 'portfolio.admin.nav.projects',
        href: route('admin.projects.index'),
        active: route().current('admin.projects.*'),
    },
    {
        label: 'portfolio.admin.nav.new_project',
        href: route('admin.projects.create'),
        active: route().current('admin.projects.create'),
    },
]);

// Close the mobile drawer whenever a navigation completes.
watch(
    () => page.url,
    () => {
        sidebarOpen.value = false;
    },
);

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <Head :title="title" />

    <div class="min-h-screen bg-gray-100">
        <div class="lg:flex">
            <!-- Sidebar -->
            <aside
                id="admin-sidebar"
                class="fixed inset-y-0 left-0 z-30 w-64 -translate-x-full border-r border-gray-200 bg-white transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
                :class="sidebarOpen ? 'translate-x-0' : ''"
                aria-label="Admin"
            >
                <div class="flex h-16 items-center gap-2 border-b border-gray-100 px-4">
                    <ApplicationLogo class="h-7 w-7 fill-current text-gray-800" />
                    <span class="text-sm font-semibold">{{ $t('portfolio.nav.admin') }}</span>
                </div>

                <nav class="flex flex-col gap-1 p-3 text-sm">
                    <Link
                        v-for="item in nav"
                        :key="item.href"
                        :href="item.href"
                        class="rounded-md px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="
                            item.active
                                ? 'bg-gray-900 font-medium text-white'
                                : 'text-gray-700 hover:bg-gray-100'
                        "
                        :aria-current="item.active ? 'page' : undefined"
                    >
                        {{ $t(item.label) }}
                    </Link>

                    <hr class="my-2 border-gray-100" />

                    <Link
                        :href="route('home')"
                        class="rounded-md px-3 py-2 text-gray-600 hover:bg-gray-100"
                    >
                        {{ $t('portfolio.admin.nav.view_site') }}
                    </Link>
                    <Link
                        :href="route('profile.edit')"
                        class="rounded-md px-3 py-2 text-gray-600 hover:bg-gray-100"
                    >
                        {{ $t('portfolio.admin.nav.profile') }}
                    </Link>
                    <button
                        type="button"
                        class="rounded-md px-3 py-2 text-left text-gray-600 hover:bg-gray-100"
                        @click="logout"
                    >
                        {{ $t('portfolio.nav.logout') }}
                    </button>
                </nav>
            </aside>

            <div
                v-show="sidebarOpen"
                class="fixed inset-0 z-20 bg-black/30 lg:hidden"
                aria-hidden="true"
                @click="sidebarOpen = false"
            />

            <!-- Content -->
            <div class="min-w-0 flex-1">
                <header
                    class="sticky top-0 z-10 flex h-16 items-center justify-between gap-4 border-b border-gray-200 bg-white px-4 sm:px-6"
                >
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            class="rounded p-2 text-gray-600 hover:bg-gray-100 lg:hidden"
                            :aria-expanded="sidebarOpen"
                            aria-controls="admin-sidebar"
                            aria-label="Toggle navigation"
                            @click="sidebarOpen = !sidebarOpen"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
                                />
                            </svg>
                        </button>

                        <h1 v-if="title" class="text-lg font-semibold text-gray-900">
                            {{ title }}
                        </h1>
                    </div>

                    <span class="truncate text-sm text-gray-500">{{ user?.name }}</span>
                </header>

                <div
                    v-if="flash.success || flash.error"
                    class="px-4 pt-4 sm:px-6"
                    role="status"
                    aria-live="polite"
                >
                    <div
                        class="rounded-md px-4 py-3 text-sm"
                        :class="
                            flash.error
                                ? 'bg-red-50 text-red-800 ring-1 ring-red-200'
                                : 'bg-green-50 text-green-800 ring-1 ring-green-200'
                        "
                    >
                        {{ flash.error || flash.success }}
                    </div>
                </div>

                <main class="p-4 sm:p-6">
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>
