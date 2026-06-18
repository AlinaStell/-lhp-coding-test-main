<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';

interface City {
    city: string;
    country: string;
    lat: number;
    lng: number;
}

interface EventLocation {
    city: string;
    country: string;
    timezone: string;
    label: string;
}

interface EventItem {
    id: string;
    type: string;
    status: string;
    name: string;
    description: string;
    pricing: { currency: string; min_price: string };
    starts_at: number;
    location: EventLocation;
    images: Array<{ path: string; alt: string }>;
}

const props = defineProps<{
    cities: City[];
    statuses: string[];
}>();

const form = reactive({
    from: '',
    to: '',
    city: '',
    status: '',
});

const events = ref<EventItem[]>([]);
const page = ref(0);
const lastPage = ref<number | null>(null);
const total = ref<number | null>(null);
const loading = ref(false);
const hasLoadedOnce = ref(false);
const modal = ref<EventItem | null>(null);
const attendee = reactive({ name: '', email: '' });
const attendeeError = ref('');
const attendeeSuccess = ref('');
const attendeeLoading = ref(false);
const sentinel = ref<HTMLElement | null>(null);
let observer: IntersectionObserver | null = null;

const hasMore = computed(() => lastPage.value === null || page.value < lastPage.value);

const selectedCity = computed(() => {
    return props.cities.find((c) => `${c.city}|${c.country}` === form.city) ?? null;
});

