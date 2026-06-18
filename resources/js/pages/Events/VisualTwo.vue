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

interface DateGroup {
    label: string;
    key: string;
    events: EventItem[];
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

const groups = computed<DateGroup[]>(() => {
    const map: Record<string, DateGroup> = {};
    const now = Date.now();

    for (const event of events.value) {
        const d = new Date(event.starts_at * 1000);
        const key = d.toISOString().slice(0, 10);

        if (!map[key]) {
            map[key] = { key, label: dateLabel(d, now), events: [] };
        }
        map[key].events.push(event);
    }

    return Object.values(map).sort((a, b) => a.key.localeCompare(b.key));
});

function dateLabel(d: Date, now: number) {
    const today = new Date(now);
    const isSameDay = (a: Date, b: Date) =>
        a.getUTCFullYear() === b.getUTCFullYear() && a.getUTCMonth() === b.getUTCMonth() && a.getUTCDate() === b.getUTCDate();

    if (isSameDay(d, today)) return 'Today';
    if (isSameDay(d, new Date(now + 86400000))) return 'Tomorrow';
    if (isSameDay(d, new Date(now - 86400000))) return 'Yesterday';

    return new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' }).format(d);
}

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
    // todo: push filters into the url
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

const typeGradient = (type: string) => {
    const map: Record<string, string> = {
        concert: 'from-violet-500 to-purple-700',
        conference: 'from-blue-500 to-cyan-700',
        meetup: 'from-teal-500 to-emerald-700',
        workshop: 'from-amber-500 to-orange-600',
        festival: 'from-orange-500 to-red-600',
        sports: 'from-green-500 to-emerald-700',
        networking: 'from-slate-500 to-zinc-700',
        exhibition: 'from-pink-500 to-rose-700',
    };
    return map[type] ?? 'from-zinc-500 to-zinc-700';
};

const typeIcon = (type: string) => {
    const map: Record<string, string> = {
        concert: '♪',
        conference: '📊',
        meetup: '☕',
        workshop: '🛠',
        festival: '🎪',
        sports: '🏆',
        networking: '🤝',
        exhibition: '🎨',
    };
    return map[type] ?? '•';
};

function formatTime(ts: number, timezone: string) {
    if (!ts) return '—';
    try {
        return new Intl.DateTimeFormat('en-US', {
            timeZone: timezone,
            hour: 'numeric',
            minute: '2-digit',
            timeZoneName: 'short',
        }).format(new Date(ts * 1000));
    } catch {
        return new Date(ts * 1000).toLocaleTimeString();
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
    <Head title="Events · Timeline" />

    <Transition name="fade">
        <div v-if="modal" class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm" @click="closeModal" />
    </Transition>

    <Transition name="pop">
        <div
            v-if="modal"
            class="fixed top-1/2 left-1/2 z-50 w-full max-w-md -translate-x-1/2 -translate-y-1/2 rounded-2xl bg-white p-6 shadow-2xl dark:bg-zinc-900"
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
                <input
                    v-model="attendee.name"
                    type="text"
                    required
                    placeholder="Your name"
                    class="h-9 rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-sky-400 focus:ring-2 focus:ring-sky-100"
                />
                <input
                    v-model="attendee.email"
                    type="email"
                    required
                    placeholder="your@email.com"
                    class="h-9 rounded-lg border border-input bg-background px-3 text-sm outline-none focus:border-sky-400 focus:ring-2 focus:ring-sky-100"
                />
                <p v-if="attendeeError" class="text-xs text-red-500">{{ attendeeError }}</p>
                <button
                    type="submit"
                    :disabled="attendeeLoading"
                    class="mt-1 h-9 rounded-lg bg-sky-600 px-4 text-sm font-semibold text-white transition hover:bg-sky-700 disabled:opacity-60"
                >
                    {{ attendeeLoading ? 'Registering…' : 'Register' }}
                </button>
            </form>
        </div>
    </Transition>

    <div class="min-h-screen bg-gradient-to-br from-slate-950 via-sky-950 to-slate-950 text-white">
        <div class="border-b border-white/10 bg-white/5 backdrop-blur">
            <div class="mx-auto max-w-4xl px-4 py-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="mr-auto">
                        <h1 class="text-xl font-semibold">Timeline</h1>
                        <p class="text-sm text-sky-300">
                            {{ total !== null ? `${total.toLocaleString()} total events` : '—' }}
                        </p>
                    </div>
                    <input v-model="form.from" type="date" class="h-9 rounded-md border border-white/20 bg-white/10 px-3 text-sm text-white" />
                    <input v-model="form.to" type="date" class="h-9 rounded-md border border-white/20 bg-white/10 px-3 text-sm text-white" />
                    <select v-model="form.city" class="h-9 rounded-md border border-white/20 bg-white/10 px-3 text-sm text-white">
                        <option value="" class="bg-slate-900">All cities</option>
                        <option v-for="c in cities" :key="`${c.city}|${c.country}`" :value="`${c.city}|${c.country}`" class="bg-slate-900">
                            {{ c.city }}, {{ c.country }}
                        </option>
                    </select>
                    <select v-model="form.status" class="h-9 rounded-md border border-white/20 bg-white/10 px-3 text-sm text-white">
                        <option value="" class="bg-slate-900">All</option>
                        <option v-for="s in statuses" :key="s" :value="s" class="bg-slate-900">{{ s }}</option>
                    </select>
                    <button
                        class="h-9 rounded-md bg-sky-500 px-4 text-sm font-semibold text-white transition hover:bg-sky-400"
                        @click="applyFilters"
                    >
                        Filter
                    </button>
                </div>
            </div>
        </div>

        <div class="mx-auto max-w-4xl px-4 py-10">
            <div v-for="group in groups" :key="group.key" class="mb-10">
                <div class="mb-6 flex items-center gap-4">
                    <div class="h-px flex-1 bg-white/10" />
                    <span class="rounded-full border border-sky-500/40 bg-sky-500/10 px-4 py-1 text-sm font-semibold text-sky-300">
                        {{ group.label }}
                    </span>
                    <div class="h-px flex-1 bg-white/10" />
                </div>

                <div class="relative ml-6 border-l border-white/10 pl-8">
                    <TransitionGroup name="entry" appear>
                        <div v-for="event in group.events" :key="event.id" class="mb-5">
                            <div
                                class="absolute -left-3 flex size-6 items-center justify-center rounded-full bg-gradient-to-br text-xs shadow-lg ring-2 ring-slate-900"
                                :class="typeGradient(event.type)"
                            >
                                {{ typeIcon(event.type) }}
                            </div>

                            <div class="group overflow-hidden rounded-2xl border border-white/10 bg-white/5 backdrop-blur transition-all duration-300 hover:border-white/20 hover:bg-white/10">
                                <div class="flex">
                                    <div class="relative w-28 shrink-0 overflow-hidden sm:w-36">
                                        <img
                                            :src="event.images[0]?.path"
                                            :alt="event.name"
                                            class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                        />
                                        <div class="absolute inset-0 bg-gradient-to-br opacity-50" :class="typeGradient(event.type)" />
                                    </div>

                                    <div class="flex flex-1 flex-col gap-1.5 p-4">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-semibold capitalize text-sky-300">{{ event.type }}</span>
                                            <span
                                                v-if="event.status !== 'published'"
                                                class="rounded-full bg-white/10 px-2 py-0.5 text-xs font-semibold"
                                            >
                                                {{ event.status.replace('_', ' ') }}
                                            </span>
                                            <span class="ml-auto text-xs text-white/50">
                                                {{ formatPrice(event.pricing.min_price, event.pricing.currency) }}
                                            </span>
                                        </div>

                                        <h3 class="line-clamp-1 text-sm font-semibold sm:text-base">{{ event.name }}</h3>

                                        <p class="line-clamp-2 text-xs text-white/60">{{ event.description }}</p>

                                        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-xs text-white/50">
                                            <span class="flex items-center gap-1">
                                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                {{ formatTime(event.starts_at, event.location.timezone) }}
                                            </span>
                                            <span class="flex items-center gap-1">
                                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                {{ event.location.label }}
                                            </span>
                                            <button class="ml-auto text-sky-400 transition hover:text-sky-300" @click="openModal(event)">
                                                Register →
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </TransitionGroup>
                </div>
            </div>

            <div ref="sentinel" class="py-4 text-center text-sm text-white/30">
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

.pop-enter-active,
.pop-leave-active {
    transition: all 0.25s ease;
}
.pop-enter-from,
.pop-leave-to {
    opacity: 0;
    transform: translate(-50%, calc(-50% + 12px)) scale(0.97);
}

.entry-enter-active {
    transition: all 0.35s ease;
}
.entry-enter-from {
    opacity: 0;
    transform: translateX(-8px);
}
</style>
