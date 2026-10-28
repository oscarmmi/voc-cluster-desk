<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';

type Example = { id: number; body: string };
type Theme = { id: number; label: string; size: number; examples: Example[] };

const props = defineProps<{
    themes: Theme[];
    commentCount: number;
    clusteredCount: number;
    llmEnabled: boolean;
}>();

const themes = ref<Theme[]>(props.themes);
const clusteredCount = ref(props.clusteredCount);
const isClustering = ref(false);
const labelingTheme = ref<number | null>(null);
const search = ref('');
const notice = ref('');
const error = ref('');

const visibleThemes = computed(() => {
    const query = search.value.trim().toLowerCase();
    if (!query) return themes.value;
    return themes.value.filter((theme) =>
        [theme.label, ...theme.examples.map((example) => example.body)]
            .join(' ')
            .toLowerCase()
            .includes(query),
    );
});

const clusteredPercent = computed(() =>
    props.commentCount
        ? Math.round((clusteredCount.value / props.commentCount) * 100)
        : 0,
);

async function postJson(url: string) {
    const csrfToken = document.querySelector<HTMLMetaElement>(
        'meta[name="csrf-token"]',
    )?.content;
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        },
        body: JSON.stringify({}),
    });
    if (!response.ok)
        throw new Error(
            'The request could not be completed. Please try again.',
        );
    return response.json();
}

async function runClustering() {
    isClustering.value = true;
    notice.value = '';
    error.value = '';
    try {
        const result = await postJson('/cluster');
        themes.value = result.themes;
        clusteredCount.value = result.clusteredCount;
        notice.value = `Clustered ${result.clusteredCount} comments into ${result.themes.length} themes.`;
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Clustering failed. Please try again.';
    } finally {
        isClustering.value = false;
    }
}

async function nameTheme(theme: Theme) {
    labelingTheme.value = theme.id;
    error.value = '';
    try {
        const result = await postJson(`/themes/${theme.id}/label`);
        themes.value = themes.value.map((item) =>
            item.id === theme.id ? result.theme : item,
        );
        notice.value = `${theme.label} has been given a clearer name.`;
    } catch (exception) {
        error.value =
            exception instanceof Error
                ? exception.message
                : 'Theme naming failed. Please try again.';
    } finally {
        labelingTheme.value = null;
    }
}

const cardStyles = [
    {
        dot: 'bg-emerald-500',
        tint: 'bg-emerald-50 text-emerald-700',
        bar: 'bg-emerald-500',
    },
    {
        dot: 'bg-violet-500',
        tint: 'bg-violet-50 text-violet-700',
        bar: 'bg-violet-500',
    },
    {
        dot: 'bg-amber-500',
        tint: 'bg-amber-50 text-amber-700',
        bar: 'bg-amber-500',
    },
    { dot: 'bg-sky-500', tint: 'bg-sky-50 text-sky-700', bar: 'bg-sky-500' },
];
</script>