async function loadMore() {
    if (loading.value || !hasMore.value) {
        return;
    }
    loading.value = true;

    const params = new URLSearchParams({ page: String(page.value + 1) });
    if (form.from) params.set('from', form.from);
    if (form.to) params.set('to', form.to);
    if (form.status) params.set('status', form.status);
    if (selectedCity.value) {
        params.set('lat', String(selectedCity.value.lat));
        params.set('lng', String(selectedCity.value.lng));
    }

    try {
        const response = await fetch(`/events/data?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        const payload = await response.json();

        events.value.push(...payload.data);
        page.value = payload.current_page;
        lastPage.value = payload.last_page;
        total.value = payload.total;
        hasLoadedOnce.value = true;
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    events.value = [];
    page.value = 0;
    lastPage.value = null;
    total.value = null;
    hasLoadedOnce.value = false;
    loadMore();
    // todo: sync filters to url so they survive a refresh
}

function openModal(event: EventItem) {
    modal.value = event;
    attendee.name = '';
    attendee.email = '';
    attendeeError.value = '';
    attendeeSuccess.value = '';
}

function closeModal() {
    modal.value = null;
}

async function submitAttendee() {
    if (!modal.value) {
        return;
    }
    attendeeLoading.value = true;
    attendeeError.value = '';
    attendeeSuccess.value = '';

    const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';

    try {
        const response = await fetch(`/events/${modal.value.id}/attendees`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(attendee),
        });
        const payload = await response.json();

        if (!response.ok) {
            attendeeError.value = payload.errors?.email?.[0] ?? payload.errors?.name?.[0] ?? payload.message ?? 'Something went wrong.';
        } else {
            attendeeSuccess.value = payload.message;
        }
    } catch (e) {
        attendeeError.value = 'Something went wrong, try again.';
    } finally {
        attendeeLoading.value = false;
    }
}

const typeClass = (type: string) => {
    const map: Record<string, string> = {
        concert: 'bg-purple-100 text-purple-700',
        conference: 'bg-blue-100 text-blue-700',
        meetup: 'bg-teal-100 text-teal-700',
        workshop: 'bg-amber-100 text-amber-700',
        festival: 'bg-orange-100 text-orange-700',
        sports: 'bg-green-100 text-green-700',
        networking: 'bg-slate-100 text-slate-700',
        exhibition: 'bg-pink-100 text-pink-700',
    };
    return map[type] ?? 'bg-zinc-100 text-zinc-600';
};

const statusClass = (status: string) => {
    const map: Record<string, string> = {
        sold_out: 'bg-amber-500',
        cancelled: 'bg-red-500',
        draft: 'bg-zinc-400',
    };
    return map[status] ?? '';
};

function formatDate(ts: number, timezone: string) {
    if (!ts) return '—';
    try {
        return new Intl.DateTimeFormat('en-US', {
            timeZone: timezone,
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            timeZoneName: 'short',
        }).format(new Date(ts * 1000));
    } catch {
        return new Date(ts * 1000).toLocaleString();
    }
}

function formatPrice(price: string, currency: string) {
    const num = parseFloat(price);
    if (num === 0) return 'Free';
    return new Intl.NumberFormat('en-US', { style: 'currency', currency, maximumFractionDigits: 0 }).format(num);
}

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            if (entries[0]?.isIntersecting) {
                loadMore();
            }
        },
        { rootMargin: '600px' },
    );
    if (sentinel.value) {
        observer.observe(sentinel.value);
    }
    loadMore();
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Head title="Events · Grid" />

    <Transition name="fade">
        <div v-if="modal" class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm" @click="closeModal" />
    </Transition>

    <Transition name="slide-up">
        <div
            v-if="modal"
            class="fixed bottom-0 left-1/2 z-50 w-full max-w-md -translate-x-1/2 rounded-t-2xl bg-white p-6 shadow-2xl sm:top-1/2 sm:bottom-auto sm:-translate-y-1/2 sm:rounded-2xl dark:bg-zinc-900"
            role="dialog"
        >
            <div class="mb-4 flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Register interest</h2>
                    <p class="mt-0.5 line-clamp-1 text-sm text-zinc-500">{{ modal.name }}</p>
                </div>
                <button class="rounded-lg p-1 text-zinc-400 hover:bg-zinc-100" @click="closeModal">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-if="attendeeSuccess" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ attendeeSuccess }}
            </div>

            <form v-else class="flex flex-col gap-3" @submit.prevent="submitAttendee">
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-muted-foreground" for="att-name">Name</label>
                    <input
                        id="att-name"
                        v-model="attendee.name"
                        type="text"
                        required
                        placeholder="Jane Smith"
                        class="h-9 rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                    />
                </div>
                <div class="flex flex-col gap-1">
                    <label class="text-xs text-muted-foreground" for="att-email">Email</label>
                    <input
                        id="att-email"
                        v-model="attendee.email"
                        type="email"
                        required
                        placeholder="jane@example.com"
                        class="h-9 rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-violet-400 focus:ring-2 focus:ring-violet-100"
                    />
                </div>
                <p v-if="attendeeError" class="text-xs text-red-500">{{ attendeeError }}</p>
                <button
                    type="submit"
                    :disabled="attendeeLoading"
                    class="mt-1 h-9 rounded-lg bg-violet-600 px-4 text-sm font-semibold text-white transition hover:bg-violet-700 disabled:opacity-60"
                >
                    {{ attendeeLoading ? 'Registering…' : 'Register' }}
                </button>
            </form>
        </div>
    </Transition>

    <div class="min-h-screen bg-zinc-50 dark:bg-zinc-950">
        <div class="sticky top-0 z-20 border-b border-zinc-200 bg-white/90 backdrop-blur dark:border-zinc-800 dark:bg-zinc-900/90">
            <div class="mx-auto max-w-7xl px-4 py-3">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="mr-auto">
                        <h1 class="text-xl font-semibold">Events</h1>
                        <p class="text-sm text-muted-foreground">
                            {{ total !== null ? `${total.toLocaleString()} total events` : '—' }}
                        </p>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs text-muted-foreground">From</label>
                        <input v-model="form.from" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs text-muted-foreground">To</label>
                        <input v-model="form.to" type="date" class="h-9 rounded-md border border-input bg-background px-3 text-sm" />
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs text-muted-foreground">Location</label>
                        <select v-model="form.city" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                            <option value="">All locations</option>
                            <option v-for="c in cities" :key="`${c.city}|${c.country}`" :value="`${c.city}|${c.country}`">
                                {{ c.city }}, {{ c.country }}
                            </option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs text-muted-foreground">Status</label>
                        <select v-model="form.status" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                            <option value="">All</option>
                            <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
                        </select>
                    </div>
                    <button
                        class="h-9 rounded-md bg-violet-600 px-4 text-sm font-semibold text-white transition hover:bg-violet-700"
                        @click="applyFilters"
                    >
                        Filter
                    </button>
                </div>
            </div>
        </div>

        <div class="mx-auto max-w-7xl px-4 py-6">
            <TransitionGroup name="card" tag="div" class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" appear>
                <article
                    v-for="event in events"
                    :key="event.id"
                    class="group flex flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div class="relative aspect-[16/9] overflow-hidden bg-zinc-100">
                        <img
                            :src="event.images[0]?.path"
                            :alt="event.name"
                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                            loading="lazy"
                        />
                        <span
                            v-if="event.status !== 'published'"
                            class="absolute top-2 right-2 rounded-full px-2 py-0.5 text-xs font-semibold text-white"
                            :class="statusClass(event.status)"
                        >
                            {{ event.status.replace('_', ' ') }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col gap-2 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold capitalize" :class="typeClass(event.type)">
                                {{ event.type }}
                            </span>
                            <span class="text-xs font-semibold text-muted-foreground">
                                {{ formatPrice(event.pricing.min_price, event.pricing.currency) }}
                            </span>
                        </div>

                        <h2 class="line-clamp-2 text-sm font-semibold leading-snug">{{ event.name }}</h2>

                        <p class="line-clamp-2 text-xs text-muted-foreground">{{ event.description }}</p>

                        <div class="mt-auto flex flex-col gap-1.5 pt-2 text-xs text-muted-foreground">
                            <div class="flex items-center gap-1.5">
                                <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span class="truncate">{{ event.location.label }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="truncate">{{ formatDate(event.starts_at, event.location.timezone) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-zinc-100 px-4 py-3 dark:border-zinc-800">
                        <button
                            class="w-full rounded-lg bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700 transition hover:bg-violet-100 dark:bg-violet-900/30 dark:text-violet-300"
                            @click="openModal(event)"
                        >
                            Register interest →
                        </button>
                    </div>
                </article>
            </TransitionGroup>

            <div ref="sentinel" class="py-4 text-center text-sm text-muted-foreground">
                <span v-if="loading">loading...</span>
                <span v-else-if="!hasMore && hasLoadedOnce && events.length === 0">No events found.</span>
                <span v-else-if="!hasMore && hasLoadedOnce">All {{ total?.toLocaleString() }} events loaded.</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.slide-up-enter-active,
.slide-up-leave-active {
    transition: all 0.25s ease;
}
.slide-up-enter-from,
.slide-up-leave-to {
    opacity: 0;
    transform: translate(-50%, 16px);
}

.card-enter-active {
    transition: all 0.35s ease;
}
.card-enter-from {
    opacity: 0;
    transform: translateY(10px);
}
</style>
