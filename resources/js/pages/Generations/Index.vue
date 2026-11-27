<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import GenerationController from '@/actions/App/Http/Controllers/GenerationController';
import GenerationHistoryController from '@/actions/App/Http/Controllers/GenerationHistoryController';
import Heading from '@/components/Heading.vue';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface Generation {
    id: number;
    uuid: string;
    prompt: string;
    size: string;
    quality: string;
    reference_images: string[] | null;
    status: string;
    image: string | null;
    error: unknown;
    rates: unknown;
    usage: unknown;
    supplier_cost_nanodollars: number | null;
    billed_amount_nanodollars: number | null;
    completed_at: string | null;
    created_at: string;
}

interface PaginatedGenerations {
    data: Generation[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    url: string | null;
    prev_page_url: string | null;
    next_page_url: string | null;
    links: unknown[];
}

defineProps<{
    generations: PaginatedGenerations;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Generations',
                href: GenerationHistoryController.index.url(),
            },
        ],
    },
});

const statusColors: Record<string, string> = {
    pending: 'bg-blue-50 text-blue-700 border-blue-200',
    queued: 'bg-blue-50 text-blue-700 border-blue-200',
    processing: 'bg-blue-50 text-blue-700 border-blue-200',
    succeeded: 'bg-green-50 text-green-700 border-green-200',
    failed: 'bg-red-50 text-red-700 border-red-200',
    rejected: 'bg-red-50 text-red-700 border-red-200',
};

function formatPrice(nanodollars: number | null): string {
    if (nanodollars === null) {
        return 'Not billed';
    }

    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 4,
        maximumFractionDigits: 4,
    }).format(nanodollars / 1_000_000_000);
}

function formatDate(date: string): string {
    return new Date(date).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function imageDimensions(size: string): { width: number; height: number } {
    const [width, height] = size.split('x').map(Number);

    return {
        width: width || 1024,
        height: height || 1024,
    };
}

const enlargedImage = ref<Generation | null>(null);
</script>

<template>
    <Head title="Generations" />

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between">
            <Heading title="Generations" description="Your image generation history" />
            <Link
                :href="GenerationController.index.url()"
                class="inline-flex items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
            >
                Create New
            </Link>
        </div>

        <div v-if="generations.data.length === 0" class="flex flex-col items-center justify-center py-10 text-center">
            <p class="text-muted-foreground">No generations yet.</p>
            <Link
                :href="GenerationController.index.url()"
                class="mt-4 inline-flex items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
            >
                Create your first generation
            </Link>
        </div>

        <div v-else class="grid gap-4">
            <Card v-for="generation in generations.data" :key="generation.id">
                <div class="flex flex-col gap-4 p-6 sm:flex-row">
                    <button
                        v-if="generation.status === 'succeeded' && generation.image"
                        type="button"
                        class="hover:cursor-pointer h-40 w-40 shrink-0 overflow-hidden rounded-md bg-muted focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2"
                        @click="enlargedImage = generation"
                    >
                        <img
                            :src="generation.image"
                            :alt="`Generation ${generation.id}`"
                            class="h-full w-full object-cover transition-transform hover:scale-105"
                        />
                    </button>
                    <div
                        v-else
                        class="flex h-40 w-40 shrink-0 items-center justify-center rounded-md bg-muted text-xs text-muted-foreground"
                    >
                        {{ generation.status }}
                    </div>

                    <div class="min-w-0 flex-1 space-y-3">
                        <CardHeader class="p-0">
                            <CardTitle class="line-clamp-2 text-base" :title="generation.prompt">
                                {{ generation.prompt }}
                            </CardTitle>
                        </CardHeader>

                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold',
                                    statusColors[generation.status] || 'bg-muted border-muted text-muted-foreground',
                                ]"
                            >
                                {{ generation.status }}
                            </span>
                            <span class="text-muted-foreground">{{ generation.size }}</span>
                            <span class="text-muted-foreground">{{ generation.quality }}</span>
                        </div>

                        <CardContent class="space-y-2 p-0 text-sm">
                            <p><span class="font-medium">Paid:</span> {{ formatPrice(generation.billed_amount_nanodollars) }}</p>
                            <p><span class="font-medium">Created:</span> {{ formatDate(generation.created_at) }}</p>
                            <a
                                v-if="generation.image"
                                :href="generation.image"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex text-primary hover:underline"
                            >
                                Open image in a new tab
                            </a>
                        </CardContent>
                    </div>
                </div>
            </Card>
        </div>

        <Dialog :open="enlargedImage !== null" @update:open="(open) => !open && (enlargedImage = null)">
            <DialogContent class="max-w-[calc(100%-2rem)] sm:max-w-none">
                <DialogHeader>
                    <DialogTitle>Generated image</DialogTitle>
                    <DialogDescription v-if="enlargedImage">
                        {{ enlargedImage.prompt }}
                    </DialogDescription>
                </DialogHeader>
                <img
                    v-if="enlargedImage?.image"
                    :src="enlargedImage.image"
                    :alt="`Generation ${enlargedImage.id}`"
                    :style="{
                        width: `${imageDimensions(enlargedImage.size).width}px`,
                        height: `${imageDimensions(enlargedImage.size).height}px`,
                    }"
                    class="max-h-[calc(100vh-10rem)] max-w-full rounded-md object-contain"
                />
            </DialogContent>
        </Dialog>

        <div
            v-if="generations.last_page > 1"
            class="flex items-center justify-between space-x-2"
        >
            <Link
                v-if="generations.prev_page_url"
                :href="generations.prev_page_url"
                class="inline-flex items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
            >
                Previous
            </Link>
            <span class="text-xs text-muted-foreground">
                Page {{ generations.current_page }} of {{ generations.last_page }}
            </span>
            <Link
                v-if="generations.next_page_url"
                :href="generations.next_page_url"
                class="inline-flex items-center gap-2 rounded-md border border-input bg-background px-3 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
            >
                Next
            </Link>
        </div>
    </div>
</template>