<template>
    <Head title="VOC Cluster Desk">
        <meta
            name="description"
            content="Turn customer feedback into clear, explainable themes with TF-IDF clustering and optional AI labels."
        />
    </Head>

    <div class="min-h-screen bg-[#f7f8fa] text-slate-900">
        <aside
            class="fixed inset-y-0 left-0 z-10 hidden w-[244px] flex-col border-r border-slate-200/80 bg-white px-5 py-6 lg:flex"
        >
            <a href="/" class="flex items-center gap-3 px-1">
                <span
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold tracking-tight text-white"
                    >voc</span
                >
                <span class="leading-tight"
                    ><span class="block text-sm font-semibold tracking-tight"
                        >Harbor Desk</span
                    ><span class="text-xs text-slate-500"
                        >VOC Cluster Desk</span
                    ></span
                >
            </a>

            <div
                class="mt-11 px-2 text-[10px] font-semibold tracking-[.16em] text-slate-400 uppercase"
            >
                Workspace
            </div>
            <nav class="mt-3 space-y-1">
                <a
                    href="#overview"
                    class="flex items-center gap-3 rounded-lg bg-slate-100 px-3 py-2.5 text-sm font-medium text-slate-900"
                >
                    <svg
                        class="h-[18px] w-[18px]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                    >
                        <rect x="3" y="3" width="7" height="7" rx="1.5" />
                        <rect x="14" y="3" width="7" height="7" rx="1.5" />
                        <rect x="3" y="14" width="7" height="7" rx="1.5" />
                        <rect x="14" y="14" width="7" height="7" rx="1.5" />
                    </svg>
                    Theme overview
                </a>
                <a
                    href="#feedback"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-900"
                >
                    <svg
                        class="h-[18px] w-[18px]"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                    >
                        <path
                            d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-9.5a7.5 7.5 0 1 1 17 0Z"
                        />
                        <path d="M8 10h8M8 14h5" />
                    </svg>
                    Customer comments
                    <span
                        class="ml-auto rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500"
                        >{{ commentCount }}</span
                    >
                </a>
            </nav>

            <div
                class="mt-auto rounded-xl border border-slate-200 bg-slate-50 p-4"
            >
                <div
                    class="flex items-center gap-2 text-xs font-semibold text-slate-700"
                >
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span
                    >Demo workspace
                </div>
                <p class="mt-2 text-xs leading-5 text-slate-500">
                    Fictional feedback only. Your clustering runs locally in
                    this app.
                </p>
            </div>
        </aside>

        <div class="lg:pl-[244px]">
            <header
                class="sticky top-0 z-[5] flex h-[68px] items-center justify-between border-b border-slate-200/80 bg-white/90 px-5 backdrop-blur md:px-9"
            >
                <div class="flex items-center gap-2 text-sm text-slate-400">
                    <span class="font-semibold text-slate-900 lg:hidden"
                        >Harbor Desk</span
                    ><span class="hidden lg:inline">Workspace</span
                    ><span class="hidden text-slate-300 lg:inline">/</span
                    ><span class="hidden font-medium text-slate-700 lg:inline"
                        >Voice of customer</span
                    >
                </div>
                <div class="flex items-center gap-3">
                    <span
                        class="hidden items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700 sm:flex"
                        ><span
                            class="h-1.5 w-1.5 rounded-full bg-emerald-500"
                        ></span
                        >All systems operational</span
                    >
                    <span
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-[#e9e5ff] text-xs font-semibold text-violet-700"
                        >HD</span
                    >
                </div>
            </header>

            <main
                id="overview"
                class="mx-auto max-w-[1320px] px-5 py-8 md:px-9 md:py-10"
            >
                <div
                    class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end"
                >
                    <div>
                        <div
                            class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-500"
                        >
                            <span>Insights</span
                            ><span class="text-slate-300">/</span
                            ><span class="text-violet-700">Theme overview</span>
                        </div>
                        <h1
                            class="text-[28px] font-semibold tracking-[-0.04em] text-slate-900 md:text-[34px]"
                        >
                            Voice of customer
                        </h1>
                        <p
                            class="mt-2 max-w-xl text-sm leading-6 text-slate-500"
                        >
                            Find the patterns behind every comment. Cluster
                            feedback into themes, then turn the signal into
                            something your team can act on.
                        </p>
                    </div>
                    <button
                        @click="runClustering"
                        :disabled="isClustering || commentCount === 0"
                        class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 text-sm font-medium text-white shadow-sm transition hover:bg-slate-700 disabled:cursor-wait disabled:opacity-60"
                    >
                        <svg
                            v-if="isClustering"
                            class="h-4 w-4 animate-spin"
                            viewBox="0 0 24 24"
                            fill="none"
                        >
                            <circle
                                class="opacity-25"
                                cx="12"
                                cy="12"
                                r="10"
                                stroke="currentColor"
                                stroke-width="4"
                            />
                            <path
                                class="opacity-80"
                                fill="currentColor"
                                d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"
                            />
                        </svg>
                        <svg
                            v-else
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                        >
                            <path d="M4 5h16M7 12h10m-7 7h4" />
                            <circle cx="7" cy="5" r="1.5" fill="currentColor" />
                            <circle
                                cx="15"
                                cy="12"
                                r="1.5"
                                fill="currentColor"
                            />
                            <circle
                                cx="10"
                                cy="19"
                                r="1.5"
                                fill="currentColor"
                            />
                        </svg>
                        {{
                            isClustering
                                ? 'Finding patterns…'
                                : 'Run clustering'
                        }}
                    </button>
                </div>

                <div
                    v-if="notice"
                    role="status"
                    class="mt-6 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                >
                    <span>{{ notice }}</span
                    ><button
                        class="ml-4 text-emerald-700 hover:text-emerald-950"
                        aria-label="Dismiss"
                        @click="notice = ''"
                    >
                        ×
                    </button>
                </div>
                <div
                    v-if="error"
                    role="alert"
                    class="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
                >
                    {{ error }}
                </div>

                <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article
                        class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,.03)]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-slate-500"
                                >Comments analyzed</span
                            ><span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600"
                                ><svg
                                    class="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                >
                                    <path
                                        d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-9.5a7.5 7.5 0 1 1 17 0Z"
                                    /></svg
                            ></span>
                        </div>
                        <div class="mt-4 text-3xl font-semibold tracking-tight">
                            {{ commentCount }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            Fictional customer comments
                        </div>
                    </article>
                    <article
                        class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,.03)]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-slate-500"
                                >Themes discovered</span
                            ><span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-50 text-violet-600"
                                ><svg
                                    class="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                >
                                    <circle cx="7" cy="7" r="3" />
                                    <circle cx="17" cy="8" r="2" />
                                    <circle cx="14" cy="17" r="3" />
                                    <path d="m9.5 9 2.5 5m2.8-4.3-1 4.5" /></svg
                            ></span>
                        </div>
                        <div class="mt-4 text-3xl font-semibold tracking-tight">
                            {{ themes.length }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            Distinct feedback clusters
                        </div>
                    </article>
                    <article
                        class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,.03)]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-slate-500"
                                >Comments clustered</span
                            ><span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600"
                                ><svg
                                    class="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                >
                                    <path d="m5 12 4 4L19 6" /></svg
                            ></span>
                        </div>
                        <div class="mt-4 text-3xl font-semibold tracking-tight">
                            {{ clusteredPercent
                            }}<span class="text-xl text-slate-400">%</span>
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            {{ clusteredCount }} of {{ commentCount }} comments
                            assigned
                        </div>
                    </article>
                    <article
                        class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,.03)]"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-slate-500"
                                >Labeling mode</span
                            ><span
                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600"
                                ><svg
                                    class="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                >
                                    <path
                                        d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-2-5.8L4 11l6-2.2L12 3Z"
                                    />
                                    <path
                                        d="m19 15 .9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15Z"
                                    /></svg
                            ></span>
                        </div>
                        <div class="mt-4 text-2xl font-semibold tracking-tight">
                            {{ llmEnabled ? 'Gemini AI' : 'Local demo' }}
                        </div>
                        <div class="mt-1 text-xs text-slate-400">
                            {{
                                llmEnabled
                                    ? 'Optional labels enabled'
                                    : 'Works without an API key'
                            }}
                        </div>
                    </article>
                </section>

                <section class="mt-9">
                    <div
                        class="mb-4 flex flex-col justify-between gap-3 sm:flex-row sm:items-end"
                    >
                        <div>
                            <h2 class="text-lg font-semibold tracking-tight">
                                Feedback themes
                                <span
                                    class="ml-1 text-sm font-normal text-slate-400"
                                    >{{ themes.length }}</span
                                >
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Clusters are formed from word-weighted
                                similarity, not predefined categories.
                            </p>
                        </div>
                        <label class="relative block"
                            ><svg
                                class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                            >
                                <circle cx="11" cy="11" r="7" />
                                <path d="m16 16 4 4" /></svg
                            ><input
                                v-model="search"
                                type="search"
                                placeholder="Search themes or comments"
                                class="h-10 w-full rounded-lg border border-slate-200 bg-white pr-3 pl-9 text-sm transition outline-none placeholder:text-slate-400 focus:border-violet-300 focus:ring-4 focus:ring-violet-50 sm:w-[250px]"
                        /></label>
                    </div>

                    <div
                        v-if="visibleThemes.length"
                        class="grid gap-4 xl:grid-cols-2"
                    >
                        <article
                            v-for="(theme, index) in visibleThemes"
                            :key="theme.id"
                            class="overflow-hidden rounded-xl border border-slate-200/80 bg-white shadow-[0_1px_2px_rgba(15,23,42,.03)] transition hover:border-slate-300 hover:shadow-sm"
                        >
                            <div class="p-5 md:p-6">
                                <div
                                    class="flex items-start justify-between gap-4"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-3"
                                    >
                                        <span
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                                            :class="
                                                cardStyles[
                                                    index % cardStyles.length
                                                ].tint
                                            "
                                            ><svg
                                                class="h-[19px] w-[19px]"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.7"
                                            >
                                                <circle cx="7" cy="7" r="3" />
                                                <circle cx="17" cy="8" r="2" />
                                                <circle cx="14" cy="17" r="3" />
                                                <path
                                                    d="m9.5 9 2.5 5m2.8-4.3-1 4.5"
                                                /></svg
                                        ></span>
                                        <div class="min-w-0">
                                            <div
                                                class="truncate text-[15px] font-semibold"
                                            >
                                                {{ theme.label }}
                                            </div>
                                            <div
                                                class="mt-1 flex items-center gap-1.5 text-xs text-slate-500"
                                            >
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full"
                                                    :class="
                                                        cardStyles[
                                                            index %
                                                                cardStyles.length
                                                        ].dot
                                                    "
                                                ></span
                                                >{{ theme.size }}
                                                {{
                                                    theme.size === 1
                                                        ? 'comment'
                                                        : 'comments'
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                    <button
                                        @click="nameTheme(theme)"
                                        :disabled="labelingTheme === theme.id"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-700 disabled:opacity-60"
                                        :title="
                                            llmEnabled
                                                ? 'Generate an AI label from the examples'
                                                : 'Generate a local demo label from the examples'
                                        "
                                    >
                                        <svg
                                            class="h-3.5 w-3.5"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                        >
                                            <path
                                                d="m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-2-5.8L4 11l6-2.2L12 3Z"
                                            /></svg
                                        >{{
                                            labelingTheme === theme.id
                                                ? 'Naming…'
                                                : 'Name theme'
                                        }}
                                    </button>
                                </div>
                                <div class="mt-5 space-y-3">
                                    <div
                                        v-for="example in theme.examples"
                                        :key="example.id"
                                        class="flex gap-3 rounded-lg bg-slate-50 px-3.5 py-3"
                                    >
                                        <span
                                            class="mt-[7px] h-1.5 w-1.5 shrink-0 rounded-full"
                                            :class="
                                                cardStyles[
                                                    index % cardStyles.length
                                                ].dot
                                            "
                                        ></span>
                                        <p
                                            class="text-[13px] leading-[1.55] text-slate-600"
                                        >
                                            “{{ example.body }}”
                                        </p>
                                    </div>
                                    <div
                                        v-if="
                                            theme.size > theme.examples.length
                                        "
                                        class="pl-5 text-xs font-medium text-slate-400"
                                    >
                                        +
                                        {{ theme.size - theme.examples.length }}
                                        more comments in this theme
                                    </div>
                                </div>
                                <div
                                    class="mt-5 flex items-center gap-3 border-t border-slate-100 pt-4"
                                >
                                    <span class="text-[11px] text-slate-400"
                                        >Share of all feedback</span
                                    >
                                    <div
                                        class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100"
                                    >
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="
                                                cardStyles[
                                                    index % cardStyles.length
                                                ].bar
                                            "
                                            :style="{
                                                width: `${commentCount ? Math.max(5, (theme.size / commentCount) * 100) : 0}%`,
                                            }"
                                        ></div>
                                    </div>
                                    <span
                                        class="w-8 text-right text-[11px] font-medium text-slate-500"
                                        >{{
                                            commentCount
                                                ? Math.round(
                                                      (theme.size /
                                                          commentCount) *
                                                          100,
                                                  )
                                                : 0
                                        }}%</span
                                    >
                                </div>
                            </div>
                        </article>
                    </div>

                    <div
                        v-else-if="themes.length"
                        class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center"
                    >
                        <p class="text-sm font-medium text-slate-700">
                            No matching themes
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            Try another search term.
                        </p>
                    </div>
                    <div
                        v-else
                        class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center"
                    >
                        <span
                            class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-violet-50 text-violet-600"
                            ><svg
                                class="h-6 w-6"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                            >
                                <circle cx="7" cy="7" r="3" />
                                <circle cx="17" cy="8" r="2" />
                                <circle cx="14" cy="17" r="3" />
                                <path d="m9.5 9 2.5 5m2.8-4.3-1 4.5" /></svg
                        ></span>
                        <h3 class="mt-4 text-sm font-semibold">
                            Ready to find your first themes?
                        </h3>
                        <p
                            class="mx-auto mt-1 max-w-md text-sm leading-6 text-slate-500"
                        >
                            Run the deterministic TF-IDF clustering pass to
                            group related feedback. Each cluster stays
                            explainable through its example comments.
                        </p>
                        <button
                            @click="runClustering"
                            :disabled="isClustering || commentCount === 0"
                            class="mt-5 inline-flex h-10 items-center gap-2 rounded-lg bg-slate-900 px-4 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-60"
                        >
                            {{
                                isClustering
                                    ? 'Finding patterns…'
                                    : 'Run clustering'
                            }}
                        </button>
                    </div>
                </section>

                <section
                    id="feedback"
                    class="mt-9 rounded-xl border border-slate-200/80 bg-white p-5 md:p-6"
                >
                    <div
                        class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600"
                                ><svg
                                    class="h-[18px] w-[18px]"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.7"
                                >
                                    <path
                                        d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-9.5a7.5 7.5 0 1 1 17 0Z"
                                    /></svg
                            ></span>
                            <div>
                                <h2 class="text-sm font-semibold">
                                    About this dataset
                                </h2>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    A small, fictional sample created to make
                                    the workflow easy to explore.
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span
                                class="rounded-md bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600"
                                >12 sample comments</span
                            ><span
                                class="rounded-md bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600"
                                >3 seeded topics</span
                            ><span
                                class="rounded-md bg-slate-100 px-2.5 py-1.5 text-xs text-slate-600"
                                >No real customer data</span
                            >
                        </div>
                    </div>
                </section>
                <footer
                    class="flex flex-col gap-2 py-7 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between"
                >
                    <span
                        >VOC Cluster Desk <span class="px-1">·</span> An
                        explainable AI demo</span
                    ><span
                        >TF-IDF cosine similarity
                        <span class="px-1">·</span> Optional Gemini labels</span
                    >
                </footer>
            </main>
        </div>
    </div>
</template>
